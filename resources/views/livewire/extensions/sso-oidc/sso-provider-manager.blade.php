<div wire:init="loadDataInit">
    <div class="nk-content">
        <div class="container-fluid">
            <div class="nk-content-inner">
                <div class="nk-content-body">
                    <x-custom.table.executive-header
                        theme="indigo"
                        title="Enterprise SSO (OIDC)"
                        badge="OPT-IN OPENID CONNECT"
                        icon="ni-shield-star"
                        tooltip="Hubungkan Identity Provider perusahaan (Keycloak, Entra ID, Google Workspace, Okta) dengan PKCE S256, validasi state/nonce, dan anti-eskalasi SUPER-ADMIN."
                        description="Kelola konfigurasi provider OpenID Connect secara terenkripsi sambil mempertahankan login lokal break-glass untuk administrator.">
                        <x-slot:actions>
                            <x-custom.table.header-action-button
                                wire-click="openCreateModal"
                                wire-target="openCreateModal"
                                variant="primary"
                                icon="ni-plus"
                                label="Tambah Provider OIDC"
                                tooltip="Tambahkan Identity Provider OpenID Connect baru" />
                        </x-slot:actions>
                    </x-custom.table.executive-header>

                    @if (! $readyToLoad)
                        <x-custom.shimmer.table :rows="4" :cols="5" />
                    @else
                        <x-custom.table.card>
                            <div class="p-0 card-inner table-responsive">
                                <table class="table table-hover align-middle mb-0" style="min-width: 760px;">
                                    <thead class="user-table-head table-light text-muted small text-uppercase">
                                        <tr>
                                            <th class="ps-4">Provider &amp; Slug</th>
                                            <th>Issuer URL</th>
                                            <th class="text-center">Auto-Provision</th>
                                            <th class="text-center">Pengguna Tertaut</th>
                                            <th class="text-end pe-4">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($providers as $prov)
                                            <tr wire:key="oidc-prov-{{ $prov->id }}">
                                                <td class="ps-4">
                                                    <div class="fw-bold text-dark">{{ $prov->name }}</div>
                                                    <code class="small text-muted">/auth/oidc/{{ $prov->slug }}/redirect</code>
                                                </td>
                                                <td class="small font-monospace text-muted">{{ $prov->issuer_url }}</td>
                                                <td class="text-center">
                                                    <x-custom.badge.live-status :status="$prov->auto_provision_users ? 'amber' : 'slate'" :pulse="false" size="xs" :label="$prov->auto_provision_users ? 'Aktif' : 'Manual'" />
                                                </td>
                                                <td class="text-center fw-semibold">{{ number_format((int) $prov->identities_count) }}</td>
                                                <td class="text-end pe-4">
                                                    <button type="button" class="btn btn-xs btn-icon btn-outline-danger rounded-circle"
                                                        @click.prevent="$confirmAction($wire, 'deleteProvider', {{ $prov->id }}, 'Hapus provider OIDC &quot;{{ addslashes($prov->name) }}&quot;?', true)"
                                                        wire:loading.attr="disabled" wire:target="deleteProvider({{ $prov->id }})">
                                                        <span wire:loading.remove wire:target="deleteProvider({{ $prov->id }})"><em class="icon ni ni-trash"></em></span>
                                                        <span wire:loading wire:target="deleteProvider({{ $prov->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                    </button>
                                                </td>
                                            </tr>
                                        @empty
                                            <x-custom.table.empty-state colspan="5" icon="ni-shield-star" title="Belum ada Provider OIDC" description="Tambahkan Keycloak, Entra ID, Google Workspace, atau Okta untuk mengaktifkan tombol login SSO." />
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </x-custom.table.card>
                    @endif

                    @if ($showModal)
                        <div class="modal fade show d-block" tabindex="-1" role="dialog" style="background: rgba(15, 23, 42, 0.65); z-index: 1055;">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content border-0 shadow-lg rounded-4">
                                    <div class="modal-header border-bottom">
                                        <h5 class="modal-title fw-bold">Tambah Identity Provider (OIDC)</h5>
                                        <button type="button" class="btn-close" wire:click="closeModal"></button>
                                    </div>
                                    <form wire:submit.prevent="save">
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label fw-semibold">Nama Provider <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control @error('name') is-invalid @enderror" wire:model.defer="name" placeholder="Contoh: Corporate Keycloak" required>
                                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-semibold">Slug Unik</label>
                                                    <input type="text" class="form-control @error('slug') is-invalid @enderror" wire:model.defer="slug" placeholder="keycloak">
                                                    @error('slug') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label fw-semibold">Issuer URL (HTTPS Publik) <span class="text-danger">*</span></label>
                                                    <input type="url" class="form-control @error('issuerUrl') is-invalid @enderror" wire:model.defer="issuerUrl" placeholder="https://sso.company.com/realms/main" required>
                                                    @error('issuerUrl') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-semibold">Client ID <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control @error('clientId') is-invalid @enderror" wire:model.defer="clientId" required>
                                                    @error('clientId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-semibold">Client Secret <span class="text-danger">*</span></label>
                                                    <input type="password" class="form-control @error('clientSecret') is-invalid @enderror" wire:model.defer="clientSecret" required>
                                                    @error('clientSecret') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-12">
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" id="oidcAutoProv" wire:model="autoProvisionUsers">
                                                        <label class="form-check-label" for="oidcAutoProv">Auto-provision pengguna baru (tidak pernah otomatis menjadi SUPER-ADMIN)</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-light" wire:click="closeModal">Batal</button>
                                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                                                <span wire:loading.remove wire:target="save">Simpan Provider</span>
                                                <span wire:loading wire:target="save" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
