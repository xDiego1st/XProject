<?php

namespace App\Helpers;

use App\Extensions\Workflow\Services\WorkflowEngineService;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormStatus;
use App\Models\User;
use App\Services\StatusRegistry;
use Illuminate\Support\Facades\Schema;

/**
 * StatusHelper
 *
 * Helper statis untuk akses informasi status pengajuan.
 * Semua data diambil melalui StatusRegistry (sumber tunggal dari DB).
 */
class StatusHelper
{
    /**
     * Ambil konfigurasi lengkap untuk sebuah status.
     *
     * @return array{label: string, description: string, color: string, icon: string, category: string|null}
     */
    public static function getConfig(string $status, ?int $formId = null): array
    {
        return app(StatusRegistry::class)->getConfig($status, $formId);
    }

    public static function getLabel(string $status, ?int $formId = null): string
    {
        return self::getConfig($status, $formId)['label'];
    }

    public static function getDescription(string $status, ?int $formId = null): string
    {
        return self::getConfig($status, $formId)['description'];
    }

    public static function getColor(string $status, ?int $formId = null): string
    {
        return self::getConfig($status, $formId)['color'];
    }

    public static function getIcon(string $status, ?int $formId = null): string
    {
        return self::getConfig($status, $formId)['icon'];
    }

    public static function getCategory(string $status, ?int $formId = null): ?string
    {
        return self::getConfig($status, $formId)['category'];
    }

    public static function getSlaHours(string $status, ?int $formId = null): ?int
    {
        $sla = self::getConfig($status, $formId)['sla_hours'] ?? null;

        return $sla !== null ? (int) $sla : null;
    }

    /**
     * @return array<int, string>
     */
    public static function getAllowedRoles(string $status, ?int $formId = null): array
    {
        $roles = self::getConfig($status, $formId)['allowed_roles'] ?? [];

        return is_array($roles)
            ? array_values(array_filter(
                array_map(static fn ($r): string => trim((string) $r), $roles),
                static fn (string $r): bool => $r !== '' && strtoupper($r) !== 'SUPER-ADMIN'
            ))
            : [];
    }

    /**
     * @return array<int, string>
     */
    public static function getAllowedFromKeys(string $status, ?int $formId = null): array
    {
        $keys = self::getConfig($status, $formId)['allowed_from_keys'] ?? [];

        return is_array($keys)
            ? array_values(array_filter(
                array_map(static fn ($k): string => strtoupper(trim((string) $k)), $keys),
                static fn (string $k): bool => $k !== ''
            ))
            : [];
    }

    public static function requiresNote(string $status, ?int $formId = null): bool
    {
        return (bool) (self::getConfig($status, $formId)['requires_note'] ?? false);
    }

    public static function allowsRequester(string $status, ?int $formId = null): bool
    {
        return (bool) (self::getConfig($status, $formId)['allow_requester'] ?? false);
    }

    public static function allowsRevision(string $status, ?int $formId = null): bool
    {
        return (bool) (self::getConfig($status, $formId)['allow_revision'] ?? false);
    }

    public static function shouldNotifyApplicant(string $status, ?int $formId = null): bool
    {
        return (bool) (self::getConfig($status, $formId)['notify_applicant'] ?? true);
    }

    public static function canTransitionBetween(string $fromStatus, string $toStatus, ?int $formId = null): bool
    {
        $allowedFrom = self::getAllowedFromKeys($toStatus, $formId);
        if ($allowedFrom === []) {
            return true;
        }

        return in_array(strtoupper(trim($fromStatus)), $allowedFrom, true);
    }

    public static function canActorTransitionTo(User $actor, string $status, ?int $formId = null, bool $isOwner = false): bool
    {
        if ($actor->hasRole('SUPER-ADMIN') || $actor->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100)) {
            return true;
        }

        if ($isOwner && self::allowsRequester($status, $formId)) {
            return true;
        }

        $roles = self::getAllowedRoles($status, $formId);
        if ($roles === []) {
            return true;
        }

