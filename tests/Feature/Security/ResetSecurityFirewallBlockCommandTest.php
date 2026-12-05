<?php

namespace Tests\Feature\Security;

use App\Models\System\IpBlacklist;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ResetSecurityFirewallBlockCommandTest extends TestCase
{
    use DatabaseTransactions;

    public function test_command_can_unblock_specific_ip(): void
    {
        $ip = '103.169.32.10';
        IpBlacklist::create([
            'ip_address' => $ip,
            'reason' => 'Testing block',
            'strike_count' => 2,
            'is_permanent' => false,
            'blocked_until' => now()->addMinutes(10),
            'incident_id' => 'INC-TEST-001',
        ]);

        Cache::put('ip_blacklist_'.$ip, 'blocked', 600);
        Cache::put('ip_blacklist_state_'.$ip, ['blocked' => true], 600);
        Cache::put('failed_login_attempts:'.$ip, 5, 600);
        Cache::put('fw_probe_404_'.$ip, 10, 600);

        $this->artisan('firewall:reset', ['ip' => $ip])
            ->assertSuccessful()
            ->expectsOutputToContain("Alamat IP [{$ip}] berhasil dibuka dari blokir Security Firewall!");

        $this->assertDatabaseMissing('ip_blacklists', [
            'ip_address' => $ip,
        ]);

        $this->assertFalse(Cache::has('ip_blacklist_'.$ip));
        $this->assertFalse(Cache::has('ip_blacklist_state_'.$ip));
        $this->assertFalse(Cache::has('failed_login_attempts:'.$ip));
        $this->assertFalse(Cache::has('fw_probe_404_'.$ip));
    }

    public function test_command_validates_ip_format(): void
    {
        $this->artisan('firewall:reset', ['ip' => 'invalid-ip-string'])
            ->assertFailed();
    }

    public function test_command_can_unblock_all_ips(): void
    {
        IpBlacklist::create([
            'ip_address' => '1.2.3.4',
            'reason' => 'Strike 1',
            'is_permanent' => false,
            'blocked_until' => now()->addMinutes(5),
        ]);

        IpBlacklist::create([
            'ip_address' => '5.6.7.8',
            'reason' => 'Permanent ban',
            'is_permanent' => true,
        ]);

        $this->artisan('firewall:reset', ['--all' => true, '--force' => true])
            ->assertSuccessful()
            ->expectsOutputToContain('Berhasil membuka blokir SEMUA (2) alamat IP');

        $this->assertEquals(0, IpBlacklist::count());
    }

    public function test_command_can_clean_expired_ips_only(): void
    {
        // Expired
        IpBlacklist::create([
            'ip_address' => '10.0.0.1',
            'reason' => 'Expired block',
            'is_permanent' => false,
            'blocked_until' => now()->subMinutes(5),
        ]);

        // Still active
        IpBlacklist::create([
            'ip_address' => '10.0.0.2',
            'reason' => 'Active block',
            'is_permanent' => false,
            'blocked_until' => now()->addMinutes(15),
        ]);

        $this->artisan('firewall:reset', ['--expired' => true])
            ->assertSuccessful()
            ->expectsOutputToContain('Berhasil membersihkan 1 alamat IP blokir sementara yang sudah kedaluwarsa.');

        $this->assertDatabaseMissing('ip_blacklists', ['ip_address' => '10.0.0.1']);
        $this->assertDatabaseHas('ip_blacklists', ['ip_address' => '10.0.0.2']);
    }

    public function test_command_list_mode_shows_table(): void
    {
        IpBlacklist::create([
            'ip_address' => '192.168.1.50',
            'reason' => 'Probe 404',
            'is_permanent' => true,
            'strike_count' => 3,
        ]);

        $this->artisan('firewall:reset', ['--list' => true])
            ->assertSuccessful()
            ->expectsOutputToContain('192.168.1.50');
    }

    public function test_command_works_via_alias(): void
    {
        $ip = '172.16.0.1';
        IpBlacklist::create([
            'ip_address' => $ip,
            'reason' => 'Test alias',
            'is_permanent' => true,
        ]);

        $this->artisan('security:reset-block', ['ip' => $ip])
            ->assertSuccessful();

        $this->assertDatabaseMissing('ip_blacklists', ['ip_address' => $ip]);
    }
}
