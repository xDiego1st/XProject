<div class="nk-app-root page-set-profile-root">
    <!-- main @s -->
    <div class="nk-main ">
        <!-- wrap @s -->
        <div class="nk-wrap nk-wrap-nosidebar">
            <!-- content @s -->
            <div class="nk-content ">
                <div class="container-fluid mx-auto" style="max-width: 900px; padding-top: 3rem; padding-bottom: 3rem;"
                    wire:ignore.self>

                    <!-- Header Branding & Welcome Message -->
                    <div class="text-center mb-5">
                        <a href="#" class="logo-link mb-4 d-inline-block">
                            <img class="logo-light logo-img" style="max-height: 70px;"
                                src="{{ asset('assets/images/logo-default.svg') }}" alt="Logo">
                            <img class="logo-dark logo-img" style="max-height: 70px;"
                                src="{{ asset('assets/images/logo-default.svg') }}" alt="Logo">
                        </a>
                        <h3 class="title fw-bold text-dark">Lengkapi Datamu 👋</h3>
                        <p class="text-muted mb-2">Tampaknya ini pertama kalinya kamu mengakses sistem kami.</p>
                        <p class="text-soft mx-auto" style="max-width: 600px;">
                            Demi keamanan dan kenyamanan penggunaan, silakan periksa kelengkapan data diri dan atur
                            *password* Anda agar sistem dapat melayanimu lebih optimal.
                        </p>
                    </div>

                    <!-- Right Content (Form Area) -->
                    <div class="w-100 mx-auto" wire:ignore.self>

                        <!-- Custom CSS Foundation -->
                        

                        <!-- AlpineJS State for Stepper -->
                        <div class="profile-wrapper" x-data="{ step: 1 }" @next-step.window="step = 2"
                            wire:ignore.self>

                            <!-- Tabs Navigation -->
                            <ul class="profile-nav">
                                <li class="profile-nav-item" :class="step === 1 ? 'active' : ''">
                                    <em class="icon ni ni-user-circle fs-5 d-block mb-1"></em> Informasi Personal
                                </li>
                                <li class="profile-nav-item" :class="step === 2 ? 'active' : ''">
                                    <em class="icon ni ni-lock-alt fs-5 d-block mb-1"></em> Keamanan Akun
                                </li>
                                <li class="profile-nav-item" :class="step === 3 ? 'active' : ''">
                                    <em class="icon ni ni-check-circle fs-5 d-block mb-1"></em> Konfirmasi
                                </li>
                            </ul>

                            <div class="profile-content">
                                <!-- STEP 1: Profile Information -->
                                <div x-show="step === 1" x-transition.opacity wire:ignore.self>
                                    <h4 class="mb-4">Informasi Personal</h4>

                                    <!-- Info Read-Only -->
                                    <div class="info-card">
                                        <div class="info-item">
                                            <div class="info-icon"><em class="icon ni ni-shield-check"></em></div>
                                            <div>
                                                <span class="d-block text-muted" style="font-size: 0.75rem;">Role
                                                    Akses</span>
                                                <strong>{{ $user->role_name ?? 'User' }}</strong>
                                            </div>
                                        </div>
                                        <div class="info-item">
                                            <div class="info-icon" style="background:#fffbeb; color:#d97706;"><em
                                                    class="icon ni ni-mail"></em></div>
                                            <div>
                                                <span class="d-block text-muted" style="font-size: 0.75rem;">Email
                                                    Anda</span>
                                                <strong class="text-break"
                                                    style="word-break: break-all;">{{ $user->email ?? '-' }}</strong>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Dynamic Form (Profile) -->
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <x-custom.forms.dinamis-form :fields="['Profile Information' => $fields['Profile Information']]" :field-details="$field_details"
                                                :formdata="$formdata" :lockedHide="$this->lockedFields('hide')" :lockedDisable="$this->lockedFields('disable')" />
                                        </div>
                                    </div>
                                </div>

                                <!-- STEP 2: Keamanan Akun -->
                                <div x-show="step === 2" x-transition.opacity style="display: none;" wire:ignore.self>
                                    @role(['PEMOHON'])
                                        <div class="p-3 mb-4 rounded"
                                            style="background: var(--clr-danger-bg); border: 1px solid #fecaca; color: var(--clr-danger-text);">
                                            <h6 class="mb-1" style="color: var(--clr-danger-text);"><em
                                                    class="icon ni ni-alert-circle"></em> Password Default!</h6>
                                            <p class="mb-0 text-sm">Password Default Anda Adalah
                                                <strong>@amanbang123-</strong>
                                            </p>
                                        </div>
                                    @endrole

                                    <h4 class="mb-4">Ubah Password <span
                                            class="text-muted fw-normal fs-6">(Opsional)</span>
                                    </h4>

                                    <!-- Dynamic Form (Keamanan) -->
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <x-custom.forms.dinamis-form :fields="['Keamanan Akun' => $fields['Keamanan Akun']]" :field-details="$field_details"
                                                :formdata="$formdata" />
                                        </div>
                                    </div>
                                </div>

                                <!-- STEP 3: Completed -->
                                <div x-show="step === 3" x-transition.opacity style="display: none;" class="text-center"
                                    wire:ignore>
                                    <h4 class="mb-2">Semua Selesai!</h4>
                                    <p class="text-muted mb-4">Profil Anda siap diperbarui. Klik Submit untuk menyimpan
                                        perubahan.</p>
                                    <div class="mx-auto w-50">
                                        @include('svg-complete-form')
                                    </div>
                                </div>

                                <!-- Stepper Actions -->
                                <div class="profile-actions" wire:ignore>
                                    <button type="button" class="btn-custom btn-outline-custom" x-show="step > 1"
                                        @click="step--" style="display: none;">
                                        <em class="icon ni ni-arrow-left"></em> Kembali
                                    </button>
                                    <div x-show="step === 1"></div> <!-- Spacer if step 1 -->

                                    <button type="button" class="btn-custom btn-primary-custom" x-show="step === 1"
                                        wire:click="validateStep1" wire:loading.attr="disabled"
                                        wire:target="validateStep1">
                                        <span wire:loading.remove wire:target="validateStep1">Selanjutnya <em
                                                class="icon ni ni-arrow-right"></em></span>
                                        <span wire:loading wire:target="validateStep1" style="display: none;">Memvalidasi...</span>
                                    </button>

                                    <button type="button" class="btn-custom btn-primary-custom" x-show="step === 2"
                                        @click="step++">
                                        Selanjutnya <em class="icon ni ni-arrow-right"></em>
                                    </button>

                                    <button type="button" class="btn-custom btn-primary-custom" x-show="step === 3"
                                        style="display: none;" wire:click="submit" wire:loading.attr="disabled"
                                        wire:target="submit">
                                        <span wire:loading.remove wire:target="submit"><em class="icon ni ni-save"></em> Simpan
                                            Profil</span>
                                        <span wire:loading wire:target="submit" style="display: none;">Menyimpan...</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
            <!-- content @e -->
        </div>
        <!-- main @e -->
    </div>
</div>
