<?php

declare(strict_types=1);

namespace App\Platform\Search\Providers;

use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Contracts\GlobalSearchProviderContract;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class AuditCorrelationSearchProvider implements GlobalSearchProviderContract
{
    public function key(): string
    {
        return 'core.audit';
    }

    public function label(): string
    {
        return __('navigation.command_palette.groups.audit');
    }

    public function order(): int
    {
        return 40;
    }

    public function canSearch(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN') || $user->can('audit.logs.view');
    }

    /**
     * @return array<int, array{title: string, subtitle: string, url: string, icon: string, category: string}>
     */
    public function search(string $query, User $user, int $limit = 5): array
    {
        $needle = trim($query);
        if (mb_strlen($needle) < 3 || ! Schema::hasTable('system_audit_logs') || ! Route::has('admin.system.audit.index')) {
            return [];
        }

        $builder = SystemAuditLog::query();
        $likeOp = $builder->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $term = "%{$needle}%";

        $rows = $builder
            ->where(static function ($q) use ($likeOp, $term): void {
                $q->where('correlation_id', $likeOp, $term)
                    ->orWhere('action', $likeOp, $term)
                    ->orWhere('module', $likeOp, $term);
            })
            ->orderByDesc('occurred_at')
            ->limit($limit)
            ->get(['id', 'stream', 'action', 'module', 'correlation_id', 'occurred_at']);

        $results = [];
        foreach ($rows as $row) {
            $results[] = [
                'title' => "{$row->action} [{$row->stream}]",
                'subtitle' => ($row->correlation_id ? "CID: {$row->correlation_id} • " : '').($row->occurred_at?->diffForHumans() ?? '-'),
                'url' => route('admin.system.audit.index', ['stream' => $row->stream]),
                'icon' => 'ni ni-shield-star',
                'category' => 'Audit',
            ];
        }

        return $results;
    }
}
