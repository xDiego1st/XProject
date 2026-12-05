<?php

declare(strict_types=1);

namespace App\Livewire\Extensions\SsoOidc;

use App\Extensions\SsoOidc\Models\SsoOidcProvider;
use App\Extensions\SsoOidc\Services\OidcClientService;
use App\Platform\Security\UrlSafetyValidator;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Component;

class SsoProviderManager extends Component
{
    use WithProgressiveDeferredLoad;

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $issuerUrl = '';

    public string $clientId = '';

    public string $clientSecret = '';

    public string $scopes = 'openid profile email';

    public bool $autoProvisionUsers = false;

    public bool $isActive = true;

    public function mount(): void
    {
        if (! app(OidcClientService::class)->isEnabled(Auth::user())) {
            abort(404);
        }

        if (Gate::denies('viewAny', SsoOidcProvider::class)) {
            abort(403, 'Anda tidak berwenang mengelola Enterprise SSO / OIDC.');
        }

        $this->mountWithProgressiveDeferredLoad();
    }

    public function openCreateModal(): void
    {
        if (Gate::denies('manage', SsoOidcProvider::class)) {
            abort(403);
        }

        $this->reset(['editingId', 'name', 'slug', 'issuerUrl', 'clientId', 'clientSecret']);
        $this->scopes = 'openid profile email';
        $this->autoProvisionUsers = false;
        $this->isActive = true;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
    }

    public function save(): void
    {
        if (Gate::denies('manage', SsoOidcProvider::class)) {
            abort(403);
        }

        if (trim($this->slug) === '' && trim($this->name) !== '') {
            $this->slug = Str::slug($this->name);
        }

        $uniqueRule = $this->editingId
            ? 'unique:sso_oidc_providers,slug,'.$this->editingId
            : 'unique:sso_oidc_providers,slug';

        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'slug' => ['required', 'string', 'min:2', 'max:60', 'regex:/^[a-z0-9\-]+$/', $uniqueRule],
            'issuerUrl' => ['required', 'url', 'max:500'],
            'clientId' => ['required', 'string', 'max:255'],
            'clientSecret' => [$this->editingId ? 'nullable' : 'required', 'string', 'max:500'],
        ]);

        if (! UrlSafetyValidator::isSafeExternalUrl(trim($this->issuerUrl))) {
            $this->addError('issuerUrl', 'Issuer URL ditolak oleh proteksi SSRF (wajib HTTPS publik).');

            return;
        }

        SsoOidcProvider::query()->create([
            'name' => trim($this->name),
            'slug' => strtolower(trim($this->slug)),
            'issuer_url' => rtrim(trim($this->issuerUrl), '/'),
            'client_id' => trim($this->clientId),
            'client_secret' => $this->clientSecret,
            'scopes' => trim($this->scopes) ?: 'openid profile email',
            'auto_provision_users' => $this->autoProvisionUsers,
            'is_active' => $this->isActive,
            'created_by' => Auth::id(),
        ]);

        $this->showModal = false;
        $this->dispatch('sweet-alert', icon: 'success', title: 'Provider Tersimpan', text: 'Konfigurasi Identity Provider OIDC berhasil disimpan terenkripsi.');
    }

    public function deleteProvider(int $id): void
    {
        if (Gate::denies('manage', SsoOidcProvider::class)) {
            abort(403);
        }

        SsoOidcProvider::query()->findOrFail($id)->delete();
        $this->dispatch('sweet-alert', icon: 'success', title: 'Dihapus', text: 'Provider OIDC telah dihapus.');
    }

    public function render()
    {
        $providers = ($this->readyToLoad && Schema::hasTable('sso_oidc_providers'))
            ? SsoOidcProvider::query()->withCount('identities')->orderBy('name')->get()
            : collect();

        return view('livewire.extensions.sso-oidc.sso-provider-manager', [
            'providers' => $providers,
        ])->layout('layouts.base')->layoutData(['title' => 'Enterprise SSO (OIDC)']);
    }
}
