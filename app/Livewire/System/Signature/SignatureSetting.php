<?php

declare(strict_types=1);

namespace App\Livewire\System\Signature;

use App\Models\User;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Services\Signature\SignatureService;
use App\Traits\WithCustomTraits;
use Carbon\Carbon;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Spatie\Permission\Models\Role;

class SignatureSetting extends Component
{
    use WithCustomTraits;
    use WithFileUploads;
    use WithProgressiveDeferredLoad;

    public $signatureFile;

    public string $activeTab = 'canvas';

    public string $canvasData = '';

    public bool $hasSignature = false;

    public ?string $signatureUpdatedAt = null;

    #[Locked]
    public bool $isSuperAdmin = false;

    public array $allowedRoles = [];

    public array $availableRoles = [];

    public function mount(SignatureService $service): void
    {
        $user = $this->authorizeSignatureAccess($service);

        $this->refreshSignatureState($user);

        $this->isSuperAdmin = $this->isCurrentUserSuperAdmin($user);
        $this->mountWithProgressiveDeferredLoad();

        if ($this->readyToLoad) {
            $this->hydrateSignatureRoles($service);
        }
    }

    public function loadDataInit(SignatureService $service): void
    {
        $this->readyToLoad = true;
        $this->hydrateSignatureRoles($service);
    }

    private function hydrateSignatureRoles(SignatureService $service): void
    {
        if ($this->isSuperAdmin && $this->availableRoles === []) {
            $this->allowedRoles = $service->getAllowedRoles();
            $this->availableRoles = Role::where('name', '!=', 'USER')
                ->orderBy('name')
                ->pluck('name')
                ->toArray();
        }
    }

    public function setTab(SignatureService $service, string $tab): void
    {
        $this->authorizeSignatureAccess($service);

        if (in_array($tab, ['canvas', 'upload'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function saveCanvasSignature(SignatureService $service, ?string $canvasData = null): void
    {
        $user = $this->authorizeSignatureAccess($service);
        $dataToSave = $canvasData ?: $this->canvasData;

        if (empty($dataToSave) || ! str_contains($dataToSave, 'data:image')) {
            $this->addError('canvasData', 'Silakan goreskan tanda tangan pada canvas terlebih dahulu.');

            return;
        }

        $service->storeSignatureFromBase64($user, $dataToSave);

        $this->canvasData = '';
        $this->refreshSignatureState($user);
        $this->alertMessageSuccess('Tanda tangan elektronik dari canvas berhasil disimpan secara aman.');
    }

    public function uploadSignature(SignatureService $service): void
    {
        $user = $this->authorizeSignatureAccess($service);

        $this->validate([
            'signatureFile' => 'required|file|mimes:png,webp|max:1024',
        ], [
            'signatureFile.required' => 'Pilih berkas tanda tangan terlebih dahulu.',
            'signatureFile.mimes' => 'Format berkas harus berupa gambar raster PNG atau WEBP (SVG tidak diizinkan).',
            'signatureFile.max' => 'Ukuran berkas tanda tangan maksimal 1 MB.',
        ]);

        $service->storeSignature($user, $this->signatureFile);

        $this->signatureFile = null;
        $this->refreshSignatureState($user);
        $this->alertMessageSuccess('Tanda tangan elektronik berhasil disimpan secara aman.');
    }

    public function deleteSignature(SignatureService $service): void
    {
        $user = $this->authorizeSignatureAccess($service);
        $service->deleteSignature($user);

        $this->signatureFile = null;
        $this->refreshSignatureState($user);
        $this->alertMessageSuccess('Tanda tangan elektronik berhasil dihapus.');
    }

    public function saveAllowedRoles(SignatureService $service): void
    {
        $user = $this->authorizeSignatureAccess($service);

        // Re-verify SUPER-ADMIN directly from server auth user — never trust client state
        if (! $this->isCurrentUserSuperAdmin($user)) {
            abort(403, 'Hanya SUPER-ADMIN yang dapat mengubah konfigurasi role TTD.');
        }

        $service->setAllowedRoles($this->allowedRoles);
        $this->allowedRoles = $service->getAllowedRoles();

        $this->alertMessageSuccess('Konfigurasi role yang diizinkan menggunakan TTD berhasil diperbarui.');
    }

    protected function authorizeSignatureAccess(SignatureService $service): User
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $service->isUserAllowed($user)) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk mengakses Pengaturan Tanda Tangan.');
        }

        return $user;
    }

    protected function isCurrentUserSuperAdmin(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100);
    }

    protected function refreshSignatureState(?User $user = null): void
    {
        $freshUser = ($user ?? auth()->user())?->fresh();
        $this->hasSignature = ! empty($freshUser?->signature_path);
        $this->signatureUpdatedAt = $freshUser?->signature_updated_at
            ? Carbon::parse($freshUser->signature_updated_at)->format('d M Y H:i')
            : null;
    }

    public function render()
    {
        return view('livewire.system.signature.signature-setting', [
            'user' => auth()->user(),
        ])->layout('layouts.base')->layoutData(['title' => 'Pengaturan Tanda Tangan (TTD)']);
    }
}
