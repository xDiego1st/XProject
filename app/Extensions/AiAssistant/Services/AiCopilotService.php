<?php

declare(strict_types=1);

namespace App\Extensions\AiAssistant\Services;

use App\Extensions\AiAssistant\Contracts\AiProviderContract;
use App\Extensions\AiAssistant\Models\AiAssistantLog;
use App\Extensions\AiAssistant\Providers\HttpCompatibleAiProvider;
use App\Extensions\AiAssistant\Providers\LocalHeuristicAiProvider;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Iam\FeatureFlagService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Strictly Read-Only AI Diagnostics & Copilot Service (DEC-13 / PROP-AI-01 / PROP-AI-02).
 * Guaranteed zero DB/IAM mutation capability, mandatory PII redaction, and daily token governance.
 */
class AiCopilotService
{
    public function __construct(
        protected AiPiiRedactionGateway $redactor,
    ) {}

    public function isEnabled(?User $user = null): bool
    {
        // DEC-13: Strictly opt-in (false by default).
        if (! (bool) config('platform.extensions.ai_assistant.enabled', false)) {
            return false;
        }

        return app(FeatureFlagService::class)->isEnabled('module.ai_assistant', $user);
    }

    public function remainingDailyTokens(): int
    {
        $budget = max(0, (int) config('ai.daily_token_budget', 100000));
        if (! Schema::hasTable('ai_assistant_logs')) {
            return $budget;
        }

        $used = (int) AiAssistantLog::query()
            ->where('created_at', '>=', now()->startOfDay())
            ->sum('estimated_tokens');

        return max(0, $budget - $used);
    }

    /**
     * Translate a natural-language diagnostic query into allowlisted UnifiedAuditExplorer filters
     * and return a PII-redacted read-only diagnostic summary.
     *
     * @return array{
     *     filters: array{stream: ?string, severity: ?string, action: ?string, days: int},
     *     matched_count: int,
     *     summary: string,
     *     redactions_applied: int,
     *     tokens_used: int
     * }
     *
     * @throws AuthorizationException
     */
    public function diagnoseAuditQuery(string $rawPrompt, User $actor): array
    {
        $this->guardAndCheckBudget($actor);

        $redaction = $this->redactor->redactText($rawPrompt);
        $cleanPrompt = $redaction['redacted'];
        $lower = mb_strtolower($cleanPrompt);

        // Allowlisted deterministic translation to UnifiedAuditExplorer filter parameters
        $stream = null;
        if (str_contains($lower, 'login') || str_contains($lower, 'auth') || str_contains($lower, 'otp') || str_contains($lower, 'sso')) {
            $stream = SystemAuditLog::STREAM_AUTH;
        } elseif (str_contains($lower, 'security') || str_contains($lower, 'keamanan') || str_contains($lower, 'blokir') || str_contains($lower, 'firewall')) {
            $stream = SystemAuditLog::STREAM_SECURITY;
        } elseif (str_contains($lower, 'iam') || str_contains($lower, 'role') || str_contains($lower, 'izin') || str_contains($lower, 'akses')) {
            $stream = SystemAuditLog::STREAM_IAM;
        } elseif (str_contains($lower, 'workflow') || str_contains($lower, 'persetujuan')) {
            $stream = SystemAuditLog::STREAM_WORKFLOW;
        }

        $severity = null;
        if (str_contains($lower, 'kritis') || str_contains($lower, 'critical')) {
            $severity = 'critical';
        } elseif (str_contains($lower, 'error') || str_contains($lower, 'gagal') || str_contains($lower, 'failed')) {
            $severity = 'error';
        } elseif (str_contains($lower, 'warning') || str_contains($lower, 'peringatan')) {
            $severity = 'warning';
        }

        $action = null;
        if (str_contains($lower, 'gagal login') || str_contains($lower, 'login failed')) {
            $action = 'login_failed';
        } elseif (str_contains($lower, 'suspend') || str_contains($lower, 'tangguh')) {
            $action = 'user.suspended';
        }

        $days = 7;
        if (str_contains($lower, 'hari ini') || str_contains($lower, 'today') || str_contains($lower, '24')) {
            $days = 1;
        } elseif (str_contains($lower, '30 hari') || str_contains($lower, 'bulan')) {
            $days = 30;
        }

        $matchedCount = 0;
        if (Schema::hasTable('system_audit_logs')) {
            $q = SystemAuditLog::query()->where('occurred_at', '>=', now()->subDays($days));
            if ($stream !== null) {
                $q->where('stream', $stream);
            }
            if ($severity !== null) {
                $q->where('severity', $severity);
            }
            if ($action !== null) {
                $q->where('action', $action);
            }
            $matchedCount = (int) $q->count();
        }

        $filters = [
            'stream' => $stream,
            'severity' => $severity,
            'action' => $action,
            'days' => $days,
        ];

        $deterministicSummary = sprintf(
            'Ditemukan %d event audit dalam %d hari terakhir (stream: %s, severity: %s, action: %s). Semua entitas PII telah disanitasi.',
            $matchedCount,
            $days,
            $stream ?? 'semua',
            $severity ?? 'semua',
            $action ?? 'semua'
        );

        $provider = $this->resolveProvider();
        $completion = $provider->complete($cleanPrompt, ['deterministic_summary' => $deterministicSummary, 'filters' => $filters]);

        $this->recordUsage($actor, 'audit_query', $provider->key(), $cleanPrompt, $redaction['redactions_count'], $completion['tokens'], $filters);

        return [
            'filters' => $filters,
            'matched_count' => $matchedCount,
            'summary' => $completion['text'],
            'redactions_applied' => $redaction['redactions_count'],
            'tokens_used' => $completion['tokens'],
        ];
    }

