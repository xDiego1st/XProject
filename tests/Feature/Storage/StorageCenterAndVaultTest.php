<?php

declare(strict_types=1);

namespace Tests\Feature\Storage;

use App\Http\Controllers\MediaController;
use App\Jobs\Storage\ScanStorageOrphansJob;
use App\Jobs\Tracked\BulkStorageActionJob;
use App\Jobs\Tracked\UploadBackupToCloudJob;
use App\Livewire\System\CloudStorage\Browser\CloudFileBrowser;
use App\Livewire\System\CloudStorage\Dashboard\HealthDashboard;
use App\Livewire\System\CloudStorage\Monitoring\UploadQueueIndex;
use App\Livewire\System\CloudStorage\Providers\ProviderForm;
use App\Livewire\System\CloudStorage\Providers\ProviderIndex;
use App\Livewire\System\CloudStorage\Providers\ProviderSettings;
use App\Livewire\System\StorageCenter;
use App\Models\CloudStorageConnection;
use App\Models\Iam\IamUserOverride;
use App\Models\Media;
use App\Models\StorageScanHistory;
use App\Models\User;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Contracts\StorageProviderContract;
use App\Platform\Storage\CloudStorageManager;
use App\Platform\Storage\DefaultFileScanner;
use App\Platform\Storage\Providers\GoogleDriveProvider;
use App\Platform\Storage\Providers\LocalStorageProvider;
use App\Platform\Storage\Providers\S3CompatibleProvider;
use App\Platform\Storage\StorageFilesystemBridge;
use App\Platform\System\Backup\Backup;
use App\Platform\System\Backup\BackupService;
use App\Policies\UserPolicy;
use App\Services\System\StorageService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\UsesIsolatedStoragePath;
use Tests\TestCase;

class StorageCenterAndVaultTest extends TestCase
{
    use RefreshDatabase;
    use UsesIsolatedStoragePath;

    protected User $superAdmin;

    protected User $adminUser;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->superAdmin = User::factory()->create(['status_account' => 1]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->adminUser = User::factory()->create(['status_account' => 1]);
        $this->adminUser->syncRoles(['ADMIN']);

        $this->regularUser = User::factory()->create(['status_account' => 1]);
        $this->regularUser->syncRoles(['USER']);
    }

    public function test_local_and_s3_providers_implement_contract_and_stream_within_root_jail(): void
    {
        Storage::fake('private');
        Storage::fake('s3');

        $localConn = CloudStorageConnection::create([
            'name' => 'Private Vault Local',
            'driver' => 'local',
            'is_default' => true,
            'is_active' => true,
            'root_folder' => 'tenant-vault',
            'credentials_encrypted' => ['disk' => 'private'],
        ]);

        $s3Conn = CloudStorageConnection::create([
            'name' => 'MinIO S3 Vault',
            'driver' => 's3',
            'is_default' => false,
            'is_active' => true,
            'root_folder' => 's3-backups',
            'credentials_encrypted' => ['disk' => 's3'],
        ]);

        $manager = app(CloudStorageManager::class);

        $localProvider = $manager->driver($localConn);
        $this->assertInstanceOf(StorageProviderContract::class, $localProvider);
        $this->assertInstanceOf(LocalStorageProvider::class, $localProvider);

        $stream = fopen('php://temp', 'rb+');
        fwrite($stream, 'streamed-local-payload');
        rewind($stream);

        $this->assertTrue($localProvider->upload('docs/report.txt', $stream));
        fclose($stream);

        $this->assertTrue($localProvider->exists('docs/report.txt'));
        Storage::disk('private')->assertExists('tenant-vault/docs/report.txt');

        $localDownload = $localProvider->streamDownload('docs/report.txt', 'report.txt');
        $this->assertSame('nosniff', $localDownload->headers->get('X-Content-Type-Options'));
        ob_start();
        $localDownload->sendContent();
        $localBody = ob_get_clean();
        $this->assertSame('streamed-local-payload', $localBody);

        $this->assertTrue($localProvider->healthCheck()['healthy']);
        $this->assertTrue($localProvider->delete('docs/report.txt'));
        $this->assertFalse($localProvider->exists('docs/report.txt'));

        // S3 provider via Storage::fake('s3')
        $s3Provider = $manager->driver($s3Conn);
        $this->assertInstanceOf(StorageProviderContract::class, $s3Provider);
        $this->assertInstanceOf(S3CompatibleProvider::class, $s3Provider);

        $s3Stream = fopen('php://temp', 'rb+');
        fwrite($s3Stream, 'streamed-s3-payload');
        rewind($s3Stream);

        $this->assertTrue($s3Provider->upload('archive.zip', $s3Stream));
        fclose($s3Stream);

        $this->assertTrue($s3Provider->exists('archive.zip'));
        Storage::disk('s3')->assertExists('s3-backups/archive.zip');

        $s3Download = $s3Provider->streamDownload('archive.zip');
        $this->assertSame('nosniff', $s3Download->headers->get('X-Content-Type-Options'));
        ob_start();
        $s3Download->sendContent();
        $s3Body = ob_get_clean();
        $this->assertSame('streamed-s3-payload', $s3Body);

        $this->assertTrue($s3Provider->healthCheck()['healthy']);
        $this->assertTrue($s3Provider->delete('archive.zip'));
        $this->assertFalse($s3Provider->exists('archive.zip'));

        // Path traversal rejection
        $this->expectException(AuthorizationException::class);
        $s3Provider->exists('../../etc/passwd');
    }

