<?php

declare(strict_types=1);

namespace Tests\Feature\Signature;

use App\Extensions\DigitalSignature\DigitalSignatureExtension;
use App\Jobs\Storage\ScanStorageOrphansJob;
use App\Livewire\System\Signature\SignatureSetting;
use App\Models\StorageScanHistory;
use App\Models\User;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Services\Signature\SignatureService;
use App\Services\System\StorageService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Concerns\UsesIsolatedStoragePath;
use Tests\TestCase;

class SignatureManagementTest extends TestCase
{
    use DatabaseTransactions;
    use UsesIsolatedStoragePath;

    protected User $superAdmin;

    protected User $administrator;

    protected User $regularUser;

    protected SignatureService $signatureService;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Storage::fake('public');

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web'])->update(['level' => 100]);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'])->update(['level' => 80]);
        Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web'])->update(['level' => 10]);

        $this->superAdmin = User::factory()->create(['status_account' => true]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->administrator = User::factory()->create(['status_account' => true]);
        $this->administrator->syncRoles(['ADMIN']);

        $this->regularUser = User::factory()->create(['status_account' => true]);
        $this->regularUser->syncRoles(['USER']);

        $this->signatureService = app(SignatureService::class);
    }

    public function test_user_role_is_strictly_forbidden_from_signature_settings(): void
    {
        $this->actingAs($this->regularUser);

        $response = $this->get(route('admin.signature.settings'));
        $this->assertTrue(in_array($response->status(), [403, 302], true));

        $this->assertFalse($this->signatureService->isUserAllowed($this->regularUser));
    }

    public function test_superadmin_and_authorized_admin_can_access_signature_settings(): void
    {
        $this->actingAs($this->superAdmin);
        $this->get(route('admin.signature.settings'))->assertOk();

        $this->actingAs($this->administrator);
        $this->get(route('admin.signature.settings'))->assertOk();
    }

    public function test_signature_upload_validation_and_private_storage(): void
    {
        $file = UploadedFile::fake()->image('signature.png', 300, 150);

        Livewire::actingAs($this->administrator)
            ->test(SignatureSetting::class)
            ->set('signatureFile', $file)
            ->call('uploadSignature')
            ->assertHasNoErrors();

        $this->administrator->refresh();
        $this->assertNotNull($this->administrator->signature_path);
        $this->assertStringStartsWith('signatures/', $this->administrator->signature_path);

        Storage::disk('private')->assertExists($this->administrator->signature_path);
        Storage::disk('public')->assertMissing($this->administrator->signature_path);
    }

    public function test_signature_private_preview_endpoint_authorization(): void
    {
        $file = UploadedFile::fake()->image('signature.png', 300, 150);
        $this->signatureService->storeSignature($this->administrator, $file);

        // 1. Owner can access with nosniff header
        $this->actingAs($this->administrator);
        $responseOwner = $this->get(route('admin.signature.preview', $this->administrator->id));
        $responseOwner->assertOk();
        $this->assertEquals('image/png', $responseOwner->headers->get('Content-Type'));
        $this->assertEquals('nosniff', $responseOwner->headers->get('X-Content-Type-Options'));

        // 2. SUPER-ADMIN can access
        $this->actingAs($this->superAdmin);
        $this->get(route('admin.signature.preview', $this->administrator->id))->assertOk();

        // 3. Regular USER denied
        $otherCitizen = User::factory()->create(['status_account' => true]);
        $otherCitizen->syncRoles(['USER']);
        $this->actingAs($otherCitizen);
        $responseOther = $this->get(route('admin.signature.preview', $this->administrator->id));
        $this->assertTrue(in_array($responseOther->status(), [403, 302], true));

        // 4. Other staff without signature.view denied (403)
        Role::firstOrCreate(['name' => 'STAFF_TEST', 'guard_name' => 'web'])->update(['level' => 20]);
        $staffUser = User::factory()->create(['status_account' => true]);
        $staffUser->syncRoles(['STAFF_TEST']);
        $this->actingAs($staffUser);
        $this->get(route('admin.signature.preview', $this->administrator->id))->assertForbidden();
    }

    public function test_signature_deletion(): void
    {
        $file = UploadedFile::fake()->image('signature.png', 300, 150);
        $path = $this->signatureService->storeSignature($this->administrator, $file);

        Livewire::actingAs($this->administrator)
            ->test(SignatureSetting::class)
            ->call('deleteSignature');

        $this->administrator->refresh();
        $this->assertNull($this->administrator->signature_path);
        Storage::disk('private')->assertMissing($path);
    }

    public function test_superadmin_can_update_allowed_roles_in_iam(): void
    {
        Livewire::actingAs($this->superAdmin)
            ->test(SignatureSetting::class)
            ->set('allowedRoles', ['SUPER-ADMIN'])
            ->call('saveAllowedRoles');

        $this->assertFalse($this->signatureService->isUserAllowed($this->administrator));

        Livewire::actingAs($this->superAdmin)
            ->test(SignatureSetting::class)
            ->set('allowedRoles', ['SUPER-ADMIN', 'ADMIN'])
            ->call('saveAllowedRoles');

        $this->assertTrue($this->signatureService->isUserAllowed($this->administrator));
    }

    public function test_signature_canvas_submission_and_storage(): void
    {
        $fakeBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        Livewire::actingAs($this->administrator)
            ->test(SignatureSetting::class)
            ->call('setTab', 'canvas')
            ->assertSet('activeTab', 'canvas')
            ->call('saveCanvasSignature', $fakeBase64)
            ->assertHasNoErrors();

        $this->administrator->refresh();
        $this->assertNotNull($this->administrator->signature_path);
        $this->assertStringStartsWith('signatures/', $this->administrator->signature_path);

        Storage::disk('private')->assertExists($this->administrator->signature_path);
        Storage::disk('public')->assertMissing($this->administrator->signature_path);
    }

    public function test_signature_canvas_requires_valid_image_data(): void
    {
        Livewire::actingAs($this->administrator)
            ->test(SignatureSetting::class)
            ->call('saveCanvasSignature', '')
            ->assertHasErrors(['canvasData']);
    }

    public function test_locked_is_super_admin_property_cannot_be_mutated_by_client(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($this->administrator)
            ->test(SignatureSetting::class)
            ->assertSet('isSuperAdmin', false)
            ->set('isSuperAdmin', true);
    }

    public function test_non_superadmin_cannot_invoke_save_allowed_roles(): void
    {
        Livewire::actingAs($this->administrator)
            ->test(SignatureSetting::class)
            ->call('saveAllowedRoles')
            ->assertForbidden();
    }

    public function test_svg_and_php_polyglot_uploads_are_rejected_with_validation_error(): void
    {
        // 1. SVG file rejected via Livewire uploadSignature
        $svgUpload = UploadedFile::fake()->createWithContent(
            'malicious.svg',
            '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><text>XSS</text></svg>'
        );

        Livewire::actingAs($this->administrator)
            ->test(SignatureSetting::class)
            ->set('signatureFile', $svgUpload)
            ->call('uploadSignature')
            ->assertHasErrors(['signatureFile']);

        $this->administrator->refresh();
        $this->assertNull($this->administrator->signature_path);

        // 2. SVG data URL rejected via canvas endpoint
        $svgBase64 = 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        try {
            $this->signatureService->storeSignatureFromBase64($this->administrator, $svgBase64);
            $this->fail('Expected ValidationException for SVG base64 payload.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('canvasData', $e->errors());
        }

        // 3. PNG + PHP polyglot rejected by SignatureService
        $pngHeader = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $polyglotBytes = $pngHeader.'<?php system($_GET["cmd"]); ?>';
        $polyglotFile = UploadedFile::fake()->createWithContent('polyglot.png', $polyglotBytes);

        try {
            $this->signatureService->storeSignature($this->administrator, $polyglotFile);
            $this->fail('Expected ValidationException for PHP polyglot PNG.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('signatureFile', $e->errors());
        }

        $this->administrator->refresh();
        $this->assertNull($this->administrator->signature_path);
    }

    public function test_digital_signature_extension_registers_manifest_and_protects_from_orphan_scan(): void
    {
        $unique = uniqid('sig_manifest_');
        $sigRel = "signatures/{$unique}_sig.png";
        $privateRoot = storage_path('app/private');
        $sigAbs = $privateRoot.'/'.$sigRel;

        File::ensureDirectoryExists(dirname($sigAbs));
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        file_put_contents($sigAbs, $pngBytes);

        try {
            $this->administrator->forceFill(['signature_path' => $sigRel])->save();

            $registry = app(RegisteredFileManifestRegistry::class);
            $extension = app(DigitalSignatureExtension::class);
            $this->assertSame('digital_signature', $extension->key());

            $extension->registerFileManifests($registry);

            $this->assertTrue($registry->has('extension.digital_signature.user_signatures'));
            $this->assertContains($sigRel, $registry->collectReferencedPaths());

            $job = new ScanStorageOrphansJob(deep: true, initiatedBy: $this->superAdmin->id);
            $job->handle(app(StorageService::class));

            $scan = StorageScanHistory::where('status', 'completed')->latest()->first();
            $this->assertNotNull($scan);

            $orphanedPaths = collect($scan->scan_summary['orphaned_files'] ?? [])
                ->pluck('file_path')
                ->all();

            $this->assertNotContains($sigRel, $orphanedPaths);
        } finally {
            File::delete($sigAbs);
        }
    }
}
