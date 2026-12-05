<?php

namespace App\Console\Commands;

use App\Models\System\IpBlacklist;
use App\Services\System\FirewallService;
use Illuminate\Console\Command;

class ResetSecurityFirewallBlockCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'firewall:reset'
        .' {ip? : Alamat IP spesifik yang ingin dibuka blokirnya (contoh: 192.168.1.1)}'
        .' {--all : Buka blokir SEMUA alamat IP yang terdaftar}'
        .' {--expired : Bersihkan hanya alamat IP blokir sementara yang sudah habis masa aktifnya}'
        .' {--list : Tampilkan daftar alamat IP yang saat ini sedang terblokir}'
        .' {--flush-cache : Bersihkan seluruh cache status firewall dan rate limiter}'
        .' {--force : Jalankan eksekusi langsung tanpa dialog konfirmasi}';

    /**
     * The command aliases.
     *
     * @var array<int, string>
     */
    protected $aliases = [
        'security:reset-block',
        'firewall:unblock',
        'security:unblock',
    ];

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset dan buka blokir IP yang dicekal oleh Security Firewall Intercept (IpBlacklist & Cache)';

    /**
     * Execute the console command.
     */
    public function handle(FirewallService $firewall): int
    {
        $this->components->info('Security Firewall Intercept - Reset & Unblock Tool');

        // Mode 1: List all blocked IPs
        if ($this->option('list')) {
            $this->renderBlockedTable();

            return self::SUCCESS;
        }

        // Mode 2: Unblock specific IP
        $targetIp = $this->argument('ip');
        if (! empty($targetIp)) {
            return $this->handleSpecificIp(trim((string) $targetIp), $firewall);
        }

        // Mode 3: Clean expired temporary blocks only
        if ($this->option('expired')) {
            return $this->handleExpired($firewall);
        }

        // Mode 4: Unblock ALL IPs
        if ($this->option('all')) {
            return $this->handleAll($firewall);
        }

        // Mode 5: Flush cache only
        if ($this->option('flush-cache')) {
            return $this->handleFlushCache($firewall);
        }

        // Mode 6: Interactive mode when no argument or option is passed
        return $this->handleInteractive($firewall);
    }

    /**
     * Handle unblocking a specific IP.
     */
    protected function handleSpecificIp(string $ip, FirewallService $firewall): int
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            $this->components->error("Format alamat IP '{$ip}' tidak valid.");

            return self::FAILURE;
        }

        $record = IpBlacklist::where('ip_address', $ip)->first();

        if ($record) {
            $type = $record->is_permanent ? 'PERMANEN' : 'SEMENTARA';
            $strikes = $record->strike_count ?? 1;
            $reason = $record->reason ?? '-';
            $incidentId = $record->incident_id ?? '-';

            $firewall->unblock($ip, 'CLI Console: firewall:reset');

            $this->components->info("Alamat IP [{$ip}] berhasil dibuka dari blokir Security Firewall!");
            $this->table(
                ['Parameter', 'Nilai Sebelum Direset'],
                [
                    ['Alamat IP', $ip],
                    ['Tipe Blokir', $type],
                    ['Jumlah Strike', $strikes],
                    ['ID Insiden', $incidentId],
                    ['Alasan Pencekalan', $reason],
                    ['Status Saat Ini', 'UNBLOCKED / AKTIF KEMBALI'],
                ]
            );
        } else {
            // IP is not in database, but still purge all caches (rate limits, 404 probes, failed logins)
            $firewall->purgeIpCaches($ip);
            $this->components->warn("Alamat IP [{$ip}] tidak ditemukan dalam database daftar hitam.");
            $this->line(" Seluruh cache terkait IP [{$ip}] (state, 404 probe tracker, failed logins) telah dibersihkan.");
        }

        return self::SUCCESS;
    }

    /**
     * Handle unblocking expired temporary blocks.
     */
    protected function handleExpired(FirewallService $firewall): int
    {
        $count = $firewall->unblockExpired('CLI Console: firewall:reset --expired');

        if ($count === 0) {
            $this->components->info('Tidak ditemukan entri IP blokir sementara yang sudah kedaluwarsa.');
        } else {
            $this->components->info("Berhasil membersihkan {$count} alamat IP blokir sementara yang sudah kedaluwarsa.");
        }

        return self::SUCCESS;
    }

    /**
     * Handle unblocking all blocked IPs.
     */
    protected function handleAll(FirewallService $firewall): int
    {
        $total = IpBlacklist::count();

        if ($total === 0) {
            $this->components->info('Database daftar hitam bersih. Tidak ada IP yang sedang diblokir.');

            return self::SUCCESS;
        }

        if (! $this->option('force')) {
            if (! $this->input->isInteractive()) {
                $this->components->error('Operasi firewall:reset --all di mode non-interaktif wajib menyertakan flag --force.');

                return self::FAILURE;
            }

            $confirmed = $this->confirm("Apakah Anda yakin ingin membuka blokir SEMUA ({$total}) alamat IP yang terdaftar?", false);
            if (! $confirmed) {
                $this->components->warn('Operasi reset dibatalkan oleh pengguna.');

                return self::SUCCESS;
            }
        }

        $cleared = $firewall->unblockAll('CLI Console: firewall:reset --all');

        $this->components->info("Berhasil membuka blokir SEMUA ({$cleared}) alamat IP dari Security Firewall Intercept!");

        return self::SUCCESS;
    }

    /**
     * Handle cache flush for all known blacklisted IPs.
     */
    protected function handleFlushCache(FirewallService $firewall): int
    {
        $ips = IpBlacklist::pluck('ip_address');
        foreach ($ips as $ip) {
            $firewall->purgeIpCaches($ip);
        }

        $this->components->info('Seluruh cache status pencekalan firewall berhasil dibersihkan.');

        return self::SUCCESS;
    }

    /**
     * Interactive assistant mode.
     */
    protected function handleInteractive(FirewallService $firewall): int
    {
        $total = IpBlacklist::count();

        if ($total === 0) {
            $this->components->info('Saat ini tidak ada alamat IP yang terblokir di Security Firewall Intercept.');

            $inputIp = $this->ask('Masukkan alamat IP jika ingin membersihkan cache/strike spesifik (atau tekan Enter untuk keluar)');
            if (! empty($inputIp)) {
                return $this->handleSpecificIp(trim($inputIp), $firewall);
            }

            return self::SUCCESS;
        }

        $this->renderBlockedTable();

        $action = $this->choice(
            'Pilih tindakan yang ingin dilakukan:',
            [
                '1' => 'Buka blokir IP tertentu',
                '2' => "Buka blokir SEMUA IP ({$total} IP terdaftar)",
                '3' => 'Bersihkan hanya IP yang sudah kedaluwarsa (expired)',
                '4' => 'Bersihkan cache firewall',
                '5' => 'Batal & Keluar',
            ],
            '1'
        );

        return match ($action) {
            '1' => $this->interactiveSingleIp($firewall),
            '2' => $this->handleAll($firewall),
            '3' => $this->handleExpired($firewall),
            '4' => $this->handleFlushCache($firewall),
            default => $this->cancelAction(),
        };
    }

    /**
     * Interactive prompt for a single IP.
     */
    protected function interactiveSingleIp(FirewallService $firewall): int
    {
        $ip = $this->ask('Masukkan alamat IP yang ingin dibuka blokirnya');

        if (empty($ip)) {
            $this->components->warn('Alamat IP tidak boleh kosong.');

            return self::FAILURE;
        }

        return $this->handleSpecificIp(trim($ip), $firewall);
    }

    /**
     * Cancel action handler.
     */
    protected function cancelAction(): int
    {
        $this->components->warn('Operasi dibatalkan.');

        return self::SUCCESS;
    }

    /**
     * Render formatted table of currently blocked IPs.
     */
    protected function renderBlockedTable(): void
    {
        $records = IpBlacklist::orderBy('created_at', 'desc')->get();

        if ($records->isEmpty()) {
            $this->components->info('Tidak ada alamat IP yang sedang diblokir.');

            return;
        }

        $headers = ['No', 'Alamat IP', 'Tipe', 'Strike', 'Masa Blokir', 'Alasan', 'ID Insiden'];
        $rows = [];
        $i = 1;

        foreach ($records as $r) {
            $type = $r->is_permanent ? 'Permanen' : 'Sementara';
            $status = '-';

            if ($r->is_permanent || is_null($r->blocked_until)) {
                $status = 'Selamanya';
            } elseif ($r->blocked_until->isPast()) {
                $status = 'Kedaluwarsa (Siap dibersihkan)';
            } else {
                $status = 'Hingga '.$r->blocked_until->format('Y-m-d H:i:s').' ('.$r->blocked_until->diffForHumans().')';
            }

            $reason = strlen($r->reason ?? '') > 40
                ? substr($r->reason, 0, 37).'...'
                : ($r->reason ?? '-');

            $rows[] = [
                $i++,
                $r->ip_address,
                $type,
                $r->strike_count ?? 1,
                $status,
                $reason,
                $r->incident_id ?? '-',
            ];
        }

        $this->table($headers, $rows);
        $this->line(" Total: {$records->count()} alamat IP terdaftar dalam daftar hitam.");
    }
}
