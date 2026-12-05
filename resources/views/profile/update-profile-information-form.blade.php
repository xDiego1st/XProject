<x-form-section submit="updateProfileInformation">
    <x-slot name="title">
        <span class="text-slate-800 fw-bold fs-5 d-flex align-items-center gap-2">
            <span class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-3 p-2"
                style="width: 36px; height: 36px;">
                <em class="icon ni ni-user-fill"></em>
            </span>
            Informasi Profil & Data Diri
        </span>
    </x-slot>

    <x-slot name="description">
        <span class="text-slate-500 text-sm">
            Perbarui data akun, identitas kependudukan, nomor kontak resmi, dan foto profil Anda.
        </span>
    </x-slot>

    <x-slot name="form">
        <div class="row g-4">
            {{-- Profile Photo Section --}}
            @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
                <div x-data="{ photoName: null, photoPreview: null }" class="col-12">
                    <input type="file" id="photo" class="d-none" wire:model.live="photo" x-ref="photo"
                        accept="image/jpeg,image/png,image/webp,image/jpg"
                        x-on:change="handlePhotoPreview($data, $refs.photo)" />

                    <div
                        class="p-4 rounded-4 border bg-slate-50 d-flex flex-column flex-sm-row align-items-center gap-4">
                        {{-- Photo View / Preview --}}
                        <div class="position-relative" style="width: 90px; height: 90px;">
                            <div x-show="!photoPreview">
                                <img src="{{ $this->user->profile_photo_url }}" alt="{{ $this->user->name }}"
                                    class="rounded-4 border-4 border-white shadow-sm object-fit-cover"
                                    style="width: 90px; height: 90px;">
                            </div>
                            <div x-show="photoPreview" style="display: none;">
                                <img :src="photoPreview" alt="Preview Foto"
                                    class="rounded-4 border-4 border-white shadow-sm object-fit-cover"
                                    style="width: 90px; height: 90px;">
                            </div>
                            <div wire:loading.flex wire:target="photo"
                                class="position-absolute top-0 start-0 w-100 h-100 bg-dark bg-opacity-50 rounded-4 align-items-center justify-content-center"
                                style="display: none;">
                                <div class="spinner-border spinner-border-sm text-light" role="status"></div>
                            </div>
                        </div>

                        {{-- Photo Controls --}}
                        <div class="text-center text-sm-start flex-grow-1">
                            <h6 class="fw-bold text-slate-800 mb-1">Foto Profil Resmi</h6>
                            <p class="text-muted text-xs mb-3">Format JPG, PNG, atau WEBP. Maksimal 2MB. Resolusi
                                persegi disarankan.</p>
                            <div
                                class="d-flex flex-wrap align-items-center justify-content-center justify-content-sm-start gap-2">
                                <button type="button"
                                    class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold"
                                    x-on:click.prevent="$refs.photo.click()">
                                    <em class="icon ni ni-upload me-1"></em> Pilih Foto Baru
                                </button>
                                @if ($this->user->profile_photo_path)
                                    <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3"
                                        wire:click="deleteProfilePhoto" wire:loading.attr="disabled">
                                        <em class="icon ni ni-trash me-1"></em> Hapus Foto
                                    </button>
                                @endif
                            </div>
                            <x-input-error for="photo" class="mt-2 text-danger text-xs" />
                        </div>
                    </div>
                </div>
            @endif

            {{-- Divider: Akun & Kontak --}}
            <div class="col-12 mt-4 mb-2">
                <div class="d-flex align-items-center gap-2 text-primary fw-bold text-sm">
                    <em class="icon ni ni-account-setting"></em> Data Kredensial & Kontak
                </div>
                <hr class="mt-1 mb-0 border-slate-200">
            </div>

            {{-- Nama Lengkap --}}
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label fw-semibold text-slate-700" for="state-name">
                        Nama Lengkap <span class="text-danger">*</span>
                    </label>
                    <div class="form-control-wrap">
                        <div class="form-icon form-icon-left text-slate-400">
                            <em class="icon ni ni-user"></em>
                        </div>
                        <input type="text" class="form-control form-control-lg rounded-3 ps-5" id="state-name"
                            wire:model="state.name" placeholder="Nama lengkap beserta gelar" required>
                    </div>
                    <x-input-error for="name" class="mt-1 text-danger text-xs" />
                </div>
            </div>

            {{-- Username (Read Only Info) --}}
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label fw-semibold text-slate-700" for="state-username">
                        Username Akun
                    </label>
                    <div class="form-control-wrap">
                        <div class="form-icon form-icon-left text-slate-400">
                            <em class="icon ni ni-at"></em>
                        </div>
                        <input type="text" class="form-control form-control-lg rounded-3 ps-5 bg-slate-100"
                            id="state-username" value="{{ $this->user->username }}" readonly disabled>
                    </div>
                    <span class="text-xs text-muted">Username unik dan tidak dapat diubah sembarangan.</span>
                </div>
            </div>

            {{-- Email --}}
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label fw-semibold text-slate-700" for="state-email">
                        Alamat Email <span class="text-danger">*</span>
                    </label>
                    <div class="form-control-wrap">
                        <div class="form-icon form-icon-left text-slate-400">
                            <em class="icon ni ni-mail"></em>
                        </div>
                        <input type="email" class="form-control form-control-lg rounded-3 ps-5" id="state-email"
                            wire:model="state.email" placeholder="nama@domain.example" required>
                    </div>
                    <x-input-error for="email" class="mt-1 text-danger text-xs" />

                    @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::emailVerification()) &&
                            !$this->user->hasVerifiedEmail())
                        <div
                            class="mt-2 p-2 bg-amber-50 border border-amber-200 rounded-3 text-xs text-amber-800 d-flex align-items-center justify-content-between">
                            <span>Email ini belum diverifikasi.</span>
                            <button type="button" class="btn btn-xs btn-warning rounded-pill"
                                wire:click.prevent="sendEmailVerification">
                                Kirim Ulang Verifikasi
                            </button>
                        </div>
                        @if ($this->verificationLinkSent)
                            <div class="mt-1 text-success text-xs fw-semibold">
                                Link verifikasi baru telah dikirim ke alamat email Anda.
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            {{-- WhatsApp / Phone --}}
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label fw-semibold text-slate-700" for="state-phone-e164">
                        Nomor WhatsApp Resmi <span class="text-danger">*</span>
                    </label>
                    <div class="form-control-wrap">
                        <div class="form-icon form-icon-left text-emerald-600">
                            <em class="icon ni ni-whatsapp"></em>
                        </div>
                        <input type="text" class="form-control form-control-lg rounded-3 ps-5" id="state-phone-e164"
                            wire:model="state.phone_e164" placeholder="Format: +628xxxxxxxxxx" required>
                    </div>
                    <span class="text-xs text-muted">Digunakan untuk menerima notifikasi sistem &amp; disposisi
                        tugas.</span>
                    <x-input-error for="phone_e164" class="mt-1 text-danger text-xs" />
                </div>
            </div>

            {{-- Khusus Pengguna Standar --}}
            @php
                $profileTargetUser = $this->user ?? auth()->user();
                $isPelanggan = $profileTargetUser && method_exists($profileTargetUser, 'isPelanggan')
                    ? $profileTargetUser->isPelanggan()
                    : ($profileTargetUser && ($profileTargetUser->hasRole('USER') || !$profileTargetUser->hasAnyRole(['SUPER-ADMIN', 'ADMIN', 'MANAGER'])));
            @endphp

            @if ($isPelanggan)
                {{-- Divider: Domisili & Kontak --}}
                <div class="col-12 mt-4 mb-2">
                    <div class="d-flex align-items-center gap-2 text-primary fw-bold text-sm">
                        <em class="icon ni ni-map-pin"></em> Data Alamat &amp; Kontak
                    </div>
                    <hr class="mt-1 mb-0 border-slate-200">
                </div>

                {{-- Alamat Domisili --}}
                <div class="col-12">
                    <div class="form-group">
                        <label class="form-label fw-semibold text-slate-700" for="state-alamat">
                            Alamat Domisili Lengkap
                        </label>
                        <div class="form-control-wrap">
                            <textarea class="form-control rounded-3" id="state-alamat" wire:model="state.alamat" rows="2"
                                placeholder="Alamat jalan, nomor rumah, kompleks..."></textarea>
                        </div>
                        <x-input-error for="alamat" class="mt-1 text-danger text-xs" />
                    </div>
                </div>

                {{-- Keterangan Alamat --}}
                <div class="col-12">
                    <div class="form-group">
                        <label class="form-label fw-semibold text-slate-700" for="state-keterangan-alamat">
                            Keterangan Alamat
                        </label>
                        <div class="form-control-wrap">
                            <input type="text" class="form-control rounded-3" id="state-keterangan-alamat"
                                wire:model="state.keterangan_alamat" placeholder="Patokan lokasi atau catatan alamat tambahan">
                        </div>
                        <x-input-error for="keterangan_alamat" class="mt-1 text-danger text-xs" />
                    </div>
                </div>
            @endif
        </div>
    </x-slot>

    <x-slot name="actions">
        <x-action-message class="me-3 text-success fw-semibold" on="saved">
            <em class="icon ni ni-check-circle me-1"></em> Profil berhasil diperbarui.
        </x-action-message>

        <button type="submit" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold shadow"
            style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); border: none;"
            wire:loading.attr="disabled" wire:target="photo, updateProfileInformation">
            <span wire:loading wire:target="updateProfileInformation" class="spinner-border spinner-border-sm me-2"
                role="status"></span>
            <em wire:loading.remove wire:target="updateProfileInformation" class="icon ni ni-save me-1"></em>
            Simpan Perubahan
        </button>
    </x-slot>
</x-form-section>
