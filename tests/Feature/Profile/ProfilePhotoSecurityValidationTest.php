<?php

namespace Tests\Feature\Profile;

use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Jetstream\Http\Livewire\UpdateProfileInformationForm;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProfilePhotoSecurityValidationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web']);

        $this->user = User::factory()->create([
            'name' => 'Pengguna Keamanan Profil',
            'email' => 'keamanan.profil@example.com',
            'phone_e164' => '+6281234567890',
            'status_account' => true,
        ]);
        $this->user->assignRole('USER');
    }

    public function test_uploading_pdf_file_is_strictly_rejected_with_indonesian_message(): void
    {
        $this->actingAs($this->user);

        $tmpPdf = tempnam(sys_get_temp_dir(), 'test_sec_').'.pdf';
        file_put_contents($tmpPdf, "%PDF-1.4\n1 0 obj\n<< /Title (Dokumen Ijazah) >>\nendobj\nxref\ntrailer\n<< /Size 1 >>\nstartxref\n%%EOF");
        $pdfFile = new UploadedFile($tmpPdf, 'dokumen.pdf', 'application/pdf', null, true);

        Livewire::actingAs($this->user)
            ->test(UpdateProfileInformationForm::class)
            ->set('photo', $pdfFile)
            ->call('updateProfileInformation', app(UpdateUserProfileInformation::class))
            ->assertHasErrors(['photo'])
            ->assertSeeHtml('dokumen PDF');

        $this->assertNull($this->user->fresh()->profile_photo_path);
        @unlink($tmpPdf);
    }

    public function test_uploading_disguised_pdf_with_jpg_extension_is_rejected(): void
    {
        $this->actingAs($this->user);

        $tmpFakeJpg = tempnam(sys_get_temp_dir(), 'test_fake_').'.jpg';
        // PDF masquerading as JPG
        file_put_contents($tmpFakeJpg, str_pad("%PDF-1.4\nMalicious PDF pretending to be JPEG image", 600, ' '));
        $fakeJpg = new UploadedFile($tmpFakeJpg, 'avatar.jpg', 'image/jpeg', null, true);

        Livewire::actingAs($this->user)
            ->test(UpdateProfileInformationForm::class)
            ->set('photo', $fakeJpg)
            ->call('updateProfileInformation', app(UpdateUserProfileInformation::class))
            ->assertHasErrors(['photo']);

        $this->assertNull($this->user->fresh()->profile_photo_path);
        @unlink($tmpFakeJpg);
    }

    public function test_uploading_image_with_embedded_php_script_is_rejected(): void
    {
        $this->actingAs($this->user);

        $tmpScript = tempnam(sys_get_temp_dir(), 'test_script_').'.png';
        $im = imagecreatetruecolor(80, 80);
        imagepng($im, $tmpScript);

        // Sisipkan payload backdoor PHP ke dalam berkas citra
        file_put_contents($tmpScript, file_get_contents($tmpScript)."\n<?php system(\$_GET['cmd']); ?>");
        $maliciousFile = new UploadedFile($tmpScript, 'avatar.png', 'image/png', null, true);

        Livewire::actingAs($this->user)
            ->test(UpdateProfileInformationForm::class)
            ->set('photo', $maliciousFile)
            ->call('updateProfileInformation', app(UpdateUserProfileInformation::class))
            ->assertHasErrors(['photo'])
            ->assertSeeHtml('berbahaya');

        $this->assertNull($this->user->fresh()->profile_photo_path);
        @unlink($tmpScript);
    }

    public function test_uploading_image_with_double_extension_is_rejected(): void
    {
        $this->actingAs($this->user);

        $tmpDouble = tempnam(sys_get_temp_dir(), 'test_dbl_').'.jpg';
        $im = imagecreatetruecolor(80, 80);
        imagejpeg($im, $tmpDouble);

        $doubleExtFile = new UploadedFile($tmpDouble, 'backdoor.php.jpg', 'image/jpeg', null, true);

        Livewire::actingAs($this->user)
            ->test(UpdateProfileInformationForm::class)
            ->set('photo', $doubleExtFile)
            ->call('updateProfileInformation', app(UpdateUserProfileInformation::class))
            ->assertHasErrors(['photo'])
            ->assertSeeHtml('ekstensi ganda');

        $this->assertNull($this->user->fresh()->profile_photo_path);
        @unlink($tmpDouble);
    }

    public function test_uploading_image_larger_than_2mb_is_rejected(): void
    {
        $this->actingAs($this->user);

        // UploadedFile fake berukuran 3MB (3072 KB)
        $largeFile = UploadedFile::fake()->create('large_photo.jpg', 3072, 'image/jpeg');

        Livewire::actingAs($this->user)
            ->test(UpdateProfileInformationForm::class)
            ->set('photo', $largeFile)
            ->call('updateProfileInformation', app(UpdateUserProfileInformation::class))
            ->assertHasErrors(['photo']);

        $this->assertNull($this->user->fresh()->profile_photo_path);
    }

    public function test_valid_image_is_accepted_and_saved_properly(): void
    {
        $this->actingAs($this->user);

        $tmpValid = tempnam(sys_get_temp_dir(), 'test_ok_').'.png';
        $im = imagecreatetruecolor(120, 120);
        $blue = imagecolorallocate($im, 0, 102, 204);
        imagefill($im, 0, 0, $blue);
        imagepng($im, $tmpValid);

        $validFile = new UploadedFile($tmpValid, 'profil_resmi.png', 'image/png', null, true);

        Livewire::actingAs($this->user)
            ->test(UpdateProfileInformationForm::class)
            ->set('photo', $validFile)
            ->call('updateProfileInformation', app(UpdateUserProfileInformation::class))
            ->assertHasNoErrors();

        $freshUser = $this->user->fresh();
        $this->assertNotNull($freshUser->profile_photo_path);
        Storage::disk('public')->assertExists($freshUser->profile_photo_path);
        @unlink($tmpValid);
    }
}