    /**
     * Generate a strictly human-in-the-loop Dynamic Form JSON schema draft (NEVER auto-published!).
     *
     * @return array{
     *     draft_schema: array<string, mixed>,
     *     redactions_applied: int,
     *     tokens_used: int
     * }
     *
     * @throws AuthorizationException
     */
    public function draftFormSchema(string $rawPrompt, User $actor): array
    {
        $this->guardAndCheckBudget($actor);

        $redaction = $this->redactor->redactText($rawPrompt);
        $cleanPrompt = $redaction['redacted'];
        $lower = mb_strtolower($cleanPrompt);

        $fields = [
            ['field_key' => 'nama_lengkap', 'label' => 'Nama Lengkap', 'type' => 'text', 'required' => true],
            ['field_key' => 'email_kontak', 'label' => 'Alamat Email', 'type' => 'email', 'required' => true],
        ];

        if (str_contains($lower, 'telepon') || str_contains($lower, 'whatsapp') || str_contains($lower, 'hp')) {
            $fields[] = ['field_key' => 'nomor_telepon', 'label' => 'Nomor Telepon / WhatsApp', 'type' => 'phone', 'required' => true];
        }
        if (str_contains($lower, 'tanggal') || str_contains($lower, 'cuti') || str_contains($lower, 'jadwal')) {
            $fields[] = ['field_key' => 'tanggal_pelaksanaan', 'label' => 'Tanggal Pelaksanaan', 'type' => 'date', 'required' => true];
        }
        if (str_contains($lower, 'lampiran') || str_contains($lower, 'dokumen') || str_contains($lower, 'upload') || str_contains($lower, 'berkas')) {
            $fields[] = ['field_key' => 'berkas_pendukung', 'label' => 'Lampiran Berkas Pendukung', 'type' => 'file', 'required' => false];
        }
        if (str_contains($lower, 'ttd') || str_contains($lower, 'tanda tangan')) {
            $fields[] = ['field_key' => 'tanda_tangan', 'label' => 'Tanda Tangan Pemohon', 'type' => 'signature', 'required' => true];
        }

        $fields[] = ['field_key' => 'keterangan', 'label' => 'Uraian / Keterangan', 'type' => 'textarea', 'required' => false];

        $draftSchema = [
            'status' => 'draft_only_not_published',
            'title' => 'Draf Form: '.Str::limit($cleanPrompt, 60),
            'sections' => [
                [
                    'title' => 'Informasi Utama',
                    'fields' => $fields,
                ],
            ],
        ];

        $provider = $this->resolveProvider();
        $tokens = max(24, (int) ceil(mb_strlen($cleanPrompt.json_encode($draftSchema)) / 4));
        $this->recordUsage($actor, 'form_draft', $provider->key(), $cleanPrompt, $redaction['redactions_count'], $tokens, ['field_count' => count($fields)]);

        return [
            'draft_schema' => $draftSchema,
            'redactions_applied' => $redaction['redactions_count'],
            'tokens_used' => $tokens,
        ];
    }

