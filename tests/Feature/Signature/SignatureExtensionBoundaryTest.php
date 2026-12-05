<?php

declare(strict_types=1);

namespace Tests\Feature\Signature;

use App\Livewire\System\Signature\SignatureSetting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SignatureExtensionBoundaryTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('private');
        Storage::fake('public');
    }

    public function test_livewire_signature_upload_rejects_svg_disguised_as_png_and_php_polyglot(): void
    {
        $admin = User::factory()->create(['status_account' => true]);
        $admin->syncRoles(['ADMIN']);

        $disguisedSvg = UploadedFile::fake()->createWithContent(
            'disguised.png',
            '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><path d="M0 0"/></svg>'
        );

        Livewire::actingAs($admin)
            ->test(SignatureSetting::class)
            ->set('signatureFile', $disguisedSvg)
            ->call('uploadSignature')
            ->assertHasErrors(['signatureFile']);

        $pngHeader = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $polyglotPng = UploadedFile::fake()->createWithContent(
            'polyglot.png',
            $pngHeader.'<?php system($_GET["cmd"]); ?>'
        );

        Livewire::actingAs($admin)
            ->test(SignatureSetting::class)
            ->set('signatureFile', $polyglotPng)
            ->call('uploadSignature')
            ->assertHasErrors(['signatureFile']);

        $admin->refresh();
        $this->assertNull($admin->signature_path);
    }
}
