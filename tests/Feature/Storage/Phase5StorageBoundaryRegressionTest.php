<?php

declare(strict_types=1);

namespace Tests\Feature\Storage;

use App\Http\Controllers\MediaController;
use App\Jobs\Storage\ScanStorageOrphansJob;
use App\Livewire\System\CloudStorage\Browser\CloudFileBrowser;
use App\Livewire\System\CloudStorage\Providers\ProviderForm;
use App\Models\CloudStorageConnection;
use App\Models\Iam\IamUserOverride;
use App\Models\Media;
use App\Models\StorageScanHistory;
use App\Models\User;
use App\Models\WebSettings;
use App\Platform\Storage\Providers\GoogleDriveProvider;
use App\Services\System\StorageService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Google\Client as GoogleClient;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\UsesIsolatedStoragePath;
use Tests\TestCase;

class Phase5StorageBoundaryRegressionTest extends TestCase
{
    use RefreshDatabase;
    use UsesIsolatedStoragePath;

    protected User $superAdmin;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->superAdmin = User::factory()->create(['status_account' => 1]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->regularUser = User::factory()->create(['status_account' => 1]);
        $this->regularUser->syncRoles(['USER']);
    }

    public function test_provider_form_rejects_save_and_edit_without_active_sudo_mode(): void
    {
        $this->actingAs($this->superAdmin);
        $this->assertFalse(session()->has('auth.password_confirmed_at'));

        // Creating a new cloud storage connection without 10-min sudo mode must be rejected
        Livewire::test(ProviderForm::class)
            ->set('driver', 'local')
            ->set('name', 'Unconfirmed Sudo Conn')
            ->set('localDisk', 'private')
            ->set('rootFolder', 'backups')
            ->call('saveAndConnect')
            ->assertForbidden();

        $this->assertDatabaseMissing('cloud_storage_connections', [
            'name' => 'Unconfirmed Sudo Conn',
        ]);

        // Editing an existing cloud storage connection without 10-min sudo mode must also be rejected
        $existing = CloudStorageConnection::create([
            'name' => 'Original Safe Conn',
            'driver' => 'local',
            'is_active' => true,
            'root_folder' => 'backups',
            'credentials_encrypted' => ['disk' => 'private'],
        ]);

        Livewire::test(ProviderForm::class, ['id' => (string) $existing->id])
            ->set('name', 'Tampered Without Sudo')
            ->call('saveAndConnect')
            ->assertForbidden();

        $this->assertSame('Original Safe Conn', $existing->fresh()?->name);
    }

    public function test_oauth_callback_rejects_missing_and_malformed_array_state_without_php_warning(): void
    {
        $this->actingAs($this->superAdmin)
            ->withSession([
                'cloud_storage_oauth_state' => 'expected-csrf-state',
                'cloud_storage_oauth_connection_id' => 1,
            ])
            ->get(route('admin.system.storage.oauth.callback', ['code' => 'auth-code-123']))
            ->assertForbidden();

        // Malformed ?state[]=... must be rejected cleanly with 403/422 (no Array to string conversion warning)
        $warningTriggered = false;
        set_error_handler(static function (int $severity) use (&$warningTriggered): bool {
            if ($severity === E_WARNING) {
                $warningTriggered = true;
            }

            return true;
        });

        try {
            $response = $this->actingAs($this->superAdmin)
                ->withSession([
                    'cloud_storage_oauth_state' => 'expected-csrf-state',
                    'cloud_storage_oauth_connection_id' => 1,
                ])
                ->get(route('admin.system.storage.oauth.callback').'?state[]=tampered&code=auth-code-123');
        } finally {
            restore_error_handler();
        }

        $this->assertTrue(in_array($response->getStatusCode(), [403, 422], true));
        $this->assertFalse($warningTriggered, 'OAuthController::callback() must not trigger a PHP Warning on array state query param.');
    }

