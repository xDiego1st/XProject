<?php

declare(strict_types=1);

namespace App\Jobs\Tracked;

use App\Models\ScheduledTaskLog;
use App\Models\System\IpBlacklist;
use App\Platform\Security\FirewallService;
use App\Platform\TaskQueue\AbortIfTaskCancelled;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Schema;
use Throwable;

class BulkFirewallActionJob extends TrackedJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 1800;

    /**
     * @param  array<int, int|string>  $ids
     * @param  array<string, mixed>  $filterCriteria
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public string $action = 'unblock',
        public array $ids = [],
        public bool $isAllMatching = false,
        public array $filterCriteria = [],
        string $token = '',
        array $meta = [],
    ) {
        parent::__construct($token, $meta);
    }

    public function handle(FirewallService $firewall): void
    {
        $startMicro = microtime(true);
        $chunkSize = 500;
        $excludedIds = array_values(array_filter(array_map('intval', (array) ($this->filterCriteria['excluded_ids'] ?? []))));

        $query = $this->buildQuery($excludedIds);
        $total = $this->isAllMatching ? (clone $query)->count() : count($this->ids);

        $this->progressInit($this->token, $total, [
            'title' => $this->meta['title'] ?? 'Scheduler Task V.1.0: Firewall Bulk Unblock',
            'message' => "Memproses {$total} alamat IP...",
        ]);

        if (Schema::hasTable('scheduled_task_logs')) {
            ScheduledTaskLog::create([
                'command' => "bulk:firewall --action={$this->action} --total={$total}",
                'status' => 'pending',
                'duration' => 0,
                'output' => "Scheduler Task V.1.0: Memulai aksi firewall '{$this->action}' untuk {$total} IP.",
            ]);
        }

        $processed = 0;

        try {
            if ($this->action !== 'unblock') {
                throw new \InvalidArgumentException("Aksi firewall [{$this->action}] tidak didukung.");
            }

            if ($this->isAllMatching) {
                $lastId = 0;
                while (true) {
                    AbortIfTaskCancelled::check($this->token);

                    $chunk = (clone $query)
                        ->where('id', '>', $lastId)
                        ->orderBy('id')
                        ->limit($chunkSize)
                        ->get(['id', 'ip_address']);
                    if ($chunk->isEmpty()) {
                        break;
                    }

                    foreach ($chunk as $record) {
                        $lastId = max($lastId, (int) $record->id);
                        $firewall->unblock((string) $record->ip_address, 'Bulk Firewall Task');
                        $processed++;
                    }

                    $this->progressTick($this->token, $chunk->count(), "Membuka blokir {$processed} dari {$total} IP...");
                }
            } else {
                $targetIds = array_values(array_unique(array_map('intval', $this->ids)));
                foreach (array_chunk($targetIds, $chunkSize) as $chunkIds) {
                    AbortIfTaskCancelled::check($this->token);

                    $records = IpBlacklist::whereIn('id', $chunkIds)->get(['id', 'ip_address']);
                    foreach ($records as $record) {
                        $firewall->unblock((string) $record->ip_address, 'Bulk Firewall Task');
                        $processed++;
                    }
                    $this->progressTick($this->token, count($chunkIds), "Membuka blokir {$processed} dari {$total} IP...");
                }
            }

            $duration = round(microtime(true) - $startMicro, 2);
            $summary = "Berhasil membuka blokir {$processed} alamat IP dalam {$duration}s.";
            $this->progressDone($this->token, $summary);

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command' => "bulk:firewall --action={$this->action} --total={$total}",
                    'status' => 'success',
                    'duration' => $duration,
                    'output' => $summary,
                ]);
            }
        } catch (AbortIfTaskCancelled $e) {
            throw $e;
        } catch (Throwable $e) {
            $duration = round(microtime(true) - $startMicro, 2);
            $this->progressFail($this->token, $e->getMessage());

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command' => "bulk:firewall --action={$this->action} --total={$total}",
                    'status' => 'failed',
                    'duration' => $duration,
                    'output' => 'Galat: '.$e->getMessage(),
                ]);
            }
        }
    }

    /**
     * @param  array<int, int>  $excludedIds
     */
    private function buildQuery(array $excludedIds): Builder
    {
        $query = IpBlacklist::query();

        if ($excludedIds !== []) {
            $query->whereNotIn('id', $excludedIds);
        }

        $term = trim((string) ($this->filterCriteria['term'] ?? ''));
        if ($term !== '') {
            $query->where(function ($q) use ($term): void {
                $q->where('ip_address', 'like', "%{$term}%")
                    ->orWhere('reason', 'like', "%{$term}%");
            });
        }

        $type = (string) ($this->filterCriteria['type'] ?? '');
        if ($type === 'permanent') {
            $query->where(function ($q): void {
                $q->where('is_permanent', true)->orWhereNull('expires_at');
            });
        } elseif ($type === 'temporary') {
            $query->where('is_permanent', false)->where('expires_at', '>', now());
        }

        return $query;
    }
}
