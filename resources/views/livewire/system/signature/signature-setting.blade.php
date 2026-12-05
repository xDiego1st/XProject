<div class="container-fluid smc-shell sig-studio-shell" wire:init="loadDataInit">
    <div class="nk-content-inner">
        <div class="nk-content-body">
            <!-- 1. EXECUTIVE HEADER -->
            <x-custom.table.executive-header
                theme="amber"
                statusLabel="Otentikasi Dokumen"
                title="Pengaturan Tanda Tangan Elektronik (TTD)"
                badge="KEAMANAN DOKUMEN & TTD ELEKTRONIK"
                icon="ni-pen2"
                tooltip="Tempat membuat atau mengunggah tanda tangan digital resmi Anda agar siap digunakan pada dokumen elektronik dengan aman."
                description="Kelola tanda tangan digital resmi Anda melalui goresan langsung pada canvas presisi tinggi atau unggah berkas raster PNG/WEBP yang tersimpan aman di penyimpanan privat.">
                <x-slot:actions>
                    <x-custom.badge.live-status
                        :status="$hasSignature ? 'success' : 'warning'"
                        theme="light"
                        :label="$hasSignature ? 'Tanda Tangan Aktif' : 'Belum Memiliki Tanda Tangan'"
                        :icon="$hasSignature ? 'ni-check-circle' : 'ni-alert-circle'"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        :data-bs-title="$hasSignature
                            ? 'Tanda tangan Anda sudah tersimpan aman dan siap ditempelkan pada dokumen resmi'
                            : 'Anda belum menyimpan tanda tangan digital, silakan buat di canvas atau unggah gambar'" />
                </x-slot:actions>
            </x-custom.table.executive-header>

            @if (! $readyToLoad)
                <x-custom.shimmer.cards-grid :count="2" class="mt-1" />
            @else
            <div class="row g-4 mt-1">
                <!-- KOLOM UTAMA (KIRI): STUDIO INPUT TTD (CANVAS & UPLOAD) -->
                <div class="col-12 col-xl-8 order-2 order-xl-1">
                    <div class="smc-card">
                        <div class="card-inner border-bottom smc-hero-divider py-3 px-4">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div>
                                    <h5 class="smc-section-title">
                                        <span class="smc-section-icon"><em class="icon ni ni-pen2"></em></span>
                                        <span>Studio Pembuatan Tanda Tangan</span>
                                        <x-custom.tooltip-hint text="Anda dapat menandatangani langsung menggunakan mouse/layar sentuh di kanvas atau mengunggah file gambar tanda tangan berlatar transparan." />
                                    </h5>
                                    <p class="text-soft fs-12px mb-0 mt-1">Pilih metode gores langsung di canvas digital atau unggah berkas gambar PNG/WEBP transparan.</p>
                                </div>
                                <span class="badge badge-soft-indigo rounded-pill px-2.5 py-1 fs-11px"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    data-bs-title="Berkas tanda tangan disimpan di ruang penyimpanan tertutup yang tidak dapat dibuka sembarang orang lewat tautan bebas">
                                    <em class="icon ni ni-lock-alt me-1"></em>Private Storage
                                </span>
                            </div>
                        </div>

                        <div class="card-inner p-3 p-md-4">
                            <!-- NAV TABS (Unified Tab-Pill Standard) -->
                            <x-custom.tabs.scrollable-nav id="signatureInputTabs" variant="flanked" :wrap-card="false" wrapper-class="mb-4">
                                <x-custom.tabs.tab-pill
                                    wire:click.prevent="setTab('canvas')"
                                    wireTarget="setTab('canvas')"
                                    :active="$activeTab === 'canvas'"
                                    theme="primary"
                                    icon="ni-pen2"
                                    title="Coret TTD Langsung (Canvas)"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="bottom"
                                    data-bs-title="Gambar tanda tangan Anda secara langsung memakai mouse, touchpad, atau jari di layar sentuh" />
                                <x-custom.tabs.tab-pill
                                    wire:click.prevent="setTab('upload')"
                                    wireTarget="setTab('upload')"
                                    :active="$activeTab === 'upload'"
                                    theme="cyan"
                                    icon-color="text-info"
                                    icon="ni-upload-cloud"
                                    title="Unggah Berkas Gambar"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="bottom"
                                    data-bs-title="Pilih file gambar tanda tangan berformat PNG transparan atau WEBP dari perangkat Anda" />
                            </x-custom.tabs.scrollable-nav>

                            <div wire:loading.delay.shortest wire:target="setTab" style="display: none;" class="table-micro-progress mb-3"></div>

                            <!-- TAB 1: CANVAS TTD LANGSUNG (Persisted across tab switches, DPR-exact) -->
                            <div x-show="$wire.activeTab === 'canvas'"
                                 x-data="signaturePad()"
                                 x-init="init()"
                                 x-cloak>

                                <!-- TOOLBAR KONTROL PENA (Mobile-Friendly Wrap) -->
                                <div class="sig-toolbar mb-3">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <!-- Pilihan Warna Tinta -->
                                        <div class="sig-tool-group" role="group" aria-label="Warna Tinta">
                                            <button type="button" class="sig-tool-btn"
                                                    :class="color === '#0f172a' ? 'is-active' : ''"
                                                    @click="setColor('#0f172a')"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-placement="top"
                                                    data-bs-title="Gunakan warna tinta hitam pekat standar dokumen resmi">
                                                <span class="sig-color-dot" style="background: #0f172a;"></span>
                                                <span>Hitam</span>
                                            </button>
                                            <button type="button" class="sig-tool-btn"
                                                    :class="color === '#0033aa' ? 'is-active' : ''"
                                                    @click="setColor('#0033aa')"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-placement="top"
                                                    data-bs-title="Gunakan warna tinta biru pulpen basah untuk membedakan naskah asli">
                                                <span class="sig-color-dot" style="background: #0033aa;"></span>
                                                <span>Biru Resmi</span>
                                            </button>
                                            <button type="button" class="sig-tool-btn"
                                                    :class="color === '#065f46' ? 'is-active' : ''"
                                                    @click="setColor('#065f46')"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-placement="top"
                                                    data-bs-title="Gunakan warna tinta hijau gelap khusus">
                                                <span class="sig-color-dot" style="background: #065f46;"></span>
                                                <span>Hijau</span>
                                            </button>
                                        </div>

                                        <!-- Pilihan Ketebalan -->
                                        <div class="sig-tool-group" role="group" aria-label="Ketebalan Garis">
                                            <button type="button" class="sig-tool-btn"
                                                    :class="lineWidth === 2 ? 'is-active' : ''"
                                                    @click="lineWidth = 2"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-placement="top"
                                                    data-bs-title="Goresan ujung pena tipis untuk tanda tangan berukuran kecil atau rapat">
                                                Halus
                                            </button>
                                            <button type="button" class="sig-tool-btn"
                                                    :class="lineWidth === 3 ? 'is-active' : ''"
                                                    @click="lineWidth = 3"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-placement="top"
                                                    data-bs-title="Ketebalan ujung pena normal yang paling pas untuk sebagian besar dokumen">
                                                Sedang
                                            </button>
                                            <button type="button" class="sig-tool-btn"
                                                    :class="lineWidth === 4.5 ? 'is-active' : ''"
                                                    @click="lineWidth = 4.5"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-placement="top"
                                                    data-bs-title="Goresan ujung pena tegas agar tanda tangan tetap tampak jelas saat dicetak kecil">
                                                Tebal
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Undo & Reset -->
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="d-inline-flex"
                                            data-bs-toggle="tooltip"
                                            data-bs-placement="top"
                                            data-bs-title="Hapus satu tarikan garis terakhir jika terjadi salah coret">
                                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold"
                                                    @click="undo()" :disabled="!hasStrokes">
                                                <em class="icon ni ni-undo me-1"></em>Undo
                                            </button>
                                        </span>
                                        <span class="d-inline-flex"
                                            data-bs-toggle="tooltip"
                                            data-bs-placement="top"
                                            data-bs-title="Bersihkan seluruh papan gambar untuk mengulang tanda tangan dari awal">
                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold"
                                                    @click="clear()" :disabled="!hasStrokes">
                                                <em class="icon ni ni-reload me-1"></em>Reset
                                            </button>
                                        </span>
                                    </div>
                                </div>

                                <!-- CANVAS WRAPPER (wire:ignore prevents Livewire morphing from wiping/resizing canvas!) -->
                                <div wire:ignore class="sig-canvas-stage position-relative rounded-4 overflow-hidden mb-3">
                                    <canvas x-ref="sigCanvas"
                                            class="sig-canvas-el"
                                            @pointerdown="startDrawing($event)"
                                            @pointermove="draw($event)"
                                            @pointerup="stopDrawing($event)"
                                            @pointercancel="stopDrawing($event)"></canvas>

                                    <!-- Watermark garis panduan -->
                                    <div class="sig-canvas-guide" aria-hidden="true">
                                        <div class="sig-canvas-baseline"></div>
                                        <span>Goreskan tanda tangan di atas garis ini (latar belakang otomatis transparan)</span>
                                    </div>
                                </div>

                                @error('canvasData')
                                    <div class="alert alert-danger py-2 px-3 small rounded-3 mb-3">
                                        <em class="icon ni ni-alert-circle me-1"></em> {{ $message }}
                                    </div>
                                @enderror

                                <!-- LIVE PREVIEW AREA -->
                                <div x-show="hasStrokes" class="sig-preview-panel rounded-4 p-3 mb-3" x-transition>
                                    <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom smc-hero-divider flex-wrap gap-2">
                                        <span class="fw-bold fs-13px d-inline-flex align-items-center gap-1.5">
                                            <em class="icon ni ni-eye text-primary"></em>
                                            <span>Pratinjau Hasil Pemangkasan Otomatis</span>
                                            <x-custom.tooltip-hint text="Sistem otomatis memotong ruang kosong di sekeliling goresan tanda tangan supaya ukurannya rapi ketika ditempel ke surat." />
                                        </span>
                                        <span class="badge badge-soft-emerald rounded-pill px-2.5 py-1 fs-11px">
                                            <em class="icon ni ni-check-circle me-1"></em>Siap Disimpan
                                        </span>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-sm-6 text-center">
                                            <div class="sig-preview-box sig-preview-box--paper p-3 rounded-3 border"
                                                data-bs-toggle="tooltip"
                                                data-bs-placement="top"
                                                data-bs-title="Gambaran tampilan tanda tangan ketika ditempel di atas lembar dokumen putih">
                                                <div class="fs-11px text-muted mb-2 fw-semibold">Simulasi di Kertas Dokumen</div>
                                                <img :src="previewUrl" alt="Live Preview Putih" class="img-fluid" style="max-height: 78px; object-fit: contain;">
                                            </div>
                                        </div>
                                        <div class="col-sm-6 text-center">
                                            <div class="sig-preview-box sig-preview-box--checker p-3 rounded-3 border"
                                                data-bs-toggle="tooltip"
                                                data-bs-placement="top"
                                                data-bs-title="Kotak-kotak abu menandakan latar belakang tanda tangan benar-benar tembus pandang (transparan)">
                                                <div class="fs-11px text-muted mb-2 fw-semibold">Transparansi Alpha (PNG)</div>
                                                <img :src="previewUrl" alt="Live Preview Transparan" class="img-fluid" style="max-height: 78px; object-fit: contain;">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- TOMBOL AKSI CANVAS -->
                                <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 pt-2 border-top smc-hero-divider">
                                    <span class="text-soft fs-12px">
                                        <em class="icon ni ni-shield-check text-success me-1"></em>
                                        Coretan dipangkas rapi otomatis &amp; tidak hilang saat berpindah tab.
                                    </span>
                                    <span class="d-inline-flex flex-shrink-0"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="top"
                                        data-bs-title="Simpan hasil goresan tanda tangan di kanvas ini ke penyimpanan aman akun Anda">
                                        <button type="button" class="btn btn-primary rounded-pill px-4 fw-bold w-100"
                                                :disabled="!hasStrokes || isSaving"
                                                @click="saveSignature()">
                                            <span x-show="!isSaving"><em class="icon ni ni-check-circle me-1"></em>Simpan TTD Canvas</span>
                                            <span x-show="isSaving" style="display: none;"><span class="spinner-border spinner-border-sm me-1" role="status"></span>Menyimpan...</span>
                                        </button>
                                    </span>
                                </div>
                            </div>

                            <!-- TAB 2: UPLOAD BERKAS TTD -->
                            <div x-show="$wire.activeTab === 'upload'" x-cloak>
                                <form wire:submit="uploadSignature">
                                    <div class="sig-upload-box p-4 rounded-4 text-center mb-3">
                                        <div class="iw-dropzone-icon mb-3 mx-auto" style="width: 56px; height: 56px; font-size: 1.65rem;">
                                            <em class="icon ni ni-upload-cloud"></em>
                                        </div>
                                        <h6 class="fw-bold mb-1 fs-15px d-inline-flex align-items-center gap-1.5">
                                            <span>{{ $hasSignature ? 'Ganti dengan Unggah Berkas TTD Baru' : 'Unggah Berkas Tanda Tangan Digital' }}</span>
                                            <x-custom.tooltip-hint text="Sebaiknya gunakan gambar PNG tanpa latar putih (transparan) agar tidak menutupi teks dokumen di bawahnya." />
                                        </h6>
                                        <p class="text-soft fs-12px mb-3">
                                            Format didukung: <strong>PNG transparan</strong> atau <strong>WEBP</strong> tervalidasi · Maksimal <strong>1 MB</strong>.
                                        </p>

                                        <div class="mx-auto" style="max-width: 420px;">
                                            <input type="file"
                                                   class="form-control form-control-sm @error('signatureFile') is-invalid @enderror"
                                                   wire:model="signatureFile"
                                                   accept=".png,.webp,image/png,image/webp"
                                                   data-bs-toggle="tooltip"
                                                   data-bs-placement="top"
                                                   data-bs-title="Pilih file gambar tanda tangan berformat PNG atau WEBP maksimal 1 MB">
                                            @error('signatureFile')
                                                <div class="invalid-feedback text-start">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div wire:loading wire:target="signatureFile" style="display: none;" class="text-primary small mt-3 fw-semibold">
                                            <span class="spinner-border spinner-border-sm me-1" role="status"></span>Memproses pratinjau berkas gambar...
                                        </div>
                                    </div>

                                    @if ($signatureFile)
                                        <div class="sig-preview-panel p-3 rounded-4 mb-3">
                                            <div class="fs-12px fw-bold mb-2">Pratinjau Berkas Unggahan:</div>
                                            <div class="sig-preview-box sig-preview-box--checker text-center p-3 rounded-3 border">
                                                <img src="{{ $signatureFile->temporaryUrl() }}" alt="Preview File" class="img-fluid" style="max-height: 120px; object-fit: contain;">
                                            </div>
                                        </div>
                                    @endif

                                    <div class="d-flex justify-content-end pt-2 border-top smc-hero-divider">
                                        <span class="d-inline-flex"
                                            data-bs-toggle="tooltip"
                                            data-bs-placement="top"
                                            data-bs-title="Unggah dan simpan file gambar terpilih sebagai tanda tangan aktif Anda">
                                            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold"
                                                    wire:loading.attr="disabled"
                                                    wire:target="uploadSignature,signatureFile"
                                                    @if (!$signatureFile) disabled @endif>
                                                <span wire:loading.remove wire:target="uploadSignature">
                                                    <em class="icon ni ni-upload-cloud me-1"></em>Unggah &amp; Simpan Tanda Tangan
                                                </span>
                                                <span wire:loading wire:target="uploadSignature" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Mengunggah...
                                                </span>
                                            </button>
                                        </span>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KOLOM KANAN: TTD AKTIF, STANDAR KEAMANAN & IAM ROLE -->
                <div class="col-12 col-xl-4 order-1 order-xl-2 d-flex flex-column gap-4">
                    <!-- CARD TTD AKTIF SAYA -->
                    <div class="smc-card">
                        <div class="card-inner border-bottom smc-hero-divider py-3 px-4">
                            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                <div>
                                    <h6 class="fw-bold mb-0 fs-14px d-inline-flex align-items-center gap-1.5">
                                        <span>Tanda Tangan Aktif</span>
                                        <x-custom.tooltip-hint text="Pratinjau tanda tangan digital Anda yang saat ini tersimpan dan siap dipakai pada dokumen." />
                                    </h6>
                                    <span class="text-soft fs-12px d-block">
                                        <strong>{{ $user->name }}</strong> · {{ $user->roles->first()?->name ?? 'Staf' }}
                                    </span>
                                </div>
                                @if ($hasSignature)
                                    <span class="badge badge-soft-emerald rounded-pill px-2.5 py-1 fs-10px">Aktif</span>
                                @endif
                            </div>
                        </div>
                        <div class="card-inner p-3 p-md-4">
                            <div class="sig-preview-box sig-preview-box--checker text-center p-4 rounded-4 border">
                                @if ($hasSignature)
                                    <div class="d-inline-block p-3 bg-white rounded-3 shadow-sm border">
                                        <img src="{{ route('admin.signature.preview', ['userId' => $user->id]) }}?t={{ time() }}"
                                             alt="Preview Tanda Tangan Aktif"
                                             class="img-fluid"
                                             style="max-height: 110px; max-width: 240px; object-fit: contain;">
                                    </div>
                                    <div class="mt-3">
                                        <span class="badge badge-soft-emerald rounded-pill px-3 py-1 fs-11px">
                                            <em class="icon ni ni-check-circle me-1"></em>Terverifikasi · {{ $signatureUpdatedAt ?? 'Sistem' }}
                                        </span>
                                    </div>
                                @else
                                    <div class="py-2">
                                        <div class="sig-empty-icon mx-auto mb-2">
                                            <em class="icon ni ni-pen2"></em>
                                        </div>
                                        <h6 class="fw-bold mb-1 fs-14px">Belum Ada TTD Tersimpan</h6>
                                        <p class="text-soft fs-12px mb-0">Goreskan TTD pada canvas atau unggah gambar PNG/WEBP.</p>
                                    </div>
                                @endif
                            </div>

                            @if ($hasSignature)
                                <div class="d-flex align-items-center gap-2 mt-3">
                                    <a href="{{ route('admin.signature.preview', ['userId' => $user->id]) }}" target="_blank"
                                       class="btn btn-sm btn-outline-secondary rounded-pill flex-grow-1 fw-semibold"
                                       data-bs-toggle="tooltip"
                                       data-bs-placement="top"
                                       data-bs-title="Buka gambar tanda tangan ukuran penuh di tab baru">
                                        <em class="icon ni ni-external me-1"></em>Buka Asli
                                    </a>
                                    <button type="button"
                                        class="btn btn-sm btn-outline-danger rounded-pill flex-grow-1 fw-semibold"
                                        wire:confirm="Apakah Anda yakin ingin menghapus tanda tangan ini?"
                                        wire:click="deleteSignature"
                                        wire:loading.attr="disabled"
                                        wire:target="deleteSignature"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="top"
                                        data-bs-title="Hapus tanda tangan Anda saat ini dari penyimpanan sistem">
                                        <span wire:loading.remove wire:target="deleteSignature">
                                            <em class="icon ni ni-trash me-1"></em>Hapus TTD
                                        </span>
                                        <span wire:loading wire:target="deleteSignature" style="display: none;">
                                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menghapus...
                                        </span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- CARD PRIVASI & KEAMANAN SISTEM -->
                    <div class="smc-card">
                        <div class="card-inner p-4">
                            <h6 class="fw-bold mb-3 d-flex align-items-center gap-2 fs-14px">
                                <em class="icon ni ni-shield-check text-success fs-5"></em>
                                <span>Standar Keamanan TTD</span>
                                <x-custom.tooltip-hint text="Empat perlindungan otomatis agar tanda tangan Anda tidak dapat disalahgunakan oleh pihak luar." />
                            </h6>
                            <ul class="list-unstyled mb-0 d-flex flex-column gap-2.5 fs-12px text-soft">
                                <li class="d-flex align-items-start gap-2">
                                    <em class="icon ni ni-check-circle-fill text-success mt-0.5 flex-shrink-0"></em>
                                    <span><strong>Penyimpanan Privat:</strong> Berkas tersimpan di <code>private/signatures/</code> tanpa URL publik langsung.</span>
                                </li>
                                <li class="d-flex align-items-start gap-2">
                                    <em class="icon ni ni-check-circle-fill text-success mt-0.5 flex-shrink-0"></em>
                                    <span><strong>Otorisasi Ketat:</strong> Pratinjau hanya dapat diakses pemilik akun &amp; admin terotorisasi.</span>
                                </li>
                                <li class="d-flex align-items-start gap-2">
                                    <em class="icon ni ni-check-circle-fill text-success mt-0.5 flex-shrink-0"></em>
                                    <span><strong>Auto-Trimming Presisi:</strong> Tepian kosong dipangkas otomatis agar pas saat ditempel pada dokumen.</span>
                                </li>
                                <li class="d-flex align-items-start gap-2">
                                    <em class="icon ni ni-check-circle-fill text-success mt-0.5 flex-shrink-0"></em>
                                    <span><strong>Audit Log:</strong> Setiap perubahan tanda tangan dicatat otomatis pada log sistem.</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- CARD KHUSUS SUPER-ADMIN: PENGATURAN ROLE TTD -->
                    @if ($isSuperAdmin)
                        <div class="smc-card">
                            <div class="card-inner p-4">
                                <div class="mb-2">
                                    <span class="badge badge-soft-rose rounded-pill px-2.5 py-1 fs-10px">
                                        <em class="icon ni ni-shield-star me-1"></em>IAM CENTER
                                    </span>
                                </div>
                                <h6 class="fw-bold mb-1 fs-14px d-inline-flex align-items-center gap-1.5">
                                    <span>Pengaturan Izin Role TTD</span>
                                    <x-custom.tooltip-hint text="Atur kelompok peran pengguna mana saja yang diizinkan membuat dan memakai fitur tanda tangan elektronik." />
                                </h6>
                                <p class="text-soft fs-12px mb-3">Tentukan role pengguna yang diizinkan memiliki dan menggunakan tanda tangan elektronik.</p>

                                <form wire:submit="saveAllowedRoles">
                                    <div class="mb-3 d-flex flex-column gap-2">
                                        @foreach ($availableRoles as $rName)
                                            <div class="smc-env-item d-flex align-items-center justify-content-between py-2 px-3">
                                                <label class="form-check-label fw-semibold fs-13px mb-0 cursor-pointer d-flex align-items-center gap-1.5" for="role_switch_{{ $rName }}">
                                                    <span>{{ $rName }}</span>
                                                    @if ($rName === 'SUPER-ADMIN')
                                                        <span class="badge badge-soft-indigo rounded-pill fs-10px">Wajib Aktif</span>
                                                    @endif
                                                </label>
                                                @if ($rName === 'SUPER-ADMIN')
                                                    <span class="d-inline-flex"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-placement="left"
                                                        data-bs-title="Peran pengelola utama selalu memiliki izin tanda tangan secara bawaan">
                                                        <span class="form-check form-switch mb-0">
                                                            <input class="form-check-input"
                                                                   type="checkbox"
                                                                   id="role_switch_{{ $rName }}"
                                                                   value="{{ $rName }}"
                                                                   disabled
                                                                   checked>
                                                        </span>
                                                    </span>
                                                @else
                                                    <div class="form-check form-switch mb-0">
                                                        <input class="form-check-input cursor-pointer"
                                                               type="checkbox"
                                                               id="role_switch_{{ $rName }}"
                                                               value="{{ $rName }}"
                                                               wire:model="allowedRoles"
                                                               data-bs-toggle="tooltip"
                                                               data-bs-placement="left"
                                                               data-bs-title="Izinkan atau batasi pengguna dengan peran {{ $rName }} untuk memakai fitur tanda tangan elektronik">
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>

                                    <button type="submit"
                                        class="btn btn-sm btn-danger w-100 rounded-pill fw-bold"
                                        wire:loading.attr="disabled"
                                        wire:target="saveAllowedRoles"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="top"
                                        data-bs-title="Simpan daftar peran pengguna yang diizinkan memakai tanda tangan elektronik">
                                        <span wire:loading.remove wire:target="saveAllowedRoles">
                                            <em class="icon ni ni-save me-1"></em>Simpan Izin Role TTD
                                        </span>
                                        <span wire:loading wire:target="saveAllowedRoles" style="display: none;">
                                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menyimpan...
                                        </span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>

    <style>
        .sig-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.65rem;
            padding: 0.65rem 0.85rem;
            border-radius: 14px;
            background: var(--smc-surface-subtle, #f8fafc);
            border: 1px solid var(--smc-border, #e2e8f0);
        }
        .sig-tool-group {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px;
            border-radius: 10px;
            background: var(--smc-surface, #ffffff);
            border: 1px solid var(--smc-border, #e2e8f0);
        }
        .sig-tool-btn {
            border: none;
            background: transparent;
            color: var(--smc-text-muted, #475569);
            font-size: 12px;
            font-weight: 600;
            padding: 5px 10px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            transition: all 0.16s ease;
        }
        .sig-tool-btn:hover {
            color: var(--smc-text, #0f172a);
            background: var(--smc-surface-subtle, #f1f5f9);
        }
        .sig-tool-btn.is-active {
            background: #4f46e5;
            color: #ffffff !important;
            box-shadow: 0 2px 6px rgba(79, 70, 229, 0.28);
        }
        .sig-color-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            border: 1.5px solid rgba(255, 255, 255, 0.75);
        }
        .sig-canvas-stage {
            height: 260px;
            background-color: #ffffff;
            background-image: radial-gradient(#cbd5e1 1px, transparent 1px);
            background-size: 18px 18px;
            border: 2px dashed #cbd5e1;
            touch-action: none;
            user-select: none;
            -webkit-user-select: none;
            cursor: crosshair;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .sig-canvas-stage:hover,
        .sig-canvas-stage:focus-within {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.12);
        }
        .sig-canvas-el {
            width: 100%;
            height: 100%;
            display: block;
            touch-action: none;
        }
        .sig-canvas-guide {
            position: absolute;
            left: 1.5rem;
            right: 1.5rem;
            bottom: 0.95rem;
            text-align: center;
            pointer-events: none;
            user-select: none;
        }
        .sig-canvas-baseline {
            border-bottom: 1.5px dashed #94a3b8;
            opacity: 0.65;
            margin-bottom: 4px;
        }
        .sig-canvas-guide span {
            font-size: 11px;
            color: #64748b;
        }
        .sig-preview-panel {
            background: var(--smc-surface-subtle, #f8fafc);
            border: 1px solid var(--smc-border, #e2e8f0);
        }
        .sig-preview-box--paper {
            background: #ffffff;
        }
        .sig-preview-box--checker {
            background: repeating-conic-gradient(#e2e8f0 0% 25%, #ffffff 0% 50%) 50% / 14px 14px;
        }
        .sig-upload-box {
            background: var(--smc-surface-subtle, #f8fafc);
            border: 2px dashed var(--smc-border, #cbd5e1);
        }
        .sig-empty-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            background: rgba(79, 70, 229, 0.12);
            color: #4f46e5;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        .dark-mode .sig-canvas-stage,
        [data-theme="dark"] .sig-canvas-stage,
        [data-bs-theme="dark"] .sig-canvas-stage,
        html.dark-mode .sig-canvas-stage,
        body.dark-mode .sig-canvas-stage {
            border-color: #334155 !important;
        }
        .dark-mode .sig-preview-box--checker,
        [data-theme="dark"] .sig-preview-box--checker,
        [data-bs-theme="dark"] .sig-preview-box--checker,
        html.dark-mode .sig-preview-box--checker,
        body.dark-mode .sig-preview-box--checker {
            background: repeating-conic-gradient(#1e293b 0% 25%, #141c26 0% 50%) 50% / 14px 14px !important;
            border-color: #25364c !important;
        }
        @media (max-width: 575.98px) {
            .sig-canvas-stage {
                height: 220px;
            }
        }
    </style>
</div>

<script @nonce>
function signaturePad() {
    return {
        canvas: null,
        ctx: null,
        resizeObserver: null,
        isDrawing: false,
        activePointerId: null,
        logicalW: 0,
        logicalH: 0,
        color: '#0f172a',
        lineWidth: 3,
        strokes: [],
        currentStroke: [],
        hasStrokes: false,
        previewUrl: null,
        isSaving: false,

        setColor(newColor) {
            this.color = newColor;
        },

        init() {
            this.$nextTick(() => {
                this.canvas = this.$refs.sigCanvas;
                if (!this.canvas) return;
                this.ctx = this.canvas.getContext('2d', { willReadFrequently: true });
                this.syncCanvasSize();

                // Re-sync cleanly whenever container resizes or tab becomes visible again
                if (typeof ResizeObserver !== 'undefined') {
                    this.resizeObserver = new ResizeObserver(() => {
                        this.syncCanvasSize();
                    });
                    this.resizeObserver.observe(this.canvas.parentElement || this.canvas);
                } else {
                    window.addEventListener('resize', () => this.syncCanvasSize());
                }

                this.$watch('$wire.activeTab', (tab) => {
                    if (tab === 'canvas') {
                        requestAnimationFrame(() => {
                            this.syncCanvasSize();
                        });
                    }
                });
            });
        },

        syncCanvasSize() {
            if (!this.canvas || !this.ctx) return;
            const rect = this.canvas.getBoundingClientRect();
            if (rect.width < 20 || rect.height < 20) return;

            const dpr = Math.max(1, window.devicePixelRatio || 1);
            const targetW = Math.round(rect.width * dpr);
            const targetH = Math.round(rect.height * dpr);

            if (this.canvas.width !== targetW || this.canvas.height !== targetH || this.logicalW !== rect.width || this.logicalH !== rect.height) {
                this.logicalW = rect.width;
                this.logicalH = rect.height;
                this.canvas.width = targetW;
                this.canvas.height = targetH;
                this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                this.ctx.lineCap = 'round';
                this.ctx.lineJoin = 'round';
                this.redrawAll();
            }
        },

        getPoint(e) {
            const rect = this.canvas.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            return {
                x,
                y,
                nx: rect.width > 0 ? x / rect.width : 0,
                ny: rect.height > 0 ? y / rect.height : 0,
            };
        },

        startDrawing(e) {
            if (!this.canvas || !this.ctx) return;
            if (e.button !== undefined && e.button !== 0 && e.pointerType === 'mouse') return;
            e.preventDefault();

            this.syncCanvasSize();
            this.isDrawing = true;
            this.activePointerId = e.pointerId ?? null;
            if (this.activePointerId !== null && this.canvas.setPointerCapture) {
                try { this.canvas.setPointerCapture(this.activePointerId); } catch (_) {}
            }

            const pt = this.getPoint(e);
            this.currentStroke = [{ nx: pt.nx, ny: pt.ny }];
            this.hasStrokes = true;

            this.ctx.beginPath();
            this.ctx.arc(pt.x, pt.y, this.lineWidth / 2, 0, Math.PI * 2);
            this.ctx.fillStyle = this.color;
            this.ctx.fill();
        },

        draw(e) {
            if (!this.isDrawing || !this.canvas || !this.ctx) return;
            if (this.activePointerId !== null && e.pointerId !== undefined && e.pointerId !== this.activePointerId) return;
            e.preventDefault();

            const pt = this.getPoint(e);
            const prevNorm = this.currentStroke[this.currentStroke.length - 1];
            const prevX = prevNorm.nx * this.logicalW;
            const prevY = prevNorm.ny * this.logicalH;

            this.ctx.beginPath();
            this.ctx.moveTo(prevX, prevY);
            this.ctx.lineTo(pt.x, pt.y);
            this.ctx.strokeStyle = this.color;
            this.ctx.lineWidth = this.lineWidth;
            this.ctx.lineCap = 'round';
            this.ctx.lineJoin = 'round';
            this.ctx.stroke();

            this.currentStroke.push({ nx: pt.nx, ny: pt.ny });
        },

        stopDrawing(e) {
            if (!this.isDrawing) return;
            if (this.activePointerId !== null && e && e.pointerId !== undefined && e.pointerId !== this.activePointerId) return;

            this.isDrawing = false;
            if (this.activePointerId !== null && this.canvas && this.canvas.releasePointerCapture) {
                try { this.canvas.releasePointerCapture(this.activePointerId); } catch (_) {}
            }
            this.activePointerId = null;

            if (this.currentStroke.length > 0) {
                this.strokes.push({
                    points: this.currentStroke,
                    color: this.color,
                    lineWidth: this.lineWidth,
                });
                this.currentStroke = [];
            }

            this.hasStrokes = this.strokes.length > 0;
            this.updatePreview();
        },

        redrawAll() {
            if (!this.ctx || !this.logicalW || !this.logicalH) return;
            this.ctx.clearRect(0, 0, this.logicalW, this.logicalH);

            this.strokes.forEach((stroke) => {
                if (!stroke.points || stroke.points.length === 0) return;
                this.ctx.strokeStyle = stroke.color;
                this.ctx.fillStyle = stroke.color;
                this.ctx.lineWidth = stroke.lineWidth;
                this.ctx.lineCap = 'round';
                this.ctx.lineJoin = 'round';

                if (stroke.points.length === 1) {
                    const p = stroke.points[0];
                    this.ctx.beginPath();
                    this.ctx.arc(p.nx * this.logicalW, p.ny * this.logicalH, stroke.lineWidth / 2, 0, Math.PI * 2);
                    this.ctx.fill();
                    return;
                }

                this.ctx.beginPath();
                const first = stroke.points[0];
                this.ctx.moveTo(first.nx * this.logicalW, first.ny * this.logicalH);
                for (let i = 1; i < stroke.points.length; i++) {
                    const prev = stroke.points[i - 1];
                    const curr = stroke.points[i];
                    const midX = ((prev.nx + curr.nx) / 2) * this.logicalW;
                    const midY = ((prev.ny + curr.ny) / 2) * this.logicalH;
                    this.ctx.quadraticCurveTo(prev.nx * this.logicalW, prev.ny * this.logicalH, midX, midY);
                }
                const last = stroke.points[stroke.points.length - 1];
                this.ctx.lineTo(last.nx * this.logicalW, last.ny * this.logicalH);
                this.ctx.stroke();
            });
        },

        clear() {
            if (this.ctx && this.logicalW && this.logicalH) {
                this.ctx.clearRect(0, 0, this.logicalW, this.logicalH);
            }
            this.strokes = [];
            this.currentStroke = [];
            this.hasStrokes = false;
            this.previewUrl = null;
        },

        undo() {
            if (this.strokes.length === 0) return;
            this.strokes.pop();
            this.hasStrokes = this.strokes.length > 0;
            this.redrawAll();
            this.updatePreview();
        },

        updatePreview() {
            if (!this.hasStrokes || !this.canvas || this.canvas.width === 0) {
                this.previewUrl = null;
                return;
            }
            this.previewUrl = this.getTrimmedDataUrl();
        },

        getTrimmedDataUrl() {
            const w = this.canvas.width;
            const h = this.canvas.height;
            const imgData = this.ctx.getImageData(0, 0, w, h);
            const data = imgData.data;

            let minX = w, minY = h, maxX = 0, maxY = 0;
            let found = false;

            for (let y = 0; y < h; y++) {
                for (let x = 0; x < w; x++) {
                    const alpha = data[(y * w + x) * 4 + 3];
                    if (alpha > 10) {
                        if (x < minX) minX = x;
                        if (x > maxX) maxX = x;
                        if (y < minY) minY = y;
                        if (y > maxY) maxY = y;
                        found = true;
                    }
                }
            }

            if (!found) return this.canvas.toDataURL('image/png');

            const dpr = Math.max(1, window.devicePixelRatio || 1);
            const pad = Math.round(16 * dpr);
            minX = Math.max(0, minX - pad);
            minY = Math.max(0, minY - pad);
            maxX = Math.min(w, maxX + pad);
            maxY = Math.min(h, maxY + pad);

            const cropW = Math.max(1, maxX - minX);
            const cropH = Math.max(1, maxY - minY);

            const tempCanvas = document.createElement('canvas');
            tempCanvas.width = cropW;
            tempCanvas.height = cropH;
            const tempCtx = tempCanvas.getContext('2d');
            tempCtx.drawImage(this.canvas, minX, minY, cropW, cropH, 0, 0, cropW, cropH);

            return tempCanvas.toDataURL('image/png');
        },

        saveSignature() {
            if (!this.hasStrokes) {
                return;
            }
            this.isSaving = true;
            const dataUrl = this.getTrimmedDataUrl();
            @this.saveCanvasSignature(dataUrl).then(() => {
                this.isSaving = false;
                this.clear();
            }).catch(() => {
                this.isSaving = false;
            });
        }
    };
}
</script>
