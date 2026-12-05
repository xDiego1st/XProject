<div class="nk-content-body" wire:init="loadDataInit">
    <x-custom.table.executive-header
        theme="teal"
        title="Format Penomoran Surat"
        badge="FORMAT PENOMORAN RESMI"
        icon="ni-file-text"
        tooltip="Atur susunan nomor surat otomatis agar setiap dokumen resmi yang diterbitkan memiliki urutan rapi dan bebas nomor ganda."
        description="Konfigurasi pola nomor surat resmi, prefix instansi, format bulan romawi, dan reset counter penomoran otomatis.">
        @if ($canManage)
            <x-slot:actions>
                <x-custom.table.header-action-button
                    label="Tambah Format"
                    icon="ni-plus-circle"
                    tooltip="Buat pola penomoran dokumen resmi baru"
                    loading-label="Membuka..."
                    variant="primary"
                    wire-click="openCreateModal" />
            </x-slot:actions>
        @endif
    </x-custom.table.executive-header>

    @if (! $readyToLoad)
        <x-custom.shimmer.table :rows="6" :cols="7" />
    @else
    <!-- LIVE SIMULATOR & TOKEN CHEATSHEET -->
    <div class="card card-bordered border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-inner p-3 p-md-4">
            <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <div class="bg-primary-dim text-primary p-2 rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                        <em class="icon ni ni-cpu fs-5"></em>
                    </div>
                    <div>
                        <h6 class="mb-0 fw-bold fs-14px">Simulator Pola Penomoran</h6>
                        <small class="text-soft" style="font-size: 11.5px;">Uji coba pola token secara instan (read-only preview tanpa mengubah counter basis data)</small>
                    </div>
                </div>
                <x-custom.badge.live-status status="info" label="Live Interactive Engine" icon="ni-spark" />
            </div>

            <div class="row g-3">
                <div class="col-12 col-lg-7">
                    <div class="p-3 rounded-3 border lf-subpanel">
                        <label class="form-label fw-semibold small mb-1 d-inline-flex align-items-center gap-1" style="font-size: 12px;">
                            <span>Pola Format (Pattern Template):</span>
                            <x-custom.tooltip-hint text="Susunan kerangka nomor surat. Bagian di dalam kurung kurawal seperti {SEQ:3} atau {ROMAN_MONTH} akan diganti otomatis saat surat terbit." />
                        </label>
                        <input type="text"
                            class="form-control form-control-sm font-monospace fw-bold mb-2"
                            wire:model.live.debounce.150ms="simulatedPattern"
                            placeholder="{SEQ:3}/SK/{PREFIX}/{ROMAN_MONTH}/{TAHUN}">

                        <div class="row g-2 mb-2">
                            <div class="col-6 col-sm-4">
                                <label class="form-label text-soft small mb-0" style="font-size: 11px;">Kode Dokumen:</label>
                                <input type="text" class="form-control form-control-sm font-monospace text-uppercase" wire:model.live="simulatedCode" placeholder="SK">
                            </div>
                            <div class="col-6 col-sm-4">
                                <label class="form-label text-soft small mb-0" style="font-size: 11px;">Prefix / Instansi:</label>
                                <input type="text" class="form-control form-control-sm font-monospace" wire:model.live="simulatedPrefix" placeholder="INSTANSI">
                            </div>
                            <div class="col-12 col-sm-4">
                                <label class="form-label text-soft small mb-0" style="font-size: 11px;">Nomor Urut (Seq):</label>
                                <input type="number" class="form-control form-control-sm font-monospace" wire:model.live="simulatedSeq" min="1" max="99999">
                            </div>
                        </div>

                        <div class="p-2.5 rounded-2 bg-dark text-white font-monospace d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div>
                                <small class="text-white-50 d-block" style="font-size: 10px;">OUTPUT PREVIEW NOMOR RESMI:</small>
                                <span class="fs-5 fw-bold text-success">{{ $simulatedOutput }}</span>
                            </div>
                            <x-custom.badge.live-status theme="dark" status="success" label="Valid Template" icon="ni-check-circle" />
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="p-3 rounded-3 border lf-subpanel h-100">
                        <h6 class="fs-12px text-uppercase text-soft fw-bold mb-2 d-inline-flex align-items-center gap-1">
                            <span>Daftar Token yang Tersedia:</span>
                            <x-custom.tooltip-hint text="Arahkan kursor ke setiap label token untuk melihat contoh hasil angkanya pada nomor surat." />
                        </h6>
                        <div class="d-flex flex-wrap gap-1.5 mb-2">
                            <span class="badge bg-primary-dim text-primary border font-monospace px-2 py-1" data-bs-toggle="tooltip" data-bs-title="Nomor urut tanpa angka nol di depan (contoh: 1, 2, 15)">{SEQ}</span>
                            <span class="badge bg-primary-dim text-primary border font-monospace px-2 py-1" data-bs-toggle="tooltip" data-bs-title="Nomor urut 3 digit dengan nol di depan (contoh: 001, 012)">{SEQ:3}</span>
                            <span class="badge bg-primary-dim text-primary border font-monospace px-2 py-1" data-bs-toggle="tooltip" data-bs-title="Nomor urut 4 digit dengan nol di depan (contoh: 0001, 0045)">{SEQ:4}</span>
                            <span class="badge bg-primary-dim text-primary border font-monospace px-2 py-1" data-bs-toggle="tooltip" data-bs-title="Kode singkatan jenis dokumen (contoh: SK, UND, ST)">{DOC}</span>
                            <span class="badge bg-primary-dim text-primary border font-monospace px-2 py-1" data-bs-toggle="tooltip" data-bs-title="Kode unit atau instansi penerbit surat">{PREFIX}</span>
                            <span class="badge bg-primary-dim text-primary border font-monospace px-2 py-1" data-bs-toggle="tooltip" data-bs-title="Angka bulan Romawi otomatis (I sampai XII)">{ROMAN_MONTH}</span>
                            <span class="badge bg-primary-dim text-primary border font-monospace px-2 py-1" data-bs-toggle="tooltip" data-bs-title="Angka bulan 2 digit (01 sampai 12)">{MONTH}</span>
                            <span class="badge bg-primary-dim text-primary border font-monospace px-2 py-1" data-bs-toggle="tooltip" data-bs-title="Tahun berjalan 4 digit (contoh: 2026)">{TAHUN}</span>
                            <span class="badge bg-primary-dim text-primary border font-monospace px-2 py-1" data-bs-toggle="tooltip" data-bs-title="Tahun berjalan 2 digit terakhir (contoh: 26)">{YY}</span>
                            <span class="badge bg-primary-dim text-primary border font-monospace px-2 py-1" data-bs-toggle="tooltip" data-bs-title="Tanggal hari ini 2 digit (01 sampai 31)">{DAY}</span>
                            <span class="badge bg-primary-dim text-primary border font-monospace px-2 py-1" data-bs-toggle="tooltip" data-bs-title="Kode karakter acak 4 digit untuk keunikan tambahan">{RANDOM:4}</span>
                        </div>
                        <p class="text-soft small mb-0" style="font-size: 11px;">
                            * Sisipkan token di atas ke dalam pola format. Sistem akan menggantikan token dengan nilai runtime saat penomoran dibuat secara atomik.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TABEL DAFTAR FORMAT PENOMORAN -->
    <x-custom.table.card>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Nama Format</th>
                        <th>Kode</th>
                        <th>Pola Format (Pattern)</th>
                        <th>Prefix</th>
                        <th>
                            <span class="d-inline-flex align-items-center gap-1">
                                <span>Reset Counter</span>
                                <x-custom.tooltip-hint text="Jadwal pengulangan nomor urut kembali ke angka 1 secara otomatis (misal setiap ganti tahun, ganti bulan, atau tidak pernah direset)." />
                            </span>
                        </th>
                        <th class="text-center">
                            <span class="d-inline-flex align-items-center gap-1">
                                <span>Counter Saat Ini</span>
                                <x-custom.tooltip-hint text="Angka urutan surat terakhir yang sudah dipakai. Surat berikutnya akan memakai angka ini ditambah satu." />
                            </span>
                        </th>
                        <th class="text-center">Status</th>
                        @if ($canManage)
                            <th class="text-end pe-4">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($formats as $fmt)
                        <tr wire:key="letter-format-{{ $fmt->id }}">
                            <td class="ps-4">
                                <div class="fw-bold">{{ $fmt->name }}</div>
                                <small class="text-soft">Digit padding: {{ $fmt->padding_length }} digit</small>
                            </td>
                            <td>
                                <span class="badge bg-primary-dim text-primary font-monospace border">{{ $fmt->code }}</span>
                            </td>
                            <td>
                                <code class="text-primary fw-bold">{{ $fmt->pattern }}</code>
                            </td>
                            <td>
                                <span class="badge bg-secondary-dim text-secondary font-monospace">{{ $fmt->default_prefix ?? '-' }}</span>
                            </td>
                            <td>
                                <span class="badge bg-info-dim text-info text-capitalize">{{ $fmt->reset_frequency }}</span>
                            </td>
                            <td class="text-center">
                                <span class="fw-bold font-monospace fs-13px">{{ $fmt->current_sequence }}</span>
                            </td>
                            <td class="text-center">
                                @if ($canManage)
                                    <button type="button"
                                        wire:click="toggleActive({{ $fmt->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="toggleActive({{ $fmt->id }})"
                                        data-bs-toggle="tooltip"
                                        data-bs-title="{{ $fmt->is_active ? 'Format aktif — klik untuk menonaktifkan' : 'Format nonaktif — klik untuk mengaktifkan kembali' }}"
                                        class="btn btn-xs p-0 border-0 bg-transparent">
                                        <span wire:loading.remove wire:target="toggleActive({{ $fmt->id }})">
                                            <x-custom.badge.live-status
                                                :status="$fmt->is_active ? 'success' : 'secondary'"
                                                :label="$fmt->is_active ? 'Aktif' : 'Nonaktif'" />
                                        </span>
                                        <span wire:loading wire:target="toggleActive({{ $fmt->id }})" style="display: none;">
                                            <span class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></span>
                                        </span>
                                    </button>
                                @else
                                    <x-custom.badge.live-status
                                        :status="$fmt->is_active ? 'success' : 'secondary'"
                                        :label="$fmt->is_active ? 'Aktif' : 'Nonaktif'" />
                                @endif
                            </td>
                            @if ($canManage)
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <button type="button"
                                            class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                            wire:click="editFormat({{ $fmt->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="editFormat({{ $fmt->id }})"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="Ubah pola dan pengaturan penomoran surat ini"
                                            aria-label="Ubah format">
                                            <span wire:loading.remove wire:target="editFormat({{ $fmt->id }})">
                                                <em class="icon ni ni-edit"></em>
                                            </span>
                                            <span wire:loading wire:target="editFormat({{ $fmt->id }})" style="display: none;">
                                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                            </span>
                                        </button>
                                        <button type="button"
                                            class="btn btn-xs btn-icon btn-outline-danger rounded-circle"
                                            wire:confirm="Yakin ingin menghapus format penomoran ini?"
                                            wire:click="deleteFormat({{ $fmt->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="deleteFormat({{ $fmt->id }})"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="Hapus format penomoran surat ini"
                                            aria-label="Hapus format">
                                            <span wire:loading.remove wire:target="deleteFormat({{ $fmt->id }})">
                                                <em class="icon ni ni-trash"></em>
                                            </span>
                                            <span wire:loading wire:target="deleteFormat({{ $fmt->id }})" style="display: none;">
                                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                            </span>
                                        </button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <x-custom.table.empty-state
                            :colspan="$canManage ? 8 : 7"
                            icon="ni-file-text"
                            title="Belum Ada Format Penomoran"
                            description="Belum ada format penomoran surat yang dikonfigurasi. Klik Tambah Format untuk membuat pola baru." />
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-custom.table.card>
    @endif

    <!-- MODAL FORM CREATE / EDIT -->
    @if ($showEditModal)
        <div class="modal fade show d-block" id="letterFormatEditModal" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px);">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content lf-modal-content rounded-4 border-0 shadow-lg overflow-hidden">
                    <div class="modal-header lf-subpanel border-bottom">
                        <h5 class="modal-title fw-bold">
                            {{ $editingId ? 'Edit Format Penomoran' : 'Tambah Format Penomoran Baru' }}
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeEditModal" aria-label="Tutup"></button>
                    </div>
                    <form wire:submit="saveFormat">
                        <div class="modal-body p-4">
                            <div class="row g-3">
                                <div class="col-12 col-md-8">
                                    <label class="form-label fw-semibold">Nama Format Dokumen <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror"
                                        wire:model="name" placeholder="e.g. Surat Keputusan (SK)">
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label fw-semibold">Kode Format <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control text-uppercase font-monospace @error('code') is-invalid @enderror"
                                        wire:model="code" placeholder="e.g. SK">
                                    @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-semibold">Pola Penomoran (Pattern Template) <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control font-monospace fw-bold @error('pattern') is-invalid @enderror"
                                        wire:model="pattern" placeholder="{SEQ:3}/SK/{PREFIX}/{ROMAN_MONTH}/{TAHUN}">
                                    @error('pattern') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <small class="text-soft">Gunakan token seperti <code>{SEQ:3}</code>, <code>{PREFIX}</code>, <code>{ROMAN_MONTH}</code>, <code>{TAHUN}</code>.</small>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-semibold">Prefix / Instansi Bawaan</label>
                                    <input type="text" class="form-control font-monospace" wire:model="default_prefix" placeholder="e.g. INSTANSI">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-semibold">Panjang Digit Padding Nomor Urut</label>
                                    <input type="number" class="form-control" wire:model="padding_length" min="1" max="8">
                                    <small class="text-soft">Contoh: 3 digit = 001, 4 digit = 0001</small>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-semibold d-inline-flex align-items-center gap-1">
                                        <span>Frekuensi Reset Counter</span>
                                        <x-custom.tooltip-hint text="Pilih kapan hitungan nomor urut surat dimulai ulang dari angka 1 (misal setiap awal tahun baru atau setiap awal bulan)." />
                                    </label>
                                    <x-custom.forms.select2
                                        model="reset_frequency"
                                        label="Frekuensi Reset Counter"
                                        :data="$resetFrequencyOptions"
                                        :required="true"
                                        :is-live="false" />
                                    @error('reset_frequency') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-semibold d-inline-flex align-items-center gap-1">
                                        <span>Counter Nomor Urut Saat Ini</span>
                                        <x-custom.tooltip-hint text="Angka terakhir yang tercatat saat ini. Isi 0 jika surat pertama yang akan terbit ingin dimulai dari nomor 1." />
                                    </label>
                                    <input type="number" class="form-control font-monospace" wire:model="current_sequence" min="0">
                                    <small class="text-soft">Nomor urut terakhir yang telah diterbitkan.</small>
                                </div>

                                <div class="col-12">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="isActiveSwitch" wire:model="is_active">
                                        <label class="form-check-label fw-semibold" for="isActiveSwitch">Aktifkan format penomoran ini</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-top">
                            <button type="button"
                                class="btn btn-secondary rounded-pill px-4"
                                wire:click="closeEditModal"
                                wire:loading.attr="disabled"
                                wire:target="closeEditModal">
                                <span wire:loading.remove wire:target="closeEditModal">Batal</span>
                                <span wire:loading wire:target="closeEditModal" style="display: none;">Menutup...</span>
                            </button>
                            <button type="submit"
                                class="btn btn-primary rounded-pill px-4 d-inline-flex align-items-center gap-1.5"
                                wire:loading.attr="disabled"
                                wire:target="saveFormat">
                                <span wire:loading.remove wire:target="saveFormat">Simpan Format</span>
                                <span wire:loading wire:target="saveFormat" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menyimpan...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <style>
        .lf-modal-content {
            background: #ffffff;
        }
        .lf-subpanel {
            background: #f8fafc;
            border-color: #e2e8f0;
        }
        .dark-mode .lf-modal-content,
        [data-theme="dark"] .lf-modal-content,
        [data-bs-theme="dark"] .lf-modal-content,
        html.dark-mode .lf-modal-content,
        body.dark-mode .lf-modal-content {
            background: #141c26 !important;
            border-color: #203247 !important;
            color: #cbd5e1 !important;
        }
        .dark-mode .lf-subpanel,
        [data-theme="dark"] .lf-subpanel,
        [data-bs-theme="dark"] .lf-subpanel,
        html.dark-mode .lf-subpanel,
        body.dark-mode .lf-subpanel {
            background: #192534 !important;
            border-color: #2b3d52 !important;
            color: #e2e8f0 !important;
        }
    </style>
</div>