    public function test_google_drive_provider_auto_refreshes_expired_token_and_persists_to_db(): void
    {
        $connection = CloudStorageConnection::create([
            'name' => 'Corporate Google Drive',
            'driver' => 'gdrive',
            'is_active' => true,
            'root_folder' => 'gdrive-root-123',
            'token_expires_at' => now()->subMinutes(15),
            'credentials_encrypted' => [
                'client_id' => 'cid-123',
                'client_secret' => 'csecret-xyz',
                'access_token' => 'expired-access-token',
                'refresh_token' => 'valid-refresh-token',
            ],
        ]);

        $refresherCalled = false;
        $provider = new GoogleDriveProvider(
            connection: $connection,
            tokenRefresher: static function (string $refreshToken) use (&$refresherCalled): array {
                $refresherCalled = true;
                self::assertSame('valid-refresh-token', $refreshToken);

                return [
                    'access_token' => 'fresh-access-token-999',
                    'expires_in' => 3600,
                ];
            }
        );

        $provider->ensureValidAccessToken();

        $this->assertTrue($refresherCalled);

        $freshConnection = $connection->fresh();
        $this->assertNotNull($freshConnection);
        $this->assertSame('fresh-access-token-999', $freshConnection->credentials_encrypted['access_token']);
        $this->assertSame('valid-refresh-token', $freshConnection->credentials_encrypted['refresh_token']);
        $this->assertTrue($freshConnection->token_expires_at->isFuture());
    }

    public function test_oauth_callback_enforces_super_admin_and_csrf_state_validation(): void
    {
        // Non-SUPER-ADMIN must be rejected 403
        $this->actingAs($this->adminUser)
            ->withSession([
                'cloud_storage_oauth_state' => 'expected-csrf-state',
                'cloud_storage_oauth_connection_id' => 1,
            ])
            ->get(route('admin.system.storage.oauth.callback', [
                'state' => 'expected-csrf-state',
                'code' => 'auth-code-123',
            ]))
            ->assertForbidden();

        // SUPER-ADMIN with mismatched CSRF state must be rejected 403
        $this->actingAs($this->superAdmin)
            ->withSession([
                'cloud_storage_oauth_state' => 'expected-csrf-state',
                'cloud_storage_oauth_connection_id' => 1,
            ])
            ->get(route('admin.system.storage.oauth.callback', [
                'state' => 'tampered-csrf-state',
                'code' => 'auth-code-123',
            ]))
            ->assertForbidden();
    }