    public function test_google_drive_provider_enforces_root_folder_id_jail_and_refreshes_expired_token_on_list(): void
    {
        $connection = CloudStorageConnection::create([
            'name' => 'GDrive Jailed',
            'driver' => 'gdrive',
            'is_active' => true,
            'root_folder' => 'root-folder-id-123',
            'token_expires_at' => now()->subMinutes(10),
            'credentials_encrypted' => [
                'client_id' => 'cid',
                'client_secret' => 'csec',
                'access_token' => 'expired-token',
                'refresh_token' => 'refresh-token-123',
            ],
        ]);

        $mock = new MockHandler([
            // 1. Folder outside root_folder (parent = 'root')
            new Psr7Response(200, ['Content-Type' => 'application/json'], (string) json_encode([
                'id' => 'outside-folder',
                'parents' => ['root'],
            ])),
            // 2. Folder inside root_folder
            new Psr7Response(200, ['Content-Type' => 'application/json'], (string) json_encode([
                'id' => 'child-folder',
                'parents' => ['root-folder-id-123'],
            ])),
            // 3. listFiles for child-folder
            new Psr7Response(200, ['Content-Type' => 'application/json'], (string) json_encode([
                'files' => [
                    ['id' => 'file-1', 'name' => 'archive.zip', 'mimeType' => 'application/zip', 'size' => '512'],
                ],
            ])),
        ]);

        $client = new GoogleClient;
        $client->setHttpClient(new GuzzleClient(['handler' => HandlerStack::create($mock)]));

        $provider = new GoogleDriveProvider(
            connection: $connection,
            client: $client,
            tokenRefresher: static fn (string $refreshToken): array => [
                'access_token' => 'refreshed-access-token',
                'expires_in' => 3600,
            ]
        );

        try {
            $provider->listDirectory('outside-folder');
            $this->fail('Expected AuthorizationException when escaping Google Drive root_folder_id.');
        } catch (AuthorizationException) {
            // Expected
        }

        $fresh = $connection->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame('refreshed-access-token', $fresh->credentials_encrypted['access_token']);
        $this->assertTrue($fresh->token_expires_at->isFuture());

        $files = $provider->listDirectory('child-folder');
        $this->assertCount(1, $files);
        $this->assertSame('archive.zip', $files[0]['name']);
    }

    public function test_cloud_file_browser_blocks_traversal_prefix_collision_and_null_byte_payloads(): void
    {
        Storage::fake('private');
        Storage::disk('private')->put('allowed-root/nested/ok.txt', 'ok');
        Storage::disk('private')->put('allowed-root-sibling/secret.txt', 'secret');

        $conn = CloudStorageConnection::create([
            'name' => 'Local Jail',
            'driver' => 'local',
            'is_default' => true,
            'is_active' => true,
            'root_folder' => 'allowed-root',
            'credentials_encrypted' => ['disk' => 'private'],
        ]);

        $this->actingAs($this->superAdmin);

        foreach ([
            '../outside',
            'allowed-root/../../etc',
            'allowed-root-sibling',
            "allowed-root\0evil",
            'allowed-root\\..\\outside',
        ] as $payload) {
            Livewire::test(CloudFileBrowser::class)
                ->call('switchConnection', $conn->id)
                ->call('loadDirectory', $payload, 'probe')
                ->assertForbidden();
        }
    }

