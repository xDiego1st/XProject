<?php

declare(strict_types=1);

namespace App\Platform\Audit;

use Illuminate\Support\Facades\Schema;

class AuditIntegrityVerifier
{
    /**
     * Verify chain_seq continuity and prev_hmac/row_hmac per partition_key (YYYY-MM).
     *
     * @return array{
     *     valid: bool,
     *     count: int,
     *     partitions_checked: int,
     *     corrupted_id: int|null,
     *     corrupted_partition: string|null,
     *     corrupted_chain_seq: int|null,
     *     reason: string|null,
     *     broken_entries: array<int, array{id: int, partition_key: string, chain_seq: int|null, reason: string}>
     * }
     */
    public function verify(?string $month = null): array
    {
        if (! Schema::hasTable('system_audit_logs')) {
            return [
                'valid' => true,
                'count' => 0,
                'partitions_checked' => 0,
                'corrupted_id' => null,
                'corrupted_partition' => null,
                'corrupted_chain_seq' => null,
                'reason' => null,
                'broken_entries' => [],
            ];
        }

        $partitionsQuery = SystemAuditLog::query()
            ->select('partition_key')
            ->whereNotNull('partition_key')
            ->distinct()
            ->orderBy('partition_key');

        if ($month !== null && trim($month) !== '') {
            $partitionsQuery->where('partition_key', trim($month));
        }

        $partitions = $partitionsQuery->pluck('partition_key')->all();

        $totalVerified = 0;
        $partitionsChecked = 0;
        $brokenEntries = [];

        foreach ($partitions as $partitionKey) {
            $partitionsChecked++;
            $expectedSeq = null;
            $expectedPrevHmac = SystemAuditLog::genesisPrevHmac();
            $isFirstInQuery = true;

            $rows = SystemAuditLog::query()
                ->where('partition_key', $partitionKey)
                ->orderBy('chain_seq', 'asc')
                ->orderBy('id', 'asc')
                ->cursor();

            foreach ($rows as $log) {
                $actualSeq = $log->chain_seq !== null ? (int) $log->chain_seq : null;
                $actualPrevHmac = (string) ($log->prev_hmac ?? '');
                $actualRowHmac = (string) ($log->row_hmac ?? '');

                if ($actualSeq === null || $actualSeq < 1) {
                    $brokenEntries[] = [
                        'id' => (int) $log->id,
                        'partition_key' => (string) $partitionKey,
                        'chain_seq' => $actualSeq,
                        'reason' => 'Missing or invalid chain_seq',
                    ];

                    continue;
                }

                if ($isFirstInQuery) {
                    if ($actualSeq !== 1) {
                        $brokenEntries[] = [
                            'id' => (int) $log->id,
                            'partition_key' => (string) $partitionKey,
                            'chain_seq' => $actualSeq,
                            'reason' => "Missing leading audit chain entries (expected chain_seq 1, got {$actualSeq})",
                        ];
                    } elseif (! hash_equals(SystemAuditLog::genesisPrevHmac(), $actualPrevHmac)) {
                        $brokenEntries[] = [
                            'id' => (int) $log->id,
                            'partition_key' => (string) $partitionKey,
                            'chain_seq' => $actualSeq,
                            'reason' => 'Genesis prev_hmac mismatch',
                        ];
                    }
                    $expectedPrevHmac = $actualPrevHmac;
                    $expectedSeq = $actualSeq;
                    $isFirstInQuery = false;
                } else {
                    if ($actualSeq !== $expectedSeq) {
                        $brokenEntries[] = [
                            'id' => (int) $log->id,
                            'partition_key' => (string) $partitionKey,
                            'chain_seq' => $actualSeq,
                            'reason' => "chain_seq gap/mismatch (expected {$expectedSeq}, got {$actualSeq})",
                        ];
                    } elseif (! hash_equals($expectedPrevHmac, $actualPrevHmac)) {
                        $brokenEntries[] = [
                            'id' => (int) $log->id,
                            'partition_key' => (string) $partitionKey,
                            'chain_seq' => $actualSeq,
                            'reason' => 'prev_hmac chain link broken',
                        ];
                    }
                }

                $computedRowHmac = SystemAuditLog::computeRowHmac([
                    'partition_key' => $log->partition_key,
                    'chain_seq' => $log->chain_seq,
                    'correlation_id' => $log->correlation_id,
                    'stream' => $log->stream,
                    'module' => $log->module,
                    'action' => $log->action,
                    'status' => $log->status,
                    'severity' => $log->severity,
                    'actor_id' => $log->actor_id,
                    'subject_type' => $log->subject_type,
                    'subject_id' => $log->subject_id,
                    'old_values' => $log->old_values,
                    'new_values' => $log->new_values,
                    'metadata' => $log->metadata,
                    'occurred_at' => $log->occurred_at,
                ], $actualPrevHmac);

                if ($actualRowHmac === '' || ! hash_equals($computedRowHmac, $actualRowHmac)) {
                    $brokenEntries[] = [
                        'id' => (int) $log->id,
                        'partition_key' => (string) $partitionKey,
                        'chain_seq' => $actualSeq,
                        'reason' => 'row_hmac signature mismatch',
                    ];
                } else {
                    $totalVerified++;
                }

                $expectedPrevHmac = $actualRowHmac;
                $expectedSeq = $actualSeq + 1;
            }
        }

        $firstBroken = $brokenEntries[0] ?? null;

        return [
            'valid' => $brokenEntries === [],
            'count' => $totalVerified,
            'partitions_checked' => $partitionsChecked,
            'corrupted_id' => $firstBroken['id'] ?? null,
            'corrupted_partition' => $firstBroken['partition_key'] ?? null,
            'corrupted_chain_seq' => $firstBroken['chain_seq'] ?? null,
            'reason' => $firstBroken['reason'] ?? null,
            'broken_entries' => $brokenEntries,
        ];
    }
}
