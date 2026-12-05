<?php

declare(strict_types=1);

namespace App\Extensions\DocumentGeneration\Services;

use App\Extensions\DocumentGeneration\Models\DocumentTemplate;
use App\Extensions\DocumentGeneration\Models\GeneratedDocument;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Auth\Support\HtmlNoticeSanitizer;
use App\Platform\Iam\FeatureFlagService;
use App\Services\LetterFormat\LetterNumberService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentGenerationService
{
    public function isEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.document_generation.enabled', true)) {
            return false;
        }

        return app(FeatureFlagService::class)->isEnabled('module.document_generation', $user);
    }

    /**
     * Render a sanitized, print-ready A4 HTML document with escaped placeholders, optional private signature image, and SHA-256 verification footer.
     *
     * @param  array<string, mixed>  $variables
     */
    public function renderHtml(
        DocumentTemplate $template,
        array $variables,
        string $documentNumber,
        ?User $signer = null,
        ?string $verificationHash = null
    ): string {
        $safeBody = HtmlNoticeSanitizer::sanitize((string) $template->body_html);

        $mergedVars = array_merge($variables, [
            'document_number' => $documentNumber,
            'generated_date' => now()->translatedFormat('d F Y'),
            'app_name' => (string) config('app.name', 'ProjectStarter'),
        ]);

        foreach ($mergedVars as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $placeholder = '{{'.trim((string) $key).'}}';
                $safeBody = str_replace($placeholder, e((string) ($value ?? '')), $safeBody);
            }
        }

        $signatureBlock = '';
        if ($template->include_signature && $signer instanceof User) {
            $sigImgHtml = '';
            if (! empty($signer->signature_path)) {
                $disk = Storage::disk((string) config('platform.storage.private_disk', 'private'));
                if ($disk->exists((string) $signer->signature_path)) {
                    $raw = $disk->get((string) $signer->signature_path);
                    if (is_string($raw) && $raw !== '') {
                        $b64 = base64_encode($raw);
                        $sigImgHtml = '<img src="data:image/png;base64,'.$b64.'" alt="Digital Signature" style="max-height:72px;display:block;margin:8px 0;">';
                    }
                }
            }

            $signatureBlock = '<div style="margin-top:36px;text-align:right;">'
                .'<div style="display:inline-block;text-align:left;min-width:220px;">'
                .'<div style="font-size:12px;color:#475569;">Ditandatangani secara elektronik oleh:</div>'
                .$sigImgHtml
                .'<div style="font-weight:700;margin-top:6px;">'.e((string) $signer->name).'</div>'
                .'<div style="font-size:11px;color:#64748b;">'.e((string) ($signer->role_name ?? 'Authorized Signer')).'</div>'
                .'</div></div>';
        }

        $verifyBlock = $verificationHash
            ? '<footer style="margin-top:40px;padding-top:12px;border-top:1px solid #cbd5e1;font-size:11px;color:#475569;">'
                .'Dokumen Resmi &bull; Nomor: <strong>'.e($documentNumber).'</strong> &bull; '
                .'SHA-256 Verifikasi: <code>'.e($verificationHash).'</code>'
                .'</footer>'
            : '';

        $docTitle = e((string) $template->name).' — '.e($documentNumber);

        return '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>'.$docTitle.'</title>'
            .'<style>@page{size:A4;margin:20mm;}body{font-family:system-ui,-apple-system,sans-serif;color:#0f172a;line-height:1.6;max-width:794px;margin:0 auto;padding:24px;}h1,h2,h3,h4{color:#0f172a;}code{font-family:monospace;background:#f1f5f9;padding:2px 4px;border-radius:4px;}</style>'
            .'</head><body>'
            .'<header style="border-bottom:2px solid #1e293b;padding-bottom:12px;margin-bottom:20px;">'
            .'<div style="font-size:18px;font-weight:800;">'.e((string) config('app.name', 'ProjectStarter')).'</div>'
            .'<div style="font-size:13px;color:#475569;">Nomor Dokumen: <strong>'.e($documentNumber).'</strong></div>'
            .'</header>'
            .'<main>'.$safeBody.'</main>'
            .$signatureBlock
            .$verifyBlock
            .'</body></html>';
    }

    /**
     * Generate, number, sign, hash, and store a document into the isolated private storage disk.
     *
     * @param  array<string, mixed>  $variables
     *
     * @throws AuthorizationException
     */
    public function generate(
        DocumentTemplate $template,
        array $variables = [],
        ?User $actor = null,
        ?User $signer = null,
        ?string $title = null
    ): GeneratedDocument {
        if (! $this->isEnabled($actor)) {
            throw new AuthorizationException('Ekstensi Document Generation sedang dinonaktifkan.');
        }

        $uuid = (string) Str::uuid();
        $documentNumber = $this->resolveDocumentNumber($template);
        $resolvedTitle = trim((string) ($title ?: $template->name.' — '.$documentNumber));

        // Pre-compute deterministic SHA-256 verification hash
        $prelimHtml = $this->renderHtml($template, $variables, $documentNumber, $signer, null);
        $verificationHash = hash_hmac('sha256', "{$uuid}|{$documentNumber}|{$prelimHtml}", (string) config('app.key', 'fallback'));

        $finalHtml = $this->renderHtml($template, $variables, $documentNumber, $signer, $verificationHash);
        $diskName = (string) config('platform.storage.private_disk', 'private');
        $relativePath = sprintf('documents/generated/%s/%s/%s.html', now()->format('Y'), now()->format('m'), $uuid);

        Storage::disk($diskName)->put($relativePath, $finalHtml);

        $doc = GeneratedDocument::query()->create([
            'uuid' => $uuid,
            'document_template_id' => $template->id,
            'document_number' => $documentNumber,
            'title' => $resolvedTitle,
            'verification_hash' => $verificationHash,
            'storage_disk' => $diskName,
            'storage_path' => $relativePath,
            'mime_type' => 'text/html',
            'file_size_bytes' => strlen($finalHtml),
            'payload' => $variables,
            'signer_user_id' => $signer?->id,
            'generated_by' => $actor?->id,
            'generated_at' => now(),
        ]);

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_SYSTEM,
            action: 'document.generated',
            subject: $doc,
            newValues: [
                'document_number' => $documentNumber,
                'template_code' => $template->code,
                'verification_hash' => $verificationHash,
            ],
            module: 'document_generation',
        );

        return $doc;
    }

    /**
     * Leak-safe public verification lookup by SHA-256 hash.
     *
     * @return array<string, mixed>|null
     */
    public function verifyByHash(string $hash): ?array
    {
        $cleanHash = strtolower(trim($hash));
        if (! preg_match('/^[a-f0-9]{64}$/', $cleanHash)) {
            return null;
        }

        $doc = GeneratedDocument::with(['template', 'signer'])
            ->where('verification_hash', $cleanHash)
            ->first();

        if (! $doc instanceof GeneratedDocument) {
            return null;
        }

        return [
            'valid' => true,
            'document_number' => $doc->document_number,
            'title' => $doc->title,
            'template' => $doc->template?->name,
            'signer' => $doc->signer?->name,
            'generated_at' => $doc->generated_at?->toIso8601String(),
            'verification_hash' => $doc->verification_hash,
        ];
    }

    protected function resolveDocumentNumber(DocumentTemplate $template): string
    {
        if (! empty($template->letter_format_code) && (bool) config('platform.extensions.document_numbering.enabled', true)) {
            try {
                return app(LetterNumberService::class)->generate((string) $template->letter_format_code);
            } catch (\Throwable) {
                // Fall back to deterministic sequential-like document code if letter format is inactive.
            }
        }

        return 'DOC/'.now()->format('Ymd').'/'.strtoupper(Str::random(6));
    }
}
