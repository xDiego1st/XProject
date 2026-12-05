<?php

declare(strict_types=1);

namespace App\Console\Commands\Iam;

use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Iam\IamUserOverride;
use App\Platform\Iam\UnifiedAuthorizationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class ExpireIamOverridesCommand extends Command
{
    protected $signature = 'iam:expire-overrides';

    protected $description = 'Menonaktifkan IAM User Overrides berbatas waktu (time-bound) yang telah kedaluwarsa dan membersihkan cache otorisasi terkait.';

    public function handle(UnifiedAuthorizationService $authService): int
    {
        if (! Schema::hasTable('iam_user_overrides')) {
            $this->info('Tabel iam_user_overrides tidak tersedia.');

            return self::SUCCESS;
        }

        $expired = IamUserOverride::query()
            ->where('is_active', true)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get(['id', 'user_id', 'permission_id']);

        if ($expired->isEmpty()) {
            $this->info('Tidak ada IAM user override yang kedaluwarsa.');

            return self::SUCCESS;
        }

        $ids = $expired->pluck('id')->all();
        $userIds = $expired->pluck('user_id')->unique()->filter()->values()->all();

        IamUserOverride::query()->whereIn('id', $ids)->update(['is_active' => false]);

        User::query()
            ->whereIn('id', $userIds)
            ->get()
            ->each(static fn (User $user) => $authService->invalidateCache($user));

        UnifiedAuditLogger::record(
            stream: SystemAuditLog::STREAM_IAM,
            action: 'override.auto_expired',
            metadata: [
                'expired_count' => count($ids),
                'affected_user_ids' => $userIds,
                'description' => 'Menonaktifkan otomatis '.count($ids).' IAM override yang telah melewati batas waktu.',
            ],
            module: 'iam',
        );

        $this->info('Berhasil menonaktifkan '.count($ids).' IAM override kedaluwarsa.');

        return self::SUCCESS;
    }
}