        return $actor->hasAnyRole($roles);
    }

    /**
     * Ambil semua key status untuk satu category.
     *
     * @param  string  $category  diajukan | diproses | selesai | cancel
     * @return array<string> Key dalam UPPERCASE
     */
    public static function keysForCategory(string $category): array
    {
        return app(StatusRegistry::class)->getKeysForCategory($category);
    }

    /**
     * Key yang sudah terminal (selesai positif + cancel).
     */
    public static function terminalKeys(): array
    {
        return app(StatusRegistry::class)->getTerminalKeys();
    }

    /**
     * Key status aktif (tidak cancel).
     */
    public static function activeKeys(): array
    {
        return app(StatusRegistry::class)->getActiveKeys();
    }

    /**
     * Key status cancel.
     */
    public static function cancelKeys(): array
    {
        return app(StatusRegistry::class)->getCancelKeys();
    }

    /**
     * Key status selesai (final positif).
     */
    public static function finishedKeys(): array
    {
        return app(StatusRegistry::class)->getFinishedKeys();
    }

    /**
     * Cek apakah status termasuk category tertentu.
     */
    public static function isCategory(string $status, string $category, ?int $formId = null): bool
    {
        return strtolower(self::getCategory($status, $formId) ?? '') === strtolower($category);
    }

    /**
     * Ambil badge styling lengkap berbasis category status (Clean Code).
     *
     * @return array{badge_class: string, detail_class: string, color: string, bg: string, border: string, dot_color: string, icon: string}
     */
    public static function getStyle(string $status, ?int $formId = null): array
    {
        $config = self::getConfig($status, $formId);
        $category = strtolower($config['category'] ?? 'diajukan');
        $dbIcon = $config['icon'] ?? '';

        switch ($category) {
            case 'diproses':
                return [
                    'badge_class' => 'badge-in-progress',
                    'detail_class' => 'status-sky',
                    'color' => '#0284c7',
                    'bg' => '#f0f9ff',
                    'border' => '#bae6fd',
                    'dot_color' => '#38bdf8',
                    'icon' => $dbIcon ?: 'fa-spinner fa-spin',
                ];

            case 'selesai':
                return [
                    'badge_class' => 'badge-completed',
                    'detail_class' => 'status-emerald',
                    'color' => '#059669',
                    'bg' => '#ecfdf5',
                    'border' => '#a7f3d0',
                    'dot_color' => '#10b981',
                    'icon' => $dbIcon ?: 'fa-check-circle',
                ];

            case 'cancel':
                return [
                    'badge_class' => 'badge-cancelled',
                    'detail_class' => 'status-rose',
                    'color' => '#ef4444',
                    'bg' => '#fef2f2',
                    'border' => '#fecaca',
                    'dot_color' => '#ef4444',
                    'icon' => $dbIcon ?: 'fa-times-circle',
                ];

            case 'diajukan':
            default:
                return [
                    'badge_class' => 'badge-pending',
                    'detail_class' => 'status-amber',
                    'color' => '#f59e0b',
                    'bg' => '#fef3c7',
                    'border' => '#fde68a',
                    'dot_color' => '#f59e0b',
                    'icon' => $dbIcon ?: 'fa-paper-plane',
                ];
        }
    }

    /**
     * Cek apakah status sedang dalam tahap pergerakan armada / live transit / pengerjaan di lapangan.
     */
    public static function isInTransit(string $status): bool
    {
        $key = strtoupper(trim($status));

        return in_array($key, ['DALAM_PERJALANAN', 'SAMPAI_LOKASI', 'PROSES_PENGERJAAN']);
    }

    /**
     * Cek apakah status armada sudah di lokasi atau sedang pengerjaan.
     */
    public static function isAtLocationOrWorking(string $status): bool
    {
        $key = strtoupper(trim($status));

        return in_array($key, ['SAMPAI_LOKASI', 'PROSES_PENGERJAAN']);
    }

    /**
     * Cek apakah status sudah terminal (tidak bisa diproses lagi).
     */
    public static function isTerminal(string $status): bool
    {
        return in_array(strtoupper(trim($status)), self::terminalKeys());
    }

    /**
     * Definisi sentral alur status default workflow.
     *
     * @return array<int, array{key: string, category: string, label: string, color: string, icon: string, order: int, desc: string}>
     */
    public static function getDefaultSteps(): array
    {
        return self::getDefaultStatuses();
    }

    public static function getDefaultStatuses(): array
    {
        return [
            [
                'key' => 'DIAJUKAN',
                'category' => 'diajukan',
                'label' => 'Diajukan',
                'color' => 'secondary',
                'icon' => 'fas fa-paper-plane',
                'order' => 1,
                'sla_hours' => null,
                'allowed_roles' => null,
                'allowed_from_keys' => null,
                'requires_note' => false,
                'allow_requester' => false,
                'allow_revision' => false,
                'notify_applicant' => true,
                'desc' => 'Pengajuan baru masuk dan menunggu verifikasi oleh petugas.',
            ],
            [
                'key' => 'DIVERIFIKASI',
                'category' => 'diproses',
                'label' => 'Diverifikasi',
                'color' => 'info',
                'icon' => 'fas fa-check-circle',
                'order' => 2,
                'sla_hours' => 24,
                'allowed_roles' => ['ADMIN', 'MANAGER'],
                'allowed_from_keys' => null,
                'requires_note' => false,
                'allow_requester' => false,
                'allow_revision' => false,
                'notify_applicant' => true,
                'desc' => 'Pengajuan telah diverifikasi oleh petugas administrasi.',
            ],
            [
                'key' => 'SEDANG_DIPROSES',
                'category' => 'diproses',
                'label' => 'Sedang Diproses',
                'color' => 'primary',
                'icon' => 'fas fa-spinner',
                'order' => 3,
                'sla_hours' => 48,
                'allowed_roles' => ['ADMIN', 'MANAGER'],
                'allowed_from_keys' => null,
                'requires_note' => false,
                'allow_requester' => false,
                'allow_revision' => false,
                'notify_applicant' => true,
                'desc' => 'Pengajuan sedang dalam proses penanganan oleh tim terkait.',
            ],
            [
                'key' => 'SELESAI',
                'category' => 'selesai',
                'label' => 'Selesai',
                'color' => 'success',
                'icon' => 'fas fa-check-double',
                'order' => 4,
                'sla_hours' => null,
                'allowed_roles' => ['ADMIN', 'MANAGER'],
                'allowed_from_keys' => null,
                'requires_note' => false,
                'allow_requester' => false,
                'allow_revision' => false,
                'notify_applicant' => true,
                'desc' => 'Pengajuan telah selesai diproses sepenuhnya dan ditutup.',
            ],
            [
                'key' => 'DIBATALKAN',
                'category' => 'cancel',
                'label' => 'Dibatalkan',
                'color' => 'secondary',
                'icon' => 'fas fa-times-circle',
                'order' => 5,
                'sla_hours' => null,
                'allowed_roles' => ['ADMIN', 'MANAGER'],
                'allowed_from_keys' => ['DIAJUKAN'],
                'requires_note' => true,
                'allow_requester' => true,
                'allow_revision' => false,
                'notify_applicant' => true,
                'desc' => 'Pengajuan dibatalkan oleh pemohon atau petugas sebelum diproses lebih lanjut.',
            ],
            [
                'key' => 'DITOLAK',
                'category' => 'cancel',
                'label' => 'Ditolak',
                'color' => 'danger',
                'icon' => 'fas fa-ban',
                'order' => 6,
                'sla_hours' => null,
                'allowed_roles' => ['ADMIN', 'MANAGER'],
                'allowed_from_keys' => ['DIAJUKAN', 'DIVERIFIKASI'],
                'requires_note' => true,
                'allow_requester' => false,
                'allow_revision' => false,
                'notify_applicant' => true,
                'desc' => 'Pengajuan ditolak oleh petugas verifikator. Silakan periksa catatan penolakan.',
            ],
        ];
    }

    /**
     * Definisi status khusus form Data Warga (hanya DIAJUKAN dan DIVERIFIKASI).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getDataWargaStatuses(): array
    {
        return [
            [
                'key' => 'DIAJUKAN',
                'category' => 'diajukan',
                'label' => 'Diajukan',
                'color' => 'secondary',
                'icon' => 'fas fa-paper-plane',
                'order' => 1,
                'sla_hours' => null,
                'allowed_roles' => null,
                'allowed_from_keys' => null,
                'requires_note' => false,
                'allow_requester' => false,
                'allow_revision' => false,
                'notify_applicant' => true,
                'desc' => 'Data warga telah diajukan dan menunggu verifikasi oleh petugas.',
            ],
            [
                'key' => 'DIVERIFIKASI',
                'category' => 'selesai',
                'label' => 'Diverifikasi',
                'color' => 'success',
                'icon' => 'fas fa-check-circle',
                'order' => 2,
                'sla_hours' => 24,
                'allowed_roles' => ['ADMIN', 'MANAGER'],
                'allowed_from_keys' => ['DIAJUKAN'],
                'requires_note' => false,
                'allow_requester' => false,
                'allow_revision' => false,
                'notify_applicant' => true,
                'desc' => 'Data Pengajuan telah diperiksa dan diverifikasi secara valid.',
            ],
        ];
    }

    /**
     * Pasang/seed status khusus form Data Warga (cuma ada DIAJUKAN dan DIVERIFIKASI).
     */
    public static function seedDataWargaStatusesForForm(int $formId): void
    {
        // Bersihkan status selain DIAJUKAN dan DIVERIFIKASI jika sebelumnya ada
        FormStatus::where('form_id', $formId)
            ->whereNotIn('key', ['DIAJUKAN', 'DIVERIFIKASI'])
            ->delete();

        $hasGovernanceCols = Schema::hasColumn('form_statuses', 'sla_hours');
        $hasRuleCols = Schema::hasColumn('form_statuses', 'allowed_from_keys');

        foreach (self::getDataWargaStatuses() as $status) {
            $payload = $status;
            if (! $hasGovernanceCols) {
                $payload = array_diff_key($payload, array_flip(['sla_hours', 'allowed_roles', 'requires_note']));
            }
            if (! $hasRuleCols) {
                $payload = array_diff_key($payload, array_flip(['allowed_from_keys', 'allow_requester', 'allow_revision', 'notify_applicant']));
            }

            FormStatus::updateOrCreate(
                [
                    'form_id' => $formId,
                    'key' => $status['key'],
                ],
                $payload
            );
        }
        app(StatusRegistry::class)->flush();
        self::syncWorkflowEngine($formId);
    }

    /**
     * Pasang/seed alur status default ke suatu form_id.
     */
    public static function seedDefaultStatusesForForm(int $formId): void
    {
        $hasGovernanceCols = Schema::hasColumn('form_statuses', 'sla_hours');
        $hasRuleCols = Schema::hasColumn('form_statuses', 'allowed_from_keys');

        foreach (self::getDefaultStatuses() as $status) {
            $payload = $status;
            if (! $hasGovernanceCols) {
                $payload = array_diff_key($payload, array_flip(['sla_hours', 'allowed_roles', 'requires_note']));
            }
            if (! $hasRuleCols) {
                $payload = array_diff_key($payload, array_flip(['allowed_from_keys', 'allow_requester', 'allow_revision', 'notify_applicant']));
            }

            FormStatus::updateOrCreate(
                [
                    'form_id' => $formId,
                    'key' => $status['key'],
                ],
                $payload
            );
        }
        app(StatusRegistry::class)->flush();
        self::syncWorkflowEngine($formId);
    }

    protected static function syncWorkflowEngine(int $formId): void
    {
        if (class_exists(WorkflowEngineService::class) && app()->bound(WorkflowEngineService::class)) {
            app(WorkflowEngineService::class)->syncFormSopDefinition($formId, auth()->user());
        }
    }

    /**
     * Cek apakah status adalah cancel.
     */
    public static function isCancel(string $status): bool
    {
        return in_array(strtoupper(trim($status)), self::cancelKeys());
    }
}