    public function test_provider_form_does_not_leak_secrets_and_cloud_browser_enforces_root_jail(): void
    {
        Storage::fake('private');
        Storage::disk('private')->put('allowed-root/nested/report.txt', 'ok');
        Storage::disk('private')->put('outside-secret/top-secret.txt', 'secret');

        $connection = CloudStorageConnection::create([
            'name' => 'Secret Encrypted Conn',
            'driver' => 'gdrive',
            'is_default' => true,
            'is_active' => true,
            'root_folder' => 'allowed-root',
            'credentials_encrypted' => [
                'client_id' => 'public-client-id',
                'client_secret' => 'SUPER_SECRET_NEVER_EXPOSE',
                'access_token' => 'SECRET_ACCESS_TOKEN',
                'refresh_token' => 'SECRET_REFRESH_TOKEN',
            ],
        ]);

        $this->actingAs($this->superAdmin);

        $component = Livewire::test(ProviderForm::class, ['id' => (string) $connection->id])
            ->assertSet('clientId', 'public-client-id')
            ->assertSet('clientSecret', '')
            ->assertSet('hasStoredSecret', true);

        $snapshotHtml = $component->html();
        $this->assertStringNotContainsString('SUPER_SECRET_NEVER_EXPOSE', $snapshotHtml);
        $this->assertStringNotContainsString('SECRET_ACCESS_TOKEN', $snapshotHtml);
        $this->assertStringNotContainsString('SECRET_REFRESH_TOKEN', $snapshotHtml);

        $localJailedConn = CloudStorageConnection::create([
            'name' => 'Jailed Local Conn',
            'driver' => 'local',
            'is_default' => true,
            'is_active' => true,
            'root_folder' => 'allowed-root',
            'credentials_encrypted' => ['disk' => 'private'],
        ]);

        // Accessing nested folder inside root_folder succeeds
        Livewire::test(CloudFileBrowser::class)
            ->call('switchConnection', $localJailedConn->id)
            ->call('loadDirectory', 'allowed-root/nested', 'nested')
            ->assertSet('currentFolderId', 'allowed-root/nested');

        // Attempting to escape root_folder fails with HTTP 403 Forbidden
        Livewire::test(CloudFileBrowser::class)
            ->call('switchConnection', $localJailedConn->id)
            ->call('loadDirectory', 'outside-secret', 'outside')
            ->assertForbidden();
    }

