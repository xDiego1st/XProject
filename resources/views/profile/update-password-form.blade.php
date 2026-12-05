<x-form-section submit="updatePassword">
    <x-slot name="title">
        <span class="text-slate-800 fw-bold fs-5 d-flex align-items-center gap-2">
            <span class="d-inline-flex align-items-center justify-content-center bg-indigo-600 text-white rounded-3 p-2" style="width: 36px; height: 36px; background: #4f46e5;">
                <em class="icon ni ni-shield-star"></em>
            </span>
            Perbarui Kata Sandi
        </span>
    </x-slot>

    <x-slot name="description">
        <span class="text-slate-500 text-sm">
            Pastikan akun administratif Anda menggunakan kata sandi yang kuat, unik, dan diperbarui secara berkala demi keamanan sistem.
        </span>
    </x-slot>

    <x-slot name="form">
        <div x-data="{ showCurrent: false, showNew: false, showConfirm: false }" class="row g-4">
            {{-- Password Guidelines Box --}}
            <div class="col-12">
                <div class="p-3 rounded-3 profile-pwd-guidelines d-flex align-items-start gap-3 text-sm">
                    <em class="icon ni ni-info-fill fs-4 mt-1 profile-pwd-guidelines-icon"></em>
                    <div>
                        <div class="fw-bold mb-1 profile-pwd-guidelines-title">Pedoman Keamanan Kata Sandi Admin:</div>
                        <ul class="mb-0 ps-3 text-xs profile-pwd-guidelines-list" style="list-style-type: disc;">
                            <li>Minimal 8 karakter (disarankan 12+ karakter).</li>
                            <li>Gunakan perpaduan huruf besar, huruf kecil, angka, dan karakter khusus (!@#$%^&*).</li>
                            <li>Jangan gunakan kata sandi yang sama dengan akun pribadi lain.</li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Current Password --}}
            <div class="col-md-12">
                <div class="form-group">
                    <label class="form-label fw-semibold text-slate-700" for="current_password">
                        Kata Sandi Saat Ini <span class="text-danger">*</span>
                    </label>
                    <div class="form-control-wrap">
                        <div class="form-icon form-icon-left text-slate-400">
                            <em class="icon ni ni-lock"></em>
                        </div>
                        <input :type="showCurrent ? 'text' : 'password'" class="form-control form-control-lg rounded-3 ps-5 pe-5"
                            id="current_password" wire:model="state.current_password" autocomplete="current-password"
                            placeholder="Masukkan kata sandi saat ini" required>
                        <a href="#" class="form-icon form-icon-right text-slate-400"
                            x-on:click.prevent="showCurrent = !showCurrent">
                            <em class="icon ni" :class="showCurrent ? 'ni-eye-off' : 'ni-eye'"></em>
                        </a>
                    </div>
                    <x-input-error for="current_password" class="mt-1 text-danger text-xs" />
                </div>
            </div>

            {{-- New Password --}}
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label fw-semibold text-slate-700" for="password">
                        Kata Sandi Baru <span class="text-danger">*</span>
                    </label>
                    <div class="form-control-wrap">
                        <div class="form-icon form-icon-left text-slate-400">
                            <em class="icon ni ni-lock-alt"></em>
                        </div>
                        <input :type="showNew ? 'text' : 'password'" class="form-control form-control-lg rounded-3 ps-5 pe-5"
                            id="password" wire:model="state.password" autocomplete="new-password"
                            placeholder="Masukkan kata sandi baru" required>
                        <a href="#" class="form-icon form-icon-right text-slate-400"
                            x-on:click.prevent="showNew = !showNew">
                            <em class="icon ni" :class="showNew ? 'ni-eye-off' : 'ni-eye'"></em>
                        </a>
                    </div>
                    <x-input-error for="password" class="mt-1 text-danger text-xs" />
                </div>
            </div>

            {{-- Confirm Password --}}
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label fw-semibold text-slate-700" for="password_confirmation">
                        Konfirmasi Kata Sandi Baru <span class="text-danger">*</span>
                    </label>
                    <div class="form-control-wrap">
                        <div class="form-icon form-icon-left text-slate-400">
                            <em class="icon ni ni-shield-check"></em>
                        </div>
                        <input :type="showConfirm ? 'text' : 'password'" class="form-control form-control-lg rounded-3 ps-5 pe-5"
                            id="password_confirmation" wire:model="state.password_confirmation" autocomplete="new-password"
                            placeholder="Ulangi kata sandi baru" required>
                        <a href="#" class="form-icon form-icon-right text-slate-400"
                            x-on:click.prevent="showConfirm = !showConfirm">
                            <em class="icon ni" :class="showConfirm ? 'ni-eye-off' : 'ni-eye'"></em>
                        </a>
                    </div>
                    <x-input-error for="password_confirmation" class="mt-1 text-danger text-xs" />
                </div>
            </div>
        </div>
    </x-slot>

    <x-slot name="actions">
        <x-action-message class="me-3 text-success fw-semibold" on="saved">
            <em class="icon ni ni-check-circle me-1"></em> Kata sandi berhasil diperbarui.
        </x-action-message>

        <button type="submit" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold shadow"
            style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); border: none;"
            wire:loading.attr="disabled" wire:target="updatePassword">
            <span wire:loading wire:target="updatePassword" class="spinner-border spinner-border-sm me-2" role="status"></span>
            <em wire:loading.remove wire:target="updatePassword" class="icon ni ni-save me-1"></em>
            Simpan Kata Sandi
        </button>
    </x-slot>
</x-form-section>
