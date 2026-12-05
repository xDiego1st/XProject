<div class="container-fluid">
    <div class="nk-content-inner">
        <div class="nk-content-body">
            <x-custom.table.executive-header
                theme="sky"
                status-label="Encrypted Vault"
                title="Configure Cloud Storage Connection"
                badge="Sudo Protected"
                icon="ni-setting"
                tooltip="Formulir penyambungan akun penyimpanan awan baru. Seluruh kunci rahasia disimpan terenkripsi dan dilindungi verifikasi kata sandi Sudo Mode 10 menit."
                description="Hubungkan penyimpanan Local Private, S3-Compatible (MinIO / AWS S3 / R2), atau Google Drive OAuth2.">
                <x-slot:actions>
                    <x-custom.table.header-action-button
                        href="{{ route('admin.system.storage.providers.index') }}"
                        wire:navigate
                        variant="ghost"
                        icon="ni-arrow-left"
                        label="Back"
                        tooltip="Kembali ke daftar koneksi penyimpanan awan"
                        data-bs-title="Kembali ke daftar koneksi penyimpanan awan" />
                </x-slot:actions>
            </x-custom.table.executive-header>

            <div class="nk-block">
                <div class="alert {{ $isSudoActive ? 'alert-success' : 'alert-warning' }} alert-icon mb-4">
                    <em class="icon ni {{ $isSudoActive ? 'ni-shield-check' : 'ni-lock-alt' }}"></em>
                    @if ($isSudoActive)
                        <strong>Sudo Mode Aktif:</strong> Verifikasi keamanan 10 menit berlaku ({{ (int) ceil($sudoRemainingSeconds / 60) }} menit tersisa).
                    @else
                        <strong>Sudo Mode Diperlukan:</strong> Menyimpan atau mengubah kredensial koneksi membutuhkan konfirmasi password akun Anda (berlaku 10 menit).
                        <x-custom.tooltip-hint text="Sudo Mode melindungi kunci penyimpanan awan Anda agar tidak dapat diubah orang lain meskipun komputer sedang ditinggalkan dalam keadaan terbuka." />
                    @endif
                </div>

                <form wire:submit.prevent="requestSaveAndConnect">
                    @if ($errors->has('general'))
                        <div class="alert alert-danger alert-icon mb-4">
                            <em class="icon ni ni-cross-circle"></em> <strong>Error!</strong>
                            {{ $errors->first('general') }}
                        </div>
                    @endif

                    <div class="row g-4">
                        <div class="col-lg-4">
                            <div class="card card-bordered h-100">
                                <div class="card-inner">
                                    <h5 class="title mb-1">Informasi Koneksi</h5>
                                    <p class="text-soft small mb-4">Pilih driver penyimpanan dan tentukan nama serta root folder jail.</p>

                                    <div class="form-group">
                                        <label class="form-label" for="driver_{{ $this->getId() }}">Driver <span class="text-danger">*</span></label>
                                        @php
                                            $driverOptions = [
                                                ['value' => 'local', 'label' => 'Local Storage (Private/Public)'],
                                                ['value' => 's3', 'label' => 'S3-Compatible (AWS / MinIO / R2)'],
                                                ['value' => 'gdrive', 'label' => 'Google Drive (OAuth 2.0)'],
                                            ];
                                        @endphp
                                        <x-custom.forms.select2
                                            model="driver"
                                            label="Driver"
                                            placeholder="Pilih Driver..."
                                            :allow-clear="true"
                                            :is-live="true"
                                            :data="$driverOptions" />
                                        @error('driver')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <div class="form-group mt-3">
                                        <label class="form-label" for="connName">Nama Koneksi <span class="text-danger">*</span></label>
                                        <div class="form-control-wrap">
                                            <input type="text" class="form-control" id="connName" wire:model="name" placeholder="e.g., Vault S3 Production">
                                        </div>
                                        @error('name')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <div class="form-group mt-3">
                                        <label class="form-label d-inline-flex align-items-center gap-1" for="rootFolder">
                                            <span>Root Folder (Jail)</span>
                                            <x-custom.tooltip-hint text="Folder pembatas keamanan: aplikasi hanya diizinkan menaruh dan membaca berkas di dalam folder ini tanpa bisa mengakses folder lain di luar batas tersebut." />
                                        </label>
                                        <div class="form-control-wrap">
                                            <input type="text" class="form-control font-monospace" id="rootFolder" wire:model="rootFolder" placeholder="backups">
                                        </div>
                                        <div class="form-note">Semua operasi browser & unggahan dikunci di dalam folder ini.</div>
                                        @error('rootFolder')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <div class="form-group mt-3">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="isDefault" wire:model="isDefault">
                                            <label class="custom-control-label" for="isDefault">Set sebagai koneksi Default</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-8">
                            <div class="card card-bordered h-100">
                                <div class="card-inner">
                                    @if ($driver === 'local')
                                        <h5 class="title mb-3">Konfigurasi Local Disk</h5>
                                        <div class="form-group">
                                            <label class="form-label" for="localDisk_{{ $this->getId() }}">Filesystem Disk</label>
                                            @php
                                                $localDiskOptions = [
                                                    ['value' => 'private', 'label' => 'private (storage/app/private)'],
                                                    ['value' => 'local', 'label' => 'local (storage/app)'],
                                                    ['value' => 'public', 'label' => 'public (storage/app/public)'],
                                                ];
                                            @endphp
                                            <x-custom.forms.select2
                                                model="localDisk"
                                                label="Filesystem Disk"
                                                placeholder="Pilih Filesystem Disk..."
                                                :allow-clear="true"
                                                :is-live="false"
                                                :data="$localDiskOptions" />
                                        </div>
                                    @elseif ($driver === 's3')
                                        <h5 class="title mb-3">Konfigurasi S3-Compatible</h5>
                                        @if ($hasStoredSecret)
                                            <div class="alert alert-info mb-3">
                                                <em class="icon ni ni-lock me-1"></em> Kredensial rahasia sudah tersimpan terenkripsi. Biarkan kolom secret kosong jika tidak ingin menggantinya.
                                            </div>
                                        @endif
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Access Key ID</label>
                                                <input type="text" class="form-control" wire:model="s3AccessKey" placeholder="{{ $hasStoredSecret ? '•••••••• (tersimpan)' : 'AKIA...' }}">
                                                @error('s3AccessKey') <span class="text-danger small">{{ $message }}</span> @enderror
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label d-inline-flex align-items-center gap-1">
                                                    <span>Secret Access Key (Write-Only)</span>
                                                    <x-custom.tooltip-hint text="Kunci rahasia penyimpanan yang langsung dienkripsi saat disimpan dan tidak pernah ditampilkan kembali di layar (Write-Only)." />
                                                </label>
                                                <input type="password" class="form-control" wire:model="s3SecretKey" autocomplete="new-password" placeholder="{{ $hasStoredSecret ? '•••••••• (tersimpan)' : 'Masukkan secret key' }}">
                                                @error('s3SecretKey') <span class="text-danger small">{{ $message }}</span> @enderror
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Region</label>
                                                <input type="text" class="form-control" wire:model="s3Region" placeholder="us-east-1">
                                                @error('s3Region') <span class="text-danger small">{{ $message }}</span> @enderror
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label d-inline-flex align-items-center gap-1">
                                                    <span>Bucket</span>
                                                    <x-custom.tooltip-hint text="Nama wadah utama (S3/GCS Bucket) tempat berkas disimpan pada penyedia layanan cloud Anda." />
                                                </label>
                                                <input type="text" class="form-control" wire:model="s3Bucket" placeholder="my-private-bucket">
                                                @error('s3Bucket') <span class="text-danger small">{{ $message }}</span> @enderror
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label d-inline-flex align-items-center gap-1">
                                                    <span>Custom Endpoint (MinIO/R2)</span>
                                                    <x-custom.tooltip-hint text="Alamat server khusus penyedia penyimpanan kompatibel S3 (seperti MinIO, Cloudflare R2, atau GCS S3 Interop) termasuk untuk pembuatan tautan unduh sementara (Presigned URL)." />
                                                </label>
                                                <input type="url" class="form-control" wire:model="s3Endpoint" placeholder="https://s3.example.com">
                                            </div>
                                            <div class="col-12">
                                                <div class="custom-control custom-switch">
                                                    <input type="checkbox" class="custom-control-input" id="s3PathStyle" wire:model="s3PathStyle">
                                                    <label class="custom-control-label" for="s3PathStyle">Gunakan Path-Style Endpoint (wajib untuk MinIO)</label>
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        <h5 class="title mb-2">Autentikasi Google Drive (OAuth 2.0)</h5>
                                        <div class="alert alert-pro alert-primary mt-3">
                                            <div class="alert-text">
                                                <h6><em class="icon ni ni-info"></em> Setup Instructions</h6>
                                                <p class="mb-0">
                                                    Redirect URI harus diatur persis ke:<br>
                                                    <code class="fs-13px fw-bold px-2 py-1 rounded mt-2 d-inline-block border">{{ route('admin.system.storage.oauth.callback') }}</code>
                                                </p>
                                            </div>
                                        </div>

                                        @if ($hasStoredSecret)
                                            <div class="alert alert-info mb-3">
                                                <em class="icon ni ni-lock me-1"></em> Client Secret sudah tersimpan terenkripsi (write-only). Kosongkan bila tidak ingin mengubah.
                                            </div>
                                        @endif

                                        <div class="upload-zone mt-3 mb-4 p-4 text-center border rounded position-relative"
                                            x-data="{ isDropping: false }"
                                            x-on:dragover.prevent="isDropping = true"
                                            x-on:dragleave.prevent="isDropping = false"
                                            x-on:drop.prevent="handleDroppedWireFile($data, $wire, $event, 'credentialFile', 'isDropping')">
                                            <div wire:loading wire:target="credentialFile" style="display: none;">
                                                <span class="spinner-border spinner-border-sm text-primary me-2" role="status"></span>
                                                <span class="fw-bold text-primary">Memproses JSON (segera dihapus)...</span>
                                            </div>
                                            <h6 class="title">Upload Client Secret JSON (Opsional)</h6>
                                            <p class="text-soft mb-3">Berkas JSON langsung dihapus dari disk setelah Client ID &amp; Secret dibaca.</p>
                                            <button type="button" class="btn btn-sm btn-primary" data-csp-click-target="credentialFile">
                                                <em class="icon ni ni-upload me-1"></em><span>Pilih File JSON</span>
                                            </button>
                                            <input type="file" id="credentialFile" wire:model.live="credentialFile" accept=".json" class="d-none">
                                            @error('credentialFile') <div class="text-danger mt-2 small">{{ $message }}</div> @enderror
                                            @if ($errors->has('file_upload_success'))
                                                <div class="text-success mt-2 small">{{ $errors->first('file_upload_success') }}</div>
                                            @endif
                                        </div>

                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label" for="clientId">Client ID <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" id="clientId" wire:model="clientId" placeholder="Masukkan Client ID">
                                                @error('clientId') <span class="text-danger small">{{ $message }}</span> @enderror
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" for="clientSecret">Client Secret (Write-Only) <span class="text-danger">*</span></label>
                                                <input type="password" class="form-control" id="clientSecret" wire:model="clientSecret" autocomplete="new-password" placeholder="{{ $hasStoredSecret ? '•••••••• (tersimpan)' : 'Masukkan Client Secret' }}">
                                                @error('clientSecret') <span class="text-danger small">{{ $message }}</span> @enderror
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                <div class="card-footer border-top text-end py-3">
                                    <a href="{{ route('admin.system.storage.providers.index') }}" class="btn btn-light me-2"
                                        data-bs-toggle="tooltip"
                                        data-bs-title="Batalkan perubahan dan kembali ke daftar koneksi">Cancel</a>
                                    <button type="submit" class="btn btn-primary"
                                        data-bs-toggle="tooltip"
                                        data-bs-title="Simpan kredensial terenkripsi dan uji sambungan ke penyedia penyimpanan"
                                        wire:loading.attr="disabled"
                                        wire:target="requestSaveAndConnect, saveAndConnect, credentialFile">
                                        <span wire:loading.remove wire:target="requestSaveAndConnect, saveAndConnect">
                                            <em class="icon ni ni-save me-1"></em><span>{{ $driver === 'gdrive' ? 'Save & Connect OAuth' : 'Save & Test Connection' }}</span>
                                        </span>
                                        <span wire:loading wire:target="requestSaveAndConnect, saveAndConnect" style="display: none;">
                                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                            <span>Menyimpan...</span>
                                        </span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if ($showSudoModal)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" style="background: rgba(15, 23, 42, 0.55); z-index: 1060;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header py-3">
                        <h5 class="modal-title fs-15px fw-bold d-flex align-items-center gap-2">
                            <em class="icon ni ni-lock-alt text-warning"></em>
                            <span>Konfirmasi Sudo Mode (10 Menit)</span>
                        </h5>
                        <button type="button" class="btn-close" aria-label="Tutup" wire:click="$set('showSudoModal', false)"></button>
                    </div>
                    <form wire:submit.prevent="confirmSudoAndSave">
                        <div class="modal-body">
                            <p class="text-soft small mb-3">
                                Tindakan ini menyimpan atau memodifikasi kredensial koneksi Cloud Storage. Masukkan password akun Anda untuk mengaktifkan Sudo Mode selama 10 menit.
                            </p>
                            <div class="form-group mb-0">
                                <label class="form-label" for="providerFormSudoPassword">Password Akun <span class="text-danger">*</span></label>
                                <input type="password"
                                    id="providerFormSudoPassword"
                                    wire:model="sudoPassword"
                                    class="form-control @error('sudoPassword') is-invalid @enderror"
                                    placeholder="Masukkan kata sandi akun Anda..."
                                    autocomplete="current-password"
                                    autofocus>
                                @error('sudoPassword')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="modal-footer py-2">
                            <button type="button" class="btn btn-light" wire:click="$set('showSudoModal', false)">Batal</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="confirmSudoAndSave">
                                <span wire:loading.remove wire:target="confirmSudoAndSave">
                                    <em class="icon ni ni-shield-check me-1"></em><span>Konfirmasi &amp; Simpan</span>
                                </span>
                                <span wire:loading wire:target="confirmSudoAndSave" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                    <span>Memverifikasi...</span>
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