    public function test_media_policy_is_fail_closed_and_prevents_idor(): void
    {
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
                'reason' => 'Test media view grant',
                'granted_by' => $this->superAdmin->id,
            ]);
            IamUserOverride::create([
                'user_id' => $u->id,
                'permission_id' => $permDownload->id,
                'effect' => 'allow',
                'reason' => 'Test media download grant',
                'granted_by' => $this->superAdmin->id,
            ]);
        }

        $unprivileged = User::factory()->create(['status_account' => 1]);
        $unprivileged->syncRoles(['USER']);

        $media = Media::create([
            'model_type' => User::class,
            'model_id' => (string) $owner->id,
            'collection_name' => 'private_docs',
            'name' => 'contract',
            'file_name' => 'contract.pdf',
            'mime_type' => 'application/pdf',
            'disk' => 'private',
            'size' => 128,
            'manipulations' => [],
            'custom_properties' => [],
            'generated_conversions' => [],
            'responsive_images' => [],
        ]);

        // Unprivileged user without media.view denied
        $this->assertFalse(Gate::forUser($unprivileged)->allows('view', $media));
        $this->assertFalse(Gate::forUser($unprivileged)->allows('download', $media));

        // Attacker WITH media.view trying IDOR on $owner's media denied
        $this->assertFalse(Gate::forUser($attacker)->allows('view', $media));
        $this->assertFalse(Gate::forUser($attacker)->allows('download', $media));

        // Media with missing/non-existent owner model must also fail-closed for non-managers
        $orphanMedia = Media::create([
            'model_type' => 'App\\Models\\NonExistentModelClass',
            'model_id' => '99999',
            'collection_name' => 'private_docs',
            'name' => 'orphan',
            'file_name' => 'orphan.pdf',
            'mime_type' => 'application/pdf',
            'disk' => 'private',
            'size' => 64,
            'manipulations' => [],
            'custom_properties' => [],
            'generated_conversions' => [],
            'responsive_images' => [],
        ]);
        $this->assertFalse(Gate::forUser($attacker)->allows('view', $orphanMedia));

        // Owner & SUPER-ADMIN allowed
        $this->assertTrue(Gate::forUser($owner)->allows('view', $media));
        $this->assertTrue(Gate::forUser($owner)->allows('download', $media));
        $this->assertTrue(Gate::forUser($this->superAdmin)->allows('view', $media));

        // Fail-closed when owner policy throws an exception
        $throwingPolicy = new class
        {
            public function viewMedia(): bool
            {
                throw new \RuntimeException('Simulated policy failure');
            }
        };
        Gate::policy(User::class, $throwingPolicy::class);
        $this->assertFalse(Gate::forUser($owner)->allows('view', $media));
        Gate::policy(User::class, UserPolicy::class);
    }

    public function test_media_controller_forces_attachment_and_nosniff_for_non_raster_and_validates_signed_urls(): void
    {
        Storage::fake('private');

        Route::middleware('web')->group(function (): void {
            Route::get('/__test-media/{media}', [MediaController::class, 'show'])->name('test.media.show');
            Route::get('/__test-media/{media}/signed', [MediaController::class, 'signed'])->name('media.signed');
        });
        Route::getRoutes()->refreshNameLookups();

        $svgMedia = Media::create([
            'model_type' => User::class,
            'model_id' => (string) $this->superAdmin->id,
            'collection_name' => 'attachments',
            'name' => 'evil',
            'file_name' => 'evil.svg',
            'mime_type' => 'image/svg+xml',
            'disk' => 'private',
            'size' => 45,
            'manipulations' => [],
            'custom_properties' => [],
            'generated_conversions' => [],
            'responsive_images' => [],
        ]);

        Storage::disk('private')->put($svgMedia->getPathRelativeToRoot(), '<svg onload="alert(1)"></svg>');

        // Non-raster SVG accessed via show() must force attachment + nosniff
        $res = $this->actingAs($this->superAdmin)->get('/__test-media/'.$svgMedia->id);
        $res->assertOk();
        $this->assertStringStartsWith('attachment;', (string) $res->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $res->headers->get('X-Content-Type-Options'));

        // Unprivileged user denied 403
        $this->actingAs($this->regularUser)
            ->get('/__test-media/'.$svgMedia->id)
            ->assertForbidden();

        // Valid signed URL succeeds without session role bypass
        $signedUrl = MediaController::signedUrl($svgMedia, 10, 'show');
        $signedRes = $this->get($signedUrl);
        $signedRes->assertOk();
        $this->assertStringStartsWith('attachment;', (string) $signedRes->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $signedRes->headers->get('X-Content-Type-Options'));

        // Expired / tampered signed URL rejected 403
        $expiredUrl = URL::temporarySignedRoute('media.signed', now()->subMinute(), [
            'media' => $svgMedia->id,
            'action' => 'show',
        ]);
        $this->get($expiredUrl)->assertForbidden();
    }

    public function test_default_file_scanner_blocks_fake_images_php_and_svg_payloads(): void
    {
        $scanner = new DefaultFileScanner;
        $tmpDir = storage_path('framework/testing_scanner_'.uniqid());
        File::makeDirectory($tmpDir, 0755, true);

        try {
            // 1. PHP payload disguised with .png extension
            $fakePng = $tmpDir.'/shell.png';
            file_put_contents($fakePng, "<?php system(\$_GET['cmd']); ?>");
            $resPhp = $scanner->scan($fakePng);
            $this->assertFalse($resPhp['clean']);

            // 2. SVG payload disguised as .jpg or .svg
            $svgFile = $tmpDir.'/xss.svg';
            file_put_contents($svgFile, '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>');
            $resSvg = $scanner->scan($svgFile);
            $this->assertFalse($resSvg['clean']);

            // 3. Fake PDF without %PDF- magic header
            $fakePdf = $tmpDir.'/fake.pdf';
            file_put_contents($fakePdf, '<html><script>alert(1)</script></html>');
            $resPdf = $scanner->scan($fakePdf);
            $this->assertFalse($resPdf['clean']);

            // 4. Genuine 1x1 PNG passes
            $validPng = $tmpDir.'/valid.png';
            $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
            file_put_contents($validPng, $pngBinary);
            $resValid = $scanner->scan($validPng);
            $this->assertTrue($resValid['clean']);
        } finally {
            File::deleteDirectory($tmpDir);
        }
    }

    public function test_registered_file_manifest_registry_protects_active_files_during_async_orphan_scan(): void
    {
        $unique = uniqid('sto_');
        $publicRoot = storage_path('app/public');
        $privateRoot = storage_path('app/private');

        $logoRel = "logos/{$unique}_logo.png";
        $sigRel = "signatures/{$unique}_sig.png";
        $orphanRel = "orphans/{$unique}_ghost.txt";

        $logoAbs = $publicRoot.'/'.$logoRel;
        $sigAbs = $privateRoot.'/'.$sigRel;
        $orphanAbs = $publicRoot.'/'.$orphanRel;

        File::ensureDirectoryExists(dirname($logoAbs));
        File::ensureDirectoryExists(dirname($sigAbs));
        File::ensureDirectoryExists(dirname($orphanAbs));

        file_put_contents($logoAbs, 'active-logo-bytes');
        file_put_contents($sigAbs, 'active-signature-bytes');
        file_put_contents($orphanAbs, 'unregistered-orphan-bytes');

        try {
            $registry = app(RegisteredFileManifestRegistry::class);
            $registry->register("test.active_assets_{$unique}", static fn (): array => [
                $logoRel,
                $sigRel,
            ]);

            $job = new ScanStorageOrphansJob(deep: true, initiatedBy: $this->superAdmin->id);
            $job->handle(app(StorageService::class));

            $scan = StorageScanHistory::where('status', 'completed')->latest()->first();
            $this->assertNotNull($scan);

            $orphanedPaths = collect($scan->scan_summary['orphaned_files'] ?? [])
                ->pluck('file_path')
                ->all();

            $this->assertNotContains($logoRel, $orphanedPaths);
            $this->assertNotContains($sigRel, $orphanedPaths);
            $this->assertContains($orphanRel, $orphanedPaths);
        } finally {
            File::delete($logoAbs);
            File::delete($sigAbs);
            File::delete($orphanAbs);
            @rmdir(dirname($logoAbs));
            @rmdir(dirname($sigAbs));
            @rmdir(dirname($orphanAbs));
        }
    }

    public function test_storage_center_and_cloud_storage_components_enforce_authorization_and_render(): void
    {
        $conn = CloudStorageConnection::create([
            'name' => 'Local Private Test',
            'driver' => 'local',
            'is_default' => true,
            'is_active' => true,
            'root_folder' => 'backups',
            'credentials_encrypted' => ['disk' => 'private'],
        ]);

        $this->actingAs($this->regularUser);
        Livewire::test(StorageCenter::class)->assertForbidden();
        Livewire::test(ProviderIndex::class)->assertForbidden();
        Livewire::test(HealthDashboard::class)->assertForbidden();
        Livewire::test(UploadQueueIndex::class)->assertForbidden();

        $this->actingAs($this->superAdmin);
        Livewire::test(StorageCenter::class)
            ->assertStatus(200)
            ->assertSee('Storage Center Enterprise');

        Livewire::test(ProviderIndex::class)
            ->assertStatus(200)
            ->assertSee('Local Private Test');

        Livewire::test(ProviderSettings::class, ['id' => (string) $conn->id])
            ->assertStatus(200)
            ->assertSee('Local Private Test');

        Livewire::test(HealthDashboard::class)
            ->assertStatus(200)
            ->call('loadDataInit')
            ->assertSee('Cloud Health')
            ->assertSee('Success Rate')
            ->assertSee('Local Private Test')
            ->call('selectConnection', $conn->id)
            ->assertSet('selectedConnectionId', $conn->id)
            ->call('setUploadStatusFilter', 'failed')
            ->assertSet('uploadStatusFilter', 'failed')
            ->call('refreshHealth')
            ->assertStatus(200);

        Livewire::test(UploadQueueIndex::class)
            ->assertStatus(200)
            ->assertSee('Upload Queue Monitor');
    }

    public function test_storage_extend_flysystem_bridges_resolve_cleanly(): void
    {
        Storage::fake('private');
        Storage::fake('s3');

        $localConn = CloudStorageConnection::create([
            'name' => 'Bridge Local',
            'driver' => 'local',
            'is_active' => true,
            'root_folder' => 'bridge-local',
            'credentials_encrypted' => ['disk' => 'private'],
        ]);

        $s3Conn = CloudStorageConnection::create([
            'name' => 'Bridge S3',
            'driver' => 's3',
            'is_active' => true,
            'root_folder' => 'bridge-s3',
            'credentials_encrypted' => ['disk' => 's3'],
        ]);

        $gdriveConn = CloudStorageConnection::create([
            'name' => 'Bridge GDrive',
            'driver' => 'gdrive',
            'is_active' => true,
            'root_folder' => 'gdrive-root',
            'credentials_encrypted' => [
                'client_id' => 'cid',
                'client_secret' => 'csecret',
                'access_token' => 'token',
            ],
        ]);

        $localBridge = Storage::build(['driver' => 'platform-local', 'connection' => $localConn]);
        $this->assertInstanceOf(FilesystemAdapter::class, $localBridge);
        $this->assertInstanceOf(StorageFilesystemBridge::class, $localBridge->getAdapter());
        $this->assertTrue($localBridge->put('hello.txt', 'bridge-local-data'));
        $this->assertTrue($localBridge->exists('hello.txt'));
        $this->assertSame('bridge-local-data', $localBridge->get('hello.txt'));
        $this->assertTrue($localBridge->delete('hello.txt'));
        $this->assertFalse($localBridge->exists('hello.txt'));

        $s3Bridge = Storage::build(['driver' => 'platform-s3', 'connection' => $s3Conn]);
        $this->assertInstanceOf(FilesystemAdapter::class, $s3Bridge);
        $this->assertInstanceOf(StorageFilesystemBridge::class, $s3Bridge->getAdapter());
        $this->assertTrue($s3Bridge->put('backup.zip', 'bridge-s3-data'));
        $this->assertTrue($s3Bridge->exists('backup.zip'));
        $this->assertSame('bridge-s3-data', $s3Bridge->get('backup.zip'));
        $this->assertTrue($s3Bridge->delete('backup.zip'));

        $gdriveBridge = Storage::build(['driver' => 'platform-gdrive', 'connection' => $gdriveConn]);
        $this->assertInstanceOf(FilesystemAdapter::class, $gdriveBridge);
        $this->assertInstanceOf(StorageFilesystemBridge::class, $gdriveBridge->getAdapter());
    }

    public function test_provider_form_and_settings_enforce_sudo_mode_and_confirm_password(): void
    {
        Storage::fake('private');

        $this->actingAs($this->superAdmin);
        $this->assertFalse(session()->has('auth.password_confirmed_at'));

        // ProviderForm requestSaveAndConnect prompts Sudo Modal when inactive
        Livewire::test(ProviderForm::class)
            ->set('driver', 'local')
            ->set('name', 'Sudo Confirmed Local')
            ->set('localDisk', 'private')
            ->set('rootFolder', 'backups')
            ->call('requestSaveAndConnect')
            ->assertSet('showSudoModal', true)
            ->set('sudoPassword', 'wrong-pass')
            ->call('confirmSudoAndSave')
            ->assertHasErrors(['sudoPassword'])
            ->set('sudoPassword', 'password')
            ->call('confirmSudoAndSave')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.system.storage.providers.index'));

        $created = CloudStorageConnection::where('name', 'Sudo Confirmed Local')->first();
        $this->assertNotNull($created);

        // Clear sudo session to test ProviderSettings enforcement
        session()->forget('auth.password_confirmed_at');

        Livewire::test(ProviderSettings::class, ['id' => (string) $created->id])
            ->set('connectionName', 'Bypass Attempt')
            ->call('saveSettings')
            ->assertForbidden();

        $this->assertSame('Sudo Confirmed Local', $created->fresh()?->name);

        // Interactive Sudo confirmation in ProviderSettings unlocks 10-min sudo and saves
        Livewire::test(ProviderSettings::class, ['id' => (string) $created->id])
            ->set('connectionName', 'Sudo Updated Local')
            ->call('requestSaveSettings')
            ->assertSet('showSudoModal', true)
            ->set('sudoPassword', 'password')
            ->call('confirmSudoAndSave')
            ->assertHasNoErrors()
            ->assertSet('showSudoModal', false);

        $this->assertSame('Sudo Updated Local', $created->fresh()?->name);
    }

    public function test_core_file_manifests_include_web_settings_and_backups(): void
    {
        $backup = Backup::create([
            'backup_type' => 'database',
            'strategy' => 'manual',
            'filename' => 'manifest_backup.zip',
            'path' => 'projectstarter/manifest_backup.zip',
            'disk' => 'local',
            'status' => 'completed',
            'size_bytes' => 100,
            'sha256_checksum' => str_repeat('a', 64),
            'created_by' => $this->superAdmin->id,
        ]);

        $registry = app(RegisteredFileManifestRegistry::class);
        $this->assertTrue($registry->has('core.user_profile_photos'));
        $this->assertTrue($registry->has('core.web_settings_assets'));
        $this->assertTrue($registry->has('core.backups'));

        $paths = $registry->collectReferencedPaths();
        $this->assertContains($backup->path, $paths);
    }

    public function test_tracked_upload_backup_to_cloud_job_streams_to_s3_via_platform_manager(): void
    {
        Storage::fake('local');
        Storage::fake('s3');

        $payload = 's3-backup-archive-bytes';
        $localPath = 'projectstarter/s3_upload_test.zip';
        Storage::disk('local')->put($localPath, $payload);

        $connection = CloudStorageConnection::create([
            'name' => 'S3 Cloud Backup Vault',
            'driver' => 's3',
            'is_default' => false,
            'is_active' => true,
            'root_folder' => 's3-vault',
            'credentials_encrypted' => ['disk' => 's3'],
        ]);

        $backup = Backup::create([
            'backup_type' => 'database',
            'strategy' => 'manual',
            'filename' => 's3_upload_test.zip',
            'path' => $localPath,
            'disk' => 'local',
            'status' => 'completed',
            'size_bytes' => strlen($payload),
            'sha256_checksum' => hash('sha256', $payload),
            'created_by' => $this->superAdmin->id,
        ]);

        $uploadId = DB::table('cloud_storage_uploads')->insertGetId([
            'connection_id' => $connection->id,
            'subject_type' => Backup::class,
            'subject_id' => (string) $backup->id,
            'local_path' => $localPath,
            'remote_path' => $backup->filename,
            'size_bytes' => strlen($payload),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $job = new UploadBackupToCloudJob($uploadId, $backup->id, $connection->id);
        $job->handle(app(CloudStorageManager::class), app(BackupService::class));

        Storage::disk('s3')->assertExists('s3-vault/s3_upload_test.zip');
        $this->assertDatabaseHas('cloud_storage_uploads', [
            'id' => $uploadId,
            'status' => 'completed',
            'remote_path' => 's3-vault/s3_upload_test.zip',
        ]);
    }

    public function test_storage_center_manage_actions_dispatch_jobs_without_recursion_and_enforce_authorization(): void
    {
        Queue::fake();

        StorageScanHistory::create([
            'scan_type' => 'deep',
            'total_files_scanned' => 1,
            'total_bytes_scanned' => 1024,
            'orphaned_files_count' => 1,
            'orphaned_bytes_count' => 1024,
            'broken_links_count' => 0,
            'duplicates_count' => 0,
            'duplicates_bytes_count' => 0,
            'duration_seconds' => 0.1,
            'initiated_by' => $this->superAdmin->id,
            'status' => 'completed',
            'scan_summary' => [
                'orphaned_files' => [
                    [
                        'id' => 'orphan-test-1',
                        'disk' => 'public',
                        'file_path' => 'orphans/test-ghost.txt',
                        'file_name' => 'test-ghost.txt',
                        'file_extension' => 'txt',
                        'file_size' => 1024,
                        'status' => 'detected',
                    ],
                ],
            ],
        ]);

        Livewire::actingAs($this->superAdmin)
            ->test(StorageCenter::class)
            ->call('runScan')
            ->assertOk()
            ->call('executeQuarantineBulk', 'ALL_MATCHING')
            ->assertOk();

        Queue::assertPushed(ScanStorageOrphansJob::class, 1);
        Queue::assertPushed(BulkStorageActionJob::class, function (BulkStorageActionJob $job): bool {
            return $job->action === 'quarantine' && $job->isAllMatching === true;
        });

        // User with explicit storage.center.manage permission is also authorized
        $permManage = Permission::firstOrCreate(['name' => 'storage.center.manage', 'guard_name' => 'web']);
        $managerUser = User::factory()->create(['status_account' => 1]);
        $managerUser->syncRoles(['USER']);
        IamUserOverride::create([
            'user_id' => $managerUser->id,
            'permission_id' => $permManage->id,
            'effect' => 'allow',
            'reason' => 'Test storage center manage grant',
            'granted_by' => $this->superAdmin->id,
        ]);

        Livewire::actingAs($managerUser)
            ->test(StorageCenter::class)
            ->call('runScan')
            ->assertOk();

        Queue::assertPushed(ScanStorageOrphansJob::class, 2);

        // Unauthorized USER receives 403
        Livewire::actingAs($this->regularUser)
            ->test(StorageCenter::class)
            ->assertForbidden();

        // User with view-only permission can mount, but manage actions return 403
        $permView = Permission::firstOrCreate(['name' => 'storage.center.view', 'guard_name' => 'web']);
        $viewOnlyUser = User::factory()->create(['status_account' => 1]);
        $viewOnlyUser->syncRoles(['USER']);
        IamUserOverride::create([
            'user_id' => $viewOnlyUser->id,
            'permission_id' => $permView->id,
            'effect' => 'allow',
            'reason' => 'Test storage center view-only grant',
            'granted_by' => $this->superAdmin->id,
        ]);

        Livewire::actingAs($viewOnlyUser)
            ->test(StorageCenter::class)
            ->call('runScan')
            ->assertForbidden();

        Livewire::actingAs($viewOnlyUser)
            ->test(StorageCenter::class)
            ->call('executeQuarantineBulk', 'ALL_MATCHING')
            ->assertForbidden();
    }
}
