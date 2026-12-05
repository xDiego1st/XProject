<?php

declare(strict_types=1);

namespace App\Jobs\Tracked;

use App\Services\System\FirewallService;
use Illuminate\Support\Facades\Log;

class BulkUnblockIpJob extends TrackedJob
{
    public int $tries = 1;

    public int $timeout = 1800;

    /**
     * @param  array<int, string>  $ipAddresses
     */
    public function __construct(
        public array $ipAddresses,
        string $token,
        array $meta = []
    ) {
        parent::__construct($token, $meta);
    }

    public function handle(FirewallService $firewall): void
    {
        $ips = array_values(array_unique(array_filter(array_map(
            static fn (mixed $ip): string => trim((string) $ip),
            $this->ipAddresses
        ), static fn (string $ip): bool => $ip !== '')));

        $total = count($ips);
        if ($total === 0) {
            $this->progressDone($this->token, 'Tidak ada IP untuk dibuka blokirnya.');

            return;
        }

        $this->progressInit($this->token, $total);

        $unblocked = 0;
        $actorName = (string) ($this->meta['actor_name'] ?? 'Admin Security Center');

        foreach ($ips as $ip) {
            $this->checkCancelled();

            try {
                if ($firewall->unblock($ip, $actorName)) {
                    $unblocked++;
                }
            } catch (\Throwable $e) {
                Log::warning("Gagal membuka blokir IP {$ip} pada BulkUnblockIpJob: ".$e->getMessage());
            }

            $this->progressTick($this->token, 1);
        }

        $this->progressDone($this->token, "Berhasil membuka blokir {$unblocked} dari {$total} alamat IP.");
    }
}