    /**
     * Read-only search over platform Markdown documentation in docs/.
     *
     * @return array{
     *     matches: array<int, array{path: string, title: string, excerpt: string, score: int}>,
     *     redactions_applied: int,
     *     tokens_used: int
     * }
     *
     * @throws AuthorizationException
     */
    public function searchDocs(string $rawPrompt, User $actor, int $limit = 6): array
    {
        $this->guardAndCheckBudget($actor);

        $redaction = $this->redactor->redactText($rawPrompt);
        $cleanPrompt = $redaction['redacted'];
        $keywords = array_values(array_filter(
            preg_split('/\s+/', mb_strtolower($cleanPrompt)) ?: [],
            static fn (string $w): bool => mb_strlen($w) >= 3
        ));

        $matches = [];
        $docsDir = base_path('docs');
        if ($keywords !== [] && is_dir($docsDir)) {
            foreach (File::allFiles($docsDir) as $file) {
                if ($file->getExtension() !== 'md') {
                    continue;
                }
                $relPath = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
                if (str_starts_with($relPath, 'docs/archive/')) {
                    continue;
                }

                $content = $file->getContents();
                $lowerContent = mb_strtolower($content);
                $score = 0;
                foreach ($keywords as $kw) {
                    $score += min(5, substr_count($lowerContent, $kw));
                }

                if ($score > 0) {
                    preg_match('/^#\s+(.+)$/m', $content, $titleMatch);
                    $title = isset($titleMatch[1]) ? trim($titleMatch[1]) : basename($relPath);
                    $matches[] = [
                        'path' => $relPath,
                        'title' => $title,
                        'excerpt' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($content)) ?? ''), 180),
                        'score' => $score,
                    ];
                }
            }
        }

        usort($matches, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);
        $topMatches = array_slice($matches, 0, $limit);

        $tokens = max(16, (int) ceil(mb_strlen($cleanPrompt) / 4));
        $this->recordUsage($actor, 'docs_search', 'local', $cleanPrompt, $redaction['redactions_count'], $tokens, ['matches' => count($topMatches)]);

        return [
            'matches' => $topMatches,
            'redactions_applied' => $redaction['redactions_count'],
            'tokens_used' => $tokens,
        ];
    }

    /**
     * @throws AuthorizationException
     */
    protected function guardAndCheckBudget(User $actor): void
    {
        if (! $this->isEnabled($actor)) {
            throw new AuthorizationException('Ekstensi AI Assistant belum diaktifkan (EXT_AI_ASSISTANT_ENABLED=false).');
        }

        if (! $actor->hasRole('SUPER-ADMIN') && ! $actor->can('ai.assistant.use')) {
            throw new AuthorizationException('Anda tidak memiliki izin ai.assistant.use.');
        }

        if ($this->remainingDailyTokens() <= 0) {
            throw new RuntimeException('Kuota token harian AI Assistant telah habis.');
        }
    }

    protected function resolveProvider(): AiProviderContract
    {
        if ((string) config('ai.driver', 'local') === 'http') {
            return new HttpCompatibleAiProvider;
        }

        return new LocalHeuristicAiProvider;
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    protected function recordUsage(
        User $actor,
        string $taskType,
        string $provider,
        string $redactedPrompt,
        int $redactionsApplied,
        int $tokens,
        array $metadata = []
    ): void {
        if (! Schema::hasTable('ai_assistant_logs')) {
            return;
        }

        AiAssistantLog::query()->create([
            'user_id' => $actor->id,
            'task_type' => $taskType,
            'provider' => $provider,
            'redacted_prompt' => Str::limit($redactedPrompt, 1000),
            'redactions_applied' => $redactionsApplied,
            'estimated_tokens' => $tokens,
            'status' => 'completed',
            'metadata' => $metadata,
        ]);
    }
}
