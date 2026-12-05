<div class="container-fluid" wire:init="loadDataInit">
    <div class="nk-content-inner">
        <div class="nk-content-body">
            <x-custom.table.executive-header
                theme="sky"
                :status-label="ucfirst($healthStatus)"
                :status-color="$healthStatus === 'healthy' ? 'emerald' : 'amber'"
                :title="'Settings: ' . $connectionName"
                :badge="'Driver: ' . strtoupper($driver)"
                icon="ni-setting-alt"
                tooltip="Pengaturan aturan penyimpanan untuk koneksi terpilih: mulai dari unggah otomatis setelah backup selesai, ukuran potongan file (chunk), format penamaan, hingga pemetaan folder."
                description="Kelola kebijakan koneksi, rotasi kunci rahasia, format penamaan arsip, dan struktur folder penyimpanan.">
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

            @if (! $readyToLoad)
                <x-custom.shimmer.cards-grid :count="2" />
            @else
            <div class="nk-block">
                <div class="alert {{ $isSudoActive ? 'alert-success' : 'alert-warning' }} alert-icon mb-4">
                    <em class="icon ni {{ $isSudoActive ? 'ni-shield-check' : 'ni-lock-alt' }}"></em>
                    @if ($isSudoActive)
                        <strong>Sudo Mode Aktif:</strong> Verifikasi keamanan 10 menit berlaku ({{ (int) ceil($sudoRemainingSeconds / 60) }} menit tersisa).
                    @else
                        <strong>Sudo Mode Diperlukan:</strong> Menyimpan pengaturan atau merotasi secret membutuhkan konfirmasi password akun Anda (berlaku 10 menit).
                        <x-custom.tooltip-hint text="Sudo Mode memastikan hanya pemilik akun sah yang dapat mengganti aturan atau kunci rahasia penyimpanan awan." />
                    @endif
                </div>

                <x-custom.tabs.scrollable-nav id="providerSettingsTabs" card-class="mb-3">
                    <x-custom.tabs.tab-pill
                        :active="$activeTab === 'policy'"
                        icon="ni-setting"
                        title="Connection & Policy"
                        theme="primary"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Atur nama koneksi, folder pembatas (Root Jail), rotasi kunci rahasia, dan unggahan otomatis"
                        wire:click="$set('activeTab', 'policy')"
                        wireTarget="activeTab" />
                    <x-custom.tabs.tab-pill
                        :active="$activeTab === 'naming'"
                        icon="ni-text-a"
                        icon-color="text-info"
                        title="Naming Convention"
                        theme="cyan"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Atur pola penamaan berkas otomatis dan perlakuan saat ada nama file yang kembar"
                        wire:click="$set('activeTab', 'naming')"
                        wireTarget="activeTab" />
                    <x-custom.tabs.tab-pill
                        :active="$activeTab === 'folder'"
                        icon="ni-folder"
                        icon-color="text-amber"
                        title="Folder Mapping"
                        theme="amber"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Atur pengelompokan sub-folder otomatis berdasarkan lingkungan atau jenis arsip"
                        wire:click="$set('activeTab', 'folder')"
                        wireTarget="activeTab" />
                </x-custom.tabs.scrollable-nav>

                <div class="card card-bordered">
                    <div class="card-inner">
                        <form wire:submit.prevent="requestSaveSettings">
                            <div class="tab-content">
                                <div class="tab-pane {{ $activeTab === 'policy' ? 'active' : '' }}" id="policy">
                                    <div class="row gy-4">
                                        <div class="col-md-6">
                                            <label class="form-label">Nama Koneksi</label>
                                            <input type="text" class="form-control" wire:model="connectionName">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label d-inline-flex align-items-center gap-1">
                                                <span>Root Folder (Jail)</span>
                                                <x-custom.tooltip-hint text="Folder pembatas utama di penyimpanan awan agar berkas aplikasi terisolasi rapi dan aman." />
                                            </label>
                                            <input type="text" class="form-control font-monospace" wire:model="rootFolder">
                                        </div>
                                        @if (in_array($driver, ['s3', 'gdrive'], true))
                                            <div class="col-md-6">
                                                <label class="form-label d-inline-flex align-items-center gap-1">
                                                    <span>Rotasi Secret Baru (Write-Only)</span>
                                                    <x-custom.tooltip-hint text="Isi hanya jika Anda ingin mengganti kunci rahasia lama dengan kunci baru. Kosongkan jika kunci tidak berubah." />
                                                </label>
                                                <input type="password" class="form-control" wire:model="newSecret" autocomplete="new-password" placeholder="{{ $hasStoredSecret ? '•••••••• (tersimpan, isi hanya untuk mengganti)' : 'Masukkan secret baru' }}">
                                            </div>
                                        @endif
                                        <div class="col-md-6 d-flex align-items-end gap-4">
                                            <div class="custom-control custom-switch">
                                                <input type="checkbox" class="custom-control-input" id="isActive" wire:model="isActive">
                                                <label class="custom-control-label" for="isActive">Koneksi Aktif</label>
                                            </div>
                                            <div class="custom-control custom-switch">
                                                <input type="checkbox" class="custom-control-input" id="isDefault" wire:model="isDefault">
                                                <label class="custom-control-label" for="isDefault">Default</label>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label">Auto Upload</label>
                                            <div class="custom-control custom-switch">
                                                <input type="checkbox" class="custom-control-input" id="auto_upload" wire:model="auto_upload">
                                                <label class="custom-control-label" for="auto_upload">Otomatis unggah saat backup selesai</label>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label d-inline-flex align-items-center gap-1">
                                                <span>Chunk Size (MB)</span>
                                                <x-custom.tooltip-hint text="Ukuran potongan pengiriman berkas besar (dalam MB) agar unggahan tetap stabil meskipun jaringan sempat melambat." />
                                            </label>
                                            <input type="number" class="form-control" wire:model="chunk_size_mb">
                                        </div>
                                    </div>
                                </div>

                                <div class="tab-pane {{ $activeTab === 'naming' ? 'active' : '' }}" id="naming">
                                    <div class="row gy-4">
                                        <div class="col-md-8">
                                            <label class="form-label">Format Nama File</label>
                                            <input type="text" class="form-control" wire:model.live="naming_format">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label d-inline-flex align-items-center gap-1">
                                                <span>Overwrite Policy</span>
                                                <x-custom.tooltip-hint text="Tindakan saat berkas bernama sama sudah ada di tujuan: tambahkan waktu unik (Append Timestamp), timpa file lama (Overwrite), atau lewati (Skip)." />
                                            </label>
                                            @php
                                                $overwritePolicyOptions = [
                                                    ['value' => 'append_timestamp', 'label' => 'Append Timestamp'],
                                                    ['value' => 'overwrite', 'label' => 'Overwrite File Lama'],
                                                    ['value' => 'skip', 'label' => 'Skip Upload'],
                                                ];
                                            @endphp
                                            <x-custom.forms.select2
                                                model="overwrite_policy"
                                                label="Overwrite Policy"
                                                placeholder="Pilih Overwrite Policy..."
                                                :allow-clear="true"
                                                :is-live="false"
                                                :data="$overwritePolicyOptions" />
                                        </div>
                                    </div>
                                </div>

                                <div class="tab-pane {{ $activeTab === 'folder' ? 'active' : '' }}" id="folder">
                                    <div class="row gy-4">
                                        <div class="col-md-6">
                                            <label class="form-label">Nama Root Folder Backup</label>
                                            <input type="text" class="form-control" wire:model="root_folder_name">
                                        </div>
                                        <div class="col-md-6 d-flex align-items-end gap-3">
                                            <div class="custom-control custom-switch">
                                                <input type="checkbox" class="custom-control-input" id="use_environment_folder" wire:model.live="use_environment_folder">
                                                <label class="custom-control-label" for="use_environment_folder">Folder Environment</label>
                                            </div>
                                            <div class="custom-control custom-switch">
                                                <input type="checkbox" class="custom-control-input" id="use_type_folder" wire:model.live="use_type_folder">
                                                <label class="custom-control-label" for="use_type_folder">Folder Tipe</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 pt-4 border-top">
                                <button type="submit" class="btn btn-primary"
                                    data-bs-toggle="tooltip"
                                    data-bs-title="Simpan perubahan kebijakan penyimpanan ini (memerlukan Sudo Mode)"
                                    wire:loading.attr="disabled"
                                    wire:target="requestSaveSettings, saveSettings">
                                    <span wire:loading.remove wire:target="requestSaveSettings, saveSettings"><em class="icon ni ni-save me-1"></em><span>Simpan Pengaturan</span></span>
                                    <span wire:loading wire:target="requestSaveSettings, saveSettings" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                        <span>Menyimpan...</span>
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @endif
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
                                Tindakan ini mengubah kebijakan atau secret koneksi Cloud Storage. Masukkan password akun Anda untuk mengaktifkan Sudo Mode selama 10 menit.
                            </p>
                            <div class="form-group mb-0">
                                <label class="form-label" for="providerSettingsSudoPassword">Password Akun <span class="text-danger">*</span></label>
                                <input type="password"
                                    id="providerSettingsSudoPassword"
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
