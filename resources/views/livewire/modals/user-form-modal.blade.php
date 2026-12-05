<div class="modal fade show d-block" style="background: rgba(0, 0, 0, 0.5); overflow: hidden; z-index: 1055;">
    {{-- Ubah "modal-xl" ini sesuai kebutuhan (bisa modal-lg, modal-fullscreen, dll) --}}
    <div class="modal-dialog modal-xl" style="height: 100vh; margin-top: 1.75rem; margin-bottom: 1.75rem;">
        <div class="modal-content" style="max-height: calc(100vh - 3.5rem); display: flex; flex-direction: column;">

            <div class="modal-header">
                <h5>{{ $ids ? 'Edit Data Pengguna' : 'Tambah Data Pengguna Baru' }}</h5>
                <button type="button" class="btn-close" wire:click="$dispatch('TriggerWhenClosedModals')"></button>
            </div>

            <div class="modal-body" style="overflow-y: auto; flex: 1 1 auto; padding: 20px;">
                @if (strtoupper((string) data_get($formdata, 'akun.role_name', '')) === 'SUPER-ADMIN' && ! app(\App\Platform\Iam\SudoModeService::class)->isActive())
                    <div class="alert alert-warning mb-3">
                        <div class="fw-bold mb-1">
                            <em class="icon ni ni-shield-alert me-1"></em>Verifikasi Sudo Mode Diperlukan
                        </div>
                        <p class="small mb-2">Menetapkan peran SUPER-ADMIN memerlukan konfirmasi kata sandi aktif Anda (berlaku 10 menit).</p>
                        <input type="password" wire:model="sudoPassword" class="form-control form-control-sm" placeholder="Masukkan kata sandi Anda..." autocomplete="current-password">
                        @error('sudoPassword')
                            <span class="text-danger small d-block mt-1">{{ $message }}</span>
                        @enderror
                    </div>
                @endif

                <x-custom.forms.dinamis-form :fields="$fields" :field-details="$field_details" :formdata="$formdata" :ids="$ids"
                    :lockedHide="$this->lockedFields('hide')" :lockedDisable="$this->lockedFields('disable')" />
            </div>

        </div>
    </div>
</div>

@assets
    <script @nonce src="{{ asset('assets/js/dinamis-form-alpine-v2.js') . '?v=' . filemtime(public_path('assets/js/dinamis-form-alpine-v2.js')) }}" data-navigate-once></script>
@endassets
