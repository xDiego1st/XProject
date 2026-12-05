<?php

declare(strict_types=1);

namespace App\Jobs\Tracked;

use App\Platform\Audit\SystemAuditLog;
use App\Platform\TaskQueue\JobProgress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ExportAuditLogsJob extends TrackedJob
{
    public int $tries = 1;

    public int $timeout = 1800;

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public array $filters,
        public string $format,
        string $token,
        array $meta = []
    ) {
        parent::__construct($token, $meta);
        $this->onQueue((string) config('platform.audit.queue', 'audit'));
    }

    public function handle(): void
    {
        if (! Schema::hasTable('system_audit_logs')) {
            $this->progressDone($this->token, 'Tabel system_audit_logs belum tersedia.');

            return;
        }

        $query = $this->buildFilteredQuery();
        $total = (clone $query)->count();

        $this->progressInit($this->token, max(1, $total), [
            'title' => $this->meta['title'] ?? 'Ekspor Unified Audit Ledger',
            'message' => 'Menyiapkan berkas ekspor audit...',
        ]);

        if ($total === 0) {
            $this->progressDone($this->token, 'Tidak ada entri audit sesuai filter yang dipilih.');

            return;
        }

        $ext = strtolower($this->format) === 'json' || strtolower($this->format) === 'jsonl' ? 'jsonl' : 'csv';
        $filename = 'unified-audit-logs-'.now()->format('Ymd-His').'.'.$ext;
        $relativePath = 'exports/audit/'.$filename;

        $diskName = config('filesystems.disks.private') !== null
            ? 'private'
            : (string) config('platform.storage.private_disk', 'local');
        $disk = Storage::disk($diskName);
        $disk->makeDirectory('exports/audit');
        $absolutePath = $disk->path($relativePath);

        $handle = fopen($absolutePath, 'wb');
        if ($handle === false) {
            $this->progressFail($this->token, 'Gagal membuat berkas ekspor sementara di disk privat.');

            return;
        }

        JobProgress::registerTempStoragePath($this->token, $absolutePath);
        $completed = false;

        try {
            if ($ext === 'csv') {
                fputcsv($handle, [
                    'ID',
                    'Occurred At',
                    'Correlation ID',
                    'Stream',
                    'Module',
                    'Action',
                    'Status',
                    'Severity',
                    'Actor ID',
                    'Actor Name',
                    'Actor Role',
                    'Subject Type',
                    'Subject ID',
                    'Subject Label',
                    'IP Address',
                    'HTTP Method',
                    'Request Path',
                    'Partition Key',
                    'Chain Seq',
                ], ',', '"', '\\');
            }

            $processed = 0;
            $tickEvery = max(1, (int) ($this->meta['tick_every'] ?? 50));

            $query->orderBy('id')->chunkById(250, function ($rows) use ($handle, $ext, &$processed, $tickEvery): void {
                $this->checkCancelled();

                foreach ($rows as $row) {
                    if ($ext === 'csv') {
                        fputcsv($handle, [
                            $row->id,
                            $row->occurred_at?->toIso8601String() ?? '',
                            $this->sanitizeCsvCell((string) ($row->correlation_id ?? '')),
                            $this->sanitizeCsvCell((string) $row->stream),
                            $this->sanitizeCsvCell((string) $row->module),
                            $this->sanitizeCsvCell((string) $row->action),
                            $this->sanitizeCsvCell((string) $row->status),
                            $this->sanitizeCsvCell((string) $row->severity),
                            $row->actor_id ?? '',
                            $this->sanitizeCsvCell((string) ($row->actor_name ?? '')),
                            $this->sanitizeCsvCell((string) ($row->actor_role ?? '')),
                            $this->sanitizeCsvCell((string) ($row->subject_type ?? '')),
                            $this->sanitizeCsvCell((string) ($row->subject_id ?? '')),
                            $this->sanitizeCsvCell((string) ($row->subject_label ?? '')),
                            $this->sanitizeCsvCell((string) ($row->ip_address ?? '')),
                            $this->sanitizeCsvCell((string) ($row->http_method ?? '')),
                            $this->sanitizeCsvCell((string) ($row->request_path ?? '')),
                            $this->sanitizeCsvCell((string) ($row->partition_key ?? '')),
                            $row->chain_seq ?? '',
                        ], ',', '"', '\\');
                    } else {
                        $encoded = json_encode($row->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        if ($encoded !== false) {
                            fwrite($handle, $encoded."\n");
                        }
                    }

                    $processed++;
                    if ($processed % $tickEvery === 0) {
                        $this->progressTick($this->token, $tickEvery, "Mengekspor {$processed} entri...");
                    }
                }
            });
            $completed = true;
        } finally {
            fclose($handle);
            if (! $completed && is_file($absolutePath)) {
                @unlink($absolutePath);
            }
        }

        $this->progressDone($this->token, "DOWNLOAD:{$absolutePath}");
    }

    private function buildFilteredQuery(): Builder
    {
        $query = SystemAuditLog::query()
            ->stream((string) ($this->filters['stream'] ?? 'ALL'));

        $search = trim((string) ($this->filters['textSearch'] ?? ''));
        $driver = $query->getConnection()->getDriverName();
        $likeOp = $driver === 'pgsql' ? 'ilike' : 'like';

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search, $likeOp, $driver): void {
                $q->where('actor_name', $likeOp, "%{$search}%")
                    ->orWhere('module', $likeOp, "%{$search}%")
                    ->orWhere('action', $likeOp, "%{$search}%")
                    ->orWhere('subject_type', $likeOp, "%{$search}%")
                    ->orWhere('subject_label', $likeOp, "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");

                if ($driver === 'pgsql') {
                    $q->orWhereRaw('CAST(correlation_id AS TEXT) ILIKE ?', ["%{$search}%"]);
                } else {
                    $q->orWhere('correlation_id', 'like', "%{$search}%");
                }
            });
        }

        if (! empty($this->filters['filter_actor'])) {
            $term = trim((string) $this->filters['filter_actor']);
            $query->where(function (Builder $q) use ($term, $likeOp): void {
                $q->where('actor_name', $likeOp, "%{$term}%")
                    ->orWhere('actor_role', $likeOp, "%{$term}%");
            });
        }

        if (! empty($this->filters['filter_module'])) {
            $query->where('module', $likeOp, '%'.trim((string) $this->filters['filter_module']).'%');
        }

        if (! empty($this->filters['filter_action'])) {
            $query->where('action', $likeOp, '%'.trim((string) $this->filters['filter_action']).'%');
        }

        if (! empty($this->filters['filter_severity'])) {
            $query->where('severity', (string) $this->filters['filter_severity']);
        }

        if (! empty($this->filters['filter_ip'])) {
            $query->where('ip_address', 'like', '%'.trim((string) $this->filters['filter_ip']).'%');
        }

        if (! empty($this->filters['filter_correlation_id'])) {
            $corr = trim((string) $this->filters['filter_correlation_id']);
            if ($driver === 'pgsql') {
                $query->whereRaw('CAST(correlation_id AS TEXT) ILIKE ?', ["%{$corr}%"]);
            } else {
                $query->where('correlation_id', 'like', "%{$corr}%");
            }
        }

        if (! empty($this->filters['filter_date_from'])) {
            try {
                $query->where('occurred_at', '>=', Carbon::parse((string) $this->filters['filter_date_from'])->startOfDay());
            } catch (\Throwable) {
            }
        }

        if (! empty($this->filters['filter_date_to'])) {
            try {
                $query->where('occurred_at', '<=', Carbon::parse((string) $this->filters['filter_date_to'])->endOfDay());
            } catch (\Throwable) {
            }
        }

        return $query;
    }

    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
