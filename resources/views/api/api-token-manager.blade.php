<div>
    <!-- Generate API Token -->
    <x-form-section submit="createApiToken">
        <x-slot name="title">
            <span class="text-slate-800 fw-bold fs-5 d-flex align-items-center gap-2">
                <span class="d-inline-flex align-items-center justify-content-center bg-purple-600 text-white rounded-3 p-2" style="width: 36px; height: 36px; background: #7c3aed;">
                    <em class="icon ni ni-lock-alt"></em>
                </span>
                Buat Kunci API Token
            </span>
        </x-slot>

        <x-slot name="description">
            <span class="text-slate-500 text-sm">
                Kunci API (Sanctum) memungkinkan integrasi aplikasi pihak ketiga atau layanan mobile untuk mengakses data atas nama akun administratif Anda.
            </span>
        </x-slot>

        <x-slot name="form">
            <!-- Token Name -->
            <div class="col-12">
                <div class="form-group">
                    <label class="form-label fw-semibold text-slate-700" for="token-name">
                        Nama Token / Keperluan <span class="text-danger">*</span>
                    </label>
                    <div class="form-control-wrap">
                        <div class="form-icon form-icon-left text-slate-400">
                            <em class="icon ni ni-property-alt"></em>
                        </div>
                        <input id="token-name" type="text" class="form-control form-control-lg rounded-3 ps-5"
                            placeholder="Contoh: Integrasi Mobile Apps, Sistem Sinkronisasi Data..."
                            wire:model="createApiTokenForm.name" autofocus />
                    </div>
                    <x-input-error for="name" class="mt-1 text-danger text-xs" />
                </div>
            </div>

            <!-- Token Permissions -->
            @if (Laravel\Jetstream\Jetstream::hasPermissions())
                <div class="col-12 mt-3">
                    <label class="form-label fw-semibold text-slate-700 mb-2">
                        Izin Akses Token (Permissions)
                    </label>

                    <div class="row g-2">
                        @foreach (Laravel\Jetstream\Jetstream::$permissions as $permission)
                            <div class="col-sm-6">
                                <label class="p-3 rounded-3 border bg-light d-flex align-items-center gap-3 cursor-pointer w-100 hover:bg-white transition-all">
                                    <input type="checkbox" class="form-check-input mt-0"
                                        wire:model="createApiTokenForm.permissions" :value="'{{ $permission }}'"/>
                                    <div>
                                        <div class="text-sm fw-bold text-slate-800">{{ ucfirst($permission) }}</div>
                                        <div class="text-xs text-muted">Izin hak akses {{ $permission }} pada API</div>
                                    </div>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </x-slot>

        <x-slot name="actions">
            <x-action-message class="me-3 text-success fw-semibold" on="created">
                <em class="icon ni ni-check-circle me-1"></em> Token berhasil dibuat.
            </x-action-message>

            <button type="submit" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold shadow"
                style="background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%); border: none;">
                <em class="icon ni ni-plus-circle me-1"></em> Buat Token Baru
            </button>
        </x-slot>
    </x-form-section>

    @if ($this->user->tokens->isNotEmpty())
        <hr class="my-5 border-slate-200">

        <!-- Manage API Tokens -->
        <x-action-section>
            <x-slot name="title">
                <span class="text-slate-800 fw-bold fs-5 d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center bg-indigo-600 text-white rounded-3 p-2" style="width: 36px; height: 36px; background: #4f46e5;">
                        <em class="icon ni ni-shield"></em>
                    </span>
                    Kelola Kunci API Aktif
                </span>
            </x-slot>

            <x-slot name="description">
                <span class="text-slate-500 text-sm">
                    Daftar seluruh token akses aktif. Anda dapat mencabut atau menghapus token sewaktu-waktu jika sudah tidak digunakan.
                </span>
            </x-slot>

            <!-- API Token List -->
            <x-slot name="content">
                <div class="d-flex flex-column gap-3">
                    @foreach ($this->user->tokens->sortBy('name') as $token)
                        <div class="p-3 rounded-4 border bg-slate-50 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-3 p-2 bg-white border text-purple-600 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; font-size: 22px;">
                                    <em class="icon ni ni-lock-alt"></em>
                                </div>
                                <div>
                                    <div class="fw-bold text-slate-800 fs-6">{{ $token->name }}</div>
                                    <div class="text-xs text-muted mt-1 d-flex flex-wrap align-items-center gap-2">
                                        <span>Dibuat: {{ $token->created_at ? $token->created_at->translatedFormat('d M Y') : '-' }}</span>
                                        <span>•</span>
                                        <span>
                                            @if ($token->last_used_at)
                                                Terakhir digunakan {{ $token->last_used_at->diffForHumans() }}
                                            @else
                                                <span class="text-amber-600">Belum pernah digunakan</span>
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center gap-2">
                                @if (Laravel\Jetstream\Jetstream::hasPermissions())
                                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3"
                                        wire:click="manageApiTokenPermissions({{ $token->id }})">
                                        <em class="icon ni ni-setting me-1"></em> Izin
                                    </button>
                                @endif

                                <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3"
                                    wire:click="confirmApiTokenDeletion({{ $token->id }})">
                                    <em class="icon ni ni-trash me-1"></em> Hapus
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-slot>
        </x-action-section>
    @endif

    <!-- Token Value Modal -->
    <x-dialog-modal wire:model.live="displayingToken">
        <x-slot name="title">
            <div class="fw-bold text-slate-800 d-flex align-items-center gap-2">
                <em class="icon ni ni-shield-check text-success fs-3"></em>
                Kunci API Baru Berhasil Dibuat
            </div>
        </x-slot>

        <x-slot name="content">
            <div class="alert alert-warning rounded-3 p-3 text-xs mb-3">
                <em class="icon ni ni-alert-circle me-1"></em>
                <strong>Penting:</strong> Salin token API berikut sekarang. Demi alasan keamanan, kode token ini tidak akan ditampilkan kembali setelah jendela ini ditutup.
            </div>

            <div x-data="{ copied: false }" class="mt-2">
                <div class="form-group">
                    <div class="form-control-wrap">
                        <input x-ref="plaintextToken" type="text" readonly :value="'{{ $plainTextToken }}'"
                            class="form-control form-control-lg bg-light rounded-3 font-monospace text-slate-800 text-sm"
                            autofocus autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false"
                            @showing-token-modal.window="selectElement($refs.plaintextToken, 250)" />
                    </div>
                </div>

                <div class="mt-2 text-end">
                    <button type="button" class="btn btn-primary rounded-pill px-4"
                        x-on:click="copyTextAndSetCopied($data, '{{ $plainTextToken }}', 'copied', 2500)">
                        <span x-show="!copied"><em class="icon ni ni-copy me-1"></em> Salin Token ke Clipboard</span>
                        <span x-show="copied" style="display: none;" class="text-white fw-bold"><em class="icon ni ni-check me-1"></em> Berhasil Disalin!</span>
                    </button>
                </div>
            </div>
        </x-slot>

        <x-slot name="footer">
            <button type="button" class="btn btn-light rounded-pill px-4" wire:click="$set('displayingToken', false)" wire:loading.attr="disabled">
                Tutup
            </button>
        </x-slot>
    </x-dialog-modal>

    <!-- API Token Permissions Modal -->
    <x-dialog-modal wire:model.live="managingApiTokenPermissions">
        <x-slot name="title">
            <div class="fw-bold text-slate-800">
                Kelola Izin Token API
            </div>
        </x-slot>

        <x-slot name="content">
            <div class="row g-2">
                @foreach (Laravel\Jetstream\Jetstream::$permissions as $permission)
                    <div class="col-sm-6">
                        <label class="p-3 rounded-3 border bg-light d-flex align-items-center gap-3 cursor-pointer w-100">
                            <input type="checkbox" class="form-check-input mt-0"
                                wire:model="updateApiTokenForm.permissions" :value="'{{ $permission }}'"/>
                            <span class="text-sm fw-semibold text-slate-700">{{ ucfirst($permission) }}</span>
                        </label>
                    </div>
                @endforeach
            </div>
        </x-slot>

        <x-slot name="footer">
            <button type="button" class="btn btn-light rounded-pill px-4 me-2" wire:click="$set('managingApiTokenPermissions', false)" wire:loading.attr="disabled">
                Batal
            </button>

            <button type="button" class="btn btn-primary rounded-pill px-4 fw-bold" wire:click="updateApiToken" wire:loading.attr="disabled">
                Simpan Perubahan
            </button>
        </x-slot>
    </x-dialog-modal>

    <!-- Delete Token Confirmation Modal -->
    <x-confirmation-modal wire:model.live="confirmingApiTokenDeletion">
        <x-slot name="title">
            <div class="fw-bold text-danger">
                Hapus Token API
            </div>
        </x-slot>

        <x-slot name="content">
            Apakah Anda yakin ingin menghapus token API ini? Seluruh layanan atau aplikasi eksternal yang menggunakan token ini tidak akan dapat mengakses sistem lagi.
        </x-slot>

        <x-slot name="footer">
            <button type="button" class="btn btn-light rounded-pill px-4 me-2" wire:click="$toggle('confirmingApiTokenDeletion')" wire:loading.attr="disabled">
                Batal
            </button>

            <button type="button" class="btn btn-danger rounded-pill px-4 fw-bold" wire:click="deleteApiToken" wire:loading.attr="disabled">
                Hapus Token
            </button>
        </x-slot>
    </x-confirmation-modal>
</div>
