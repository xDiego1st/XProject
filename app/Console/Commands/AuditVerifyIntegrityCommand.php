<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Platform\Audit\AuditIntegrityVerifier;
use Illuminate\Console\Command;

class AuditVerifyIntegrityCommand extends Command
{
    protected $signature = 'audit:verify-integrity {--month= : Verify a specific YYYY-MM month partition only} {--partition= : Alias for --month}';

    protected $description = 'Verify the cryptographic HMAC-SHA256 hash chain of system_audit_logs per partition';

    public function handle(AuditIntegrityVerifier $verifier): int
    {
        $monthOpt = $this->option('month') ?: $this->option('partition');
        $month = is_string($monthOpt) && trim($monthOpt) !== '' ? trim($monthOpt) : null;

        $result = $verifier->verify($month);

        if ($result['valid']) {
            $this->info("Audit ledger integrity verified: {$result['count']} entries across {$result['partitions_checked']} partition(s) are intact.");

            return self::SUCCESS;
        }

        $this->error(sprintf(
            'Audit tampering detected! partition_key=%s chain_seq=%s id=%s reason=%s',
            $result['corrupted_partition'] ?? 'unknown',
            $result['corrupted_chain_seq'] !== null ? (string) $result['corrupted_chain_seq'] : 'null',
            $result['corrupted_id'] !== null ? (string) $result['corrupted_id'] : 'null',
            $result['reason'] ?? 'Integrity check failed'
        ));

        return self::FAILURE;
    }
}