    public function test_media_controller_forces_attachment_for_pdf_txt_html_svg_and_rejects_tampered_signed_url_and_idor(): void
    {
        Storage::fake('private');

        $permView = Permission::firstOrCreate(['name' => 'media.view', 'guard_name' => 'web']);
        $permDownload = Permission::firstOrCreate(['name' => 'media.download', 'guard_name' => 'web']);

        $owner = User::factory()->create(['status_account' => 1]);
        $owner->syncRoles(['USER']);

        $attacker = User::factory()->create(['status_account' => 1]);
        $attacker->syncRoles(['USER']);

        foreach ([$owner, $attacker] as $u) {
            IamUserOverride::create([
                'user_id' => $u->id,
                'permission_id' => $permView->id,
                'effect' => 'allow',
                'reason' => 'Regression test view',
                'granted_by' => $this->superAdmin->id,
            ]);
            IamUserOverride::create([
                'user_id' => $u->id,
                'permission_id' => $permDownload->id,
                'effect' => 'allow',
                'reason' => 'Regression test download',
                'granted_by' => $this->superAdmin->id,
            ]);
        }

        $samples = [
            ['file_name' => 'report.pdf', 'mime_type' => 'application/pdf', 'content' => '%PDF-1.4 payload'],
            ['file_name' => 'readme.txt', 'mime_type' => 'text/plain', 'content' => 'plain text'],
            ['file_name' => 'xss.html', 'mime_type' => 'text/html', 'content' => '<html><script>alert(1)</script></html>'],
            ['file_name' => 'vector.svg', 'mime_type' => 'image/svg+xml', 'content' => '<svg onload="alert(1)"/>'],
        ];

        foreach ($samples as $sample) {
            $media = Media::create([
                'model_type' => User::class,
                'model_id' => (string) $owner->id,
                'collection_name' => 'private_docs',
                'name' => pathinfo($sample['file_name'], PATHINFO_FILENAME),
                'file_name' => $sample['file_name'],
                'mime_type' => $sample['mime_type'],
                'disk' => 'private',
                'size' => strlen($sample['content']),
                'manipulations' => [],
                'custom_properties' => [],
                'generated_conversions' => [],
                'responsive_images' => [],
            ]);
            Storage::disk('private')->put($media->getPathRelativeToRoot(), $sample['content']);

            $resOwner = $this->actingAs($owner)->get(route('media.show', $media));
            $resOwner->assertOk();
            $this->assertStringStartsWith('attachment;', (string) $resOwner->headers->get('Content-Disposition'));
            $this->assertSame('nosniff', $resOwner->headers->get('X-Content-Type-Options'));

            // Cross-user IDOR denied on both show and download endpoints
            $this->actingAs($attacker)->get(route('media.show', $media))->assertForbidden();
            $this->actingAs($attacker)->get(route('media.download', $media))->assertForbidden();

            // Tampered signed URL (query param modified or signature altered) rejected 403
            $signedUrl = MediaController::signedUrl($media, 10, 'show');
            $this->get(str_replace('action=show', 'action=download', $signedUrl))->assertForbidden();
            $this->get($signedUrl.'tamper')->assertForbidden();
        }
    }

    public function test_orphan_scan_protects_active_web_settings_logo_and_user_profile_photo(): void
    {
        $unique = uniqid('reg_');
        $publicRoot = storage_path('app/public');

        $logoRel = "logos/{$unique}_brand.png";
        $photoRel = "profile-photos/{$unique}_avatar.png";
        $orphanRel = "orphans/{$unique}_ghost.txt";

        $logoAbs = $publicRoot.'/'.$logoRel;
        $photoAbs = $publicRoot.'/'.$photoRel;
        $orphanAbs = $publicRoot.'/'.$orphanRel;

        File::ensureDirectoryExists(dirname($logoAbs));
        File::ensureDirectoryExists(dirname($photoAbs));
        File::ensureDirectoryExists(dirname($orphanAbs));

        file_put_contents($logoAbs, 'active-web-logo');
        file_put_contents($photoAbs, 'active-profile-photo');
        file_put_contents($orphanAbs, 'unregistered-orphan');

        try {
            WebSettings::set('app_logo', 'storage/'.$logoRel, 'string', 'branding', true);

            User::factory()->create([
                'status_account' => 1,
                'profile_photo_path' => $photoRel,
            ]);

            $job = new ScanStorageOrphansJob(deep: true, initiatedBy: $this->superAdmin->id);
            $job->handle(app(StorageService::class));

            $scan = StorageScanHistory::where('status', 'completed')->latest()->first();
            $this->assertNotNull($scan);

            $orphanedPaths = collect($scan->scan_summary['orphaned_files'] ?? [])
                ->pluck('file_path')
                ->all();

            $this->assertNotContains($logoRel, $orphanedPaths, 'Active WebSettings logo must NEVER be flagged as an orphan.');
            $this->assertNotContains($photoRel, $orphanedPaths, 'Active User::profile_photo_path must NEVER be flagged as an orphan.');
            $this->assertContains($orphanRel, $orphanedPaths);
        } finally {
            File::delete($logoAbs);
            File::delete($photoAbs);
            File::delete($orphanAbs);
            @rmdir(dirname($logoAbs));
            @rmdir(dirname($photoAbs));
            @rmdir(dirname($orphanAbs));
        }
    }
}
