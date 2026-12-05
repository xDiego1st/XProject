<x-action-section>
    <x-slot name="title">
        <span class="text-dark fw-bold fs-5 d-flex align-items-center gap-2">
            <span class="d-inline-flex align-items-center justify-content-center bg-info text-white rounded-3 p-2" style="width: 36px; height: 36px;">
                <em class="icon ni ni-laptop"></em>
            </span>
            Sesi Perangkat &amp; Peramban Aktif
        </span>
    </x-slot>

    <x-slot name="description">
        <span class="text-muted text-sm">
            Pantau seluruh perangkat yang saat ini sedang aktif mengakses akun Anda. Anda dapat memutuskan sesi pada perangkat lain jika mencurigai adanya aktivitas tidak sah.
        </span>
    </x-slot>

    <x-slot name="content">
        <div class="text-sm text-muted mb-4">
            Daftar sesi peramban dan perangkat yang terdeteksi aktif terhubung dengan akun ini. Jika Anda mencurigai akun Anda telah disusupi, segera putuskan semua sesi lain dan ubah kata sandi Anda.
        </div>

        @if (count($this->sessions) > 0)
            <div class="row g-3 mb-4">
                @foreach ($this->sessions as $session)
                    <div class="col-12">
                        <div class="p-3 rounded-4 border profile-session-card {{ $session->is_current_device ? 'is-current-device' : '' }} d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-3">
                                {{-- Icon Perangkat --}}
                                <div class="rounded-3 p-2 d-flex align-items-center justify-content-center profile-session-icon-wrap {{ $session->is_current_device ? 'is-current-device' : '' }}" style="width: 46px; height: 46px; font-size: 24px;">
                                    @if ($session->agent->isDesktop())
                                        <em class="icon ni ni-laptop"></em>
                                    @else
                                        <em class="icon ni ni-mobile"></em>
                                    @endif
                                </div>

                                {{-- Info Perangkat --}}
                                <div>
                                    <div class="fw-bold profile-session-name d-flex align-items-center gap-2 flex-wrap">
                                        <span>{{ $session->agent->platform() ? $session->agent->platform() : 'Platform Tidak Dikenal' }}</span>
                                        <span class="text-muted text-xs">&bull;</span>
                                        <span class="profile-session-browser text-sm">{{ $session->agent->browser() ? $session->agent->browser() : 'Browser' }}</span>
                                        @if ($session->is_current_device)
                                            <x-custom.badge.live-status status="active" label="Perangkat Ini" />
                                        @endif
                                    </div>
                                    <div class="text-xs profile-session-meta mt-1 d-flex align-items-center gap-2 flex-wrap">
                                        <span><em class="icon ni ni-globe me-1"></em> {{ $session->ip_address }}</span>
                                        <span>&bull;</span>
                                        <span>
                                            @if ($session->is_current_device)
                                                <span class="profile-session-online fw-semibold">Sedang Aktif Sekarang</span>
                                            @else
                                                Terakhir aktif {{ $session->last_active }}
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            </div>

                            @if (! $session->is_current_device)
                                <span class="badge profile-session-other-badge border rounded-pill px-3 py-1 text-xs">
                                    Sesi Lain
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="p-4 rounded-4 border profile-session-empty text-center mb-4">
                <em class="icon ni ni-info-fill fs-3 mb-1 d-block text-primary"></em>
                Tidak ada informasi sesi tersimpan di database.
            </div>
        @endif

        {{-- Button Action Logout --}}
        <div class="d-flex align-items-center gap-3 pt-2 flex-wrap">
            <button type="button"
                class="btn btn-outline-danger btn-lg rounded-pill px-4 fw-bold shadow-sm d-inline-flex align-items-center gap-2"
                wire:click="confirmLogout"
                wire:loading.attr="disabled"
                wire:target="confirmLogout">
                <span wire:loading.remove wire:target="confirmLogout">
                    <em class="icon ni ni-signout me-1"></em> Keluar Dari Semua Sesi Lain
                </span>
                <span wire:loading wire:target="confirmLogout" style="display: none;">
                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                </span>
            </button>

            <x-action-message class="text-success fw-semibold" on="loggedOut">
                <em class="icon ni ni-check-circle me-1"></em> Sesi lain berhasil diputus.
            </x-action-message>
        </div>

        {{-- Log Out Other Devices Confirmation Modal --}}
        <x-dialog-modal wire:model.live="confirmingLogout">
            <x-slot name="title">
                <div class="fw-bold text-dark d-flex align-items-center gap-2">
                    <em class="icon ni ni-alert-circle text-danger fs-3"></em>
                    Konfirmasi Putuskan Sesi Lain
                </div>
            </x-slot>

            <x-slot name="content">
                <p class="text-sm text-muted mb-3">
                    Masukkan kata sandi akun Anda untuk mengonfirmasi bahwa Anda ingin mengeluarkan semua sesi peramban lain pada perangkat mana pun.
                </p>

                <div class="mt-3" x-data="{}" x-on:confirming-logout-other-browser-sessions.window="focusElement($refs.password, 250)">
                    <div class="form-group">
                        <label class="form-label fw-semibold" for="session-logout-password">Kata Sandi Akun</label>
                        <input type="password" class="form-control form-control-lg rounded-3"
                            id="session-logout-password"
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi Anda..."
                            x-ref="password"
                            wire:model="password"
                            wire:keydown.enter="logoutOtherBrowserSessions" />
                        <x-input-error for="password" class="mt-1 text-danger text-xs" />
                    </div>
                </div>
            </x-slot>

            <x-slot name="footer">
                <button type="button" class="btn btn-light rounded-pill px-4 me-2" wire:click="$toggle('confirmingLogout')" wire:loading.attr="disabled">
                    Batal
                </button>

                <button type="button"
                    class="btn btn-danger rounded-pill px-4 fw-bold d-inline-flex align-items-center gap-2"
                    wire:click="logoutOtherBrowserSessions"
                    wire:loading.attr="disabled"
                    wire:target="logoutOtherBrowserSessions">
                    <span wire:loading.remove wire:target="logoutOtherBrowserSessions">
                        <em class="icon ni ni-signout me-1"></em> Ya, Putuskan Sesi Lain
                    </span>
                    <span wire:loading wire:target="logoutOtherBrowserSessions" style="display: none;">
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memutuskan...
                    </span>
                </button>
            </x-slot>
        </x-dialog-modal>
    </x-slot>
</x-action-section>
