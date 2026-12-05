<div>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4 pb-3 border-bottom">
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                <div class="smart-nav-icon-ring" style="width: 36px; height: 36px; border-radius: 10px; font-size: 18px;">
                    <em class="icon ni ni-compass"></em>
                </div>
                <h4 class="nk-block-title page-title fs-18px mb-0">Smart Navigation Confirmation</h4>
                <x-custom.tooltip-hint text="Mengatur menu mana saja di bilah samping yang akan menampilkan kotak tanya sebelum berpindah ke halaman berdesain berbeda (seperti peta layar penuh atau halaman publik), agar formulir yang sedang diisi tidak tertutup tanpa sengaja." />
                <span class="badge smart-nav-badge-layout fs-11px rounded-pill px-2.5 py-0.5 d-inline-flex align-items-center gap-1"
                    data-bs-toggle="tooltip"
                    data-bs-placement="top"
                    data-bs-title="Jumlah rute menu yang saat ini mengaktifkan kotak konfirmasi dibanding total seluruh rute menu">
                    <span class="smart-nav-badge-dot"></span>
                    <span>{{ $totalActive }} Aktif / {{ $totalRoutes }} Rute</span>
                </span>
            </div>
            <p class="text-muted small mb-0">
                Atur menu sidebar mana saja yang menampilkan modal konfirmasi sebelum berpindah ke tampilan tata letak berbeda (Cross-Layout).
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button"
                    class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1.5"
                    @click.prevent="$confirmAction($wire, 'resetDefaults', null, 'Yakin ingin mengembalikan seluruh aturan konfirmasi navigasi ke pengaturan bawaan sistem?', true)"
                    wire:loading.attr="disabled"
                    wire:target="resetDefaults"
                    data-bs-toggle="tooltip"
                    data-bs-placement="left"
                    data-bs-title="Kembalikan seluruh aturan konfirmasi perpindahan menu ke pengaturan awal bawaan aplikasi">
                <span wire:loading.remove wire:target="resetDefaults">
                    <em class="icon ni ni-reload me-1"></em><span>Reset ke Default</span>
                </span>
                <span wire:loading wire:target="resetDefaults" style="display: none;">
                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span>Mereset...</span>
                </span>
            </button>
        </div>
    </div>

    <div class="card card-bordered mb-4">
        <div class="card-inner py-3">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-6 col-lg-5">
                    <div class="form-control-wrap">
                        <div class="form-icon form-icon-left">
                            <em class="icon ni ni-search"></em>
                        </div>
                        <input type="text"
                               class="form-control"
                               placeholder="Cari rute, label menu, atau heading..."
                               wire:model.live.debounce.300ms="search"
                               data-bs-toggle="tooltip"
                               data-bs-placement="top"
                               data-bs-title="Ketik nama menu, kategori, atau kode rute untuk mencari dengan cepat">
                    </div>
                </div>

                <div class="col-6 col-md-3 col-lg-3">
                    <x-custom.forms.select2
                        model="filterLayout"
                        label="Filter Layout"
                        :allow-clear="false"
                        :data="[
                            ['value' => 'all', 'label' => 'Semua Rute (' . $totalRoutes . ')'],
                            ['value' => 'active', 'label' => 'Konfirmasi Aktif (' . $totalActive . ')'],
                            ['value' => 'inactive', 'label' => 'Nonaktif'],
                            ['value' => 'map', 'label' => 'Layout Peta'],
                            ['value' => 'public', 'label' => 'Layout Publik'],
                            ['value' => 'fullscreen', 'label' => 'Layout Fullscreen'],
                            ['value' => 'different', 'label' => 'Layout Tersendiri'],
                        ]"
                    />
                </div>

                <div class="col-6 col-md-3 col-lg-4 text-end">
                    <span class="fs-12px text-muted">
                        Menampilkan <strong>{{ $items->count() }}</strong> rute menu
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-bordered">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 fs-13px">
                <thead class="web-settings-thead user-table-head">
                    <tr>
                        <th style="width: 84px;" class="text-center">
                            <span class="d-inline-flex align-items-center gap-1">
                                <span>Status</span>
                                <x-custom.tooltip-hint text="Geser sakelar ke kanan untuk menyalakan kotak konfirmasi saat menu tersebut diklik." />
                            </span>
                        </th>
                        <th style="min-width: 200px;">Menu &amp; Heading</th>
                        <th style="min-width: 160px;">
                            <span class="d-inline-flex align-items-center gap-1">
                                <span>Rute Aplikasi</span>
                                <x-custom.tooltip-hint text="Kode alamat halaman internal yang dituju ketika menu diklik." />
                            </span>
                        </th>
                        <th style="min-width: 140px;">
                            <span class="d-inline-flex align-items-center gap-1">
                                <span>Layout Tujuan</span>
                                <x-custom.tooltip-hint text="Jenis tampilan layar halaman tujuan (tampilan admin biasa, peta penuh, layar pantau, atau portal publik)." />
                            </span>
                        </th>
                        <th style="min-width: 130px;">
                            <span class="d-inline-flex align-items-center gap-1">
                                <span>Opsi Pengguna</span>
                                <x-custom.tooltip-hint text="Pilihan cara membuka halaman yang diizinkan pada jendela konfirmasi (buka di tab baru atau di tab saat ini)." />
                            </span>
                        </th>
                        <th style="min-width: 220px;">
                            <span class="d-inline-flex align-items-center gap-1">
                                <span>Keterangan Prompt</span>
                                <x-custom.tooltip-hint text="Isi pesan penjelasan yang tampil pada kotak konfirmasi sebelum pengguna berpindah halaman." />
                            </span>
                        </th>
                        <th style="width: 90px;" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $route => $item)
                        @php
                            $rule = $rules[$route] ?? null;
                            $isEnabled = !empty($rule['enabled']);
                            $layoutName = $rule['layout_name'] ?? ($isEnabled ? 'Tata Letak Khusus' : 'Default Admin');
                            $layoutKey = $rule['layout'] ?? 'base';
                        @endphp
                        <tr class="user-row-item" wire:key="smart-nav-row-{{ md5($route) }}">
                            <td class="text-center">
                                <div class="d-inline-flex align-items-center justify-content-center gap-1.5">
                                    <div class="form-check form-switch d-inline-flex justify-content-center p-0 m-0">
                                        <input class="form-check-input ms-0 cursor-pointer"
                                               type="checkbox"
                                               role="switch"
                                               id="switch-{{ md5($route) }}"
                                               {{ $isEnabled ? 'checked' : '' }}
                                               wire:click="toggleStatus('{{ $route }}')"
                                               wire:loading.attr="disabled"
                                               wire:target="toggleStatus('{{ $route }}')"
                                               data-bs-toggle="tooltip"
                                               data-bs-placement="top"
                                               data-bs-title="{{ $isEnabled ? 'Klik untuk mematikan kotak konfirmasi pada menu ' . $item['label'] : 'Klik untuk menyalakan kotak konfirmasi saat membuka menu ' . $item['label'] }}">
                                    </div>
                                    <span wire:loading wire:target="toggleStatus('{{ $route }}')" style="display: none;">
                                        <span class="spinner-border spinner-border-sm text-primary" style="width: 12px; height: 12px;" role="status" aria-hidden="true"></span>
                                    </span>
                                </div>
                            </td>

                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge web-settings-soft-chip border p-1 rounded-2">
                                        <em class="icon {{ $item['icon'] ?? 'ni ni-arrow-right' }} fs-14px"></em>
                                    </span>
                                    <div>
                                        <div class="fw-semibold web-settings-strong">{{ $item['label'] }}</div>
                                        <small class="text-muted fs-11px">{{ $item['heading'] }}</small>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <span class="badge web-settings-soft-chip border font-monospace fs-11px">
                                    {{ $route }}
                                </span>
                            </td>

                            <td>
                                @if($isEnabled)
                                    <span class="badge smart-nav-badge-layout rounded-pill d-inline-flex align-items-center gap-1">
                                        <span class="smart-nav-badge-dot"></span>
                                        <span>{{ $layoutName }}</span>
                                    </span>
                                    <div class="fs-11px text-muted mt-0.5"><code>{{ $layoutKey }}</code></div>
                                @else
                                    <span class="badge web-settings-soft-chip rounded-pill">
                                        Admin Shell (Normal)
                                    </span>
                                @endif
                            </td>

                            <td>
                                @if($isEnabled)
                                    <div class="d-flex flex-column gap-1 fs-11px">
                                        <span class="text-{{ (!isset($rule['allow_new_tab']) || $rule['allow_new_tab']) ? 'success' : 'muted' }}">
                                            <em class="icon ni ni-{{ (!isset($rule['allow_new_tab']) || $rule['allow_new_tab']) ? 'check-circle-fill' : 'cross-circle-fill' }}"></em> Tab Baru
                                        </span>
                                        <span class="text-{{ (!isset($rule['allow_same_tab']) || $rule['allow_same_tab']) ? 'success' : 'muted' }}">
                                            <em class="icon ni ni-{{ (!isset($rule['allow_same_tab']) || $rule['allow_same_tab']) ? 'check-circle-fill' : 'cross-circle-fill' }}"></em> Tab Ini
                                        </span>
                                    </div>
                                @else
                                    <span class="text-muted fs-12px">-</span>
                                @endif
                            </td>

                            <td>
                                @if($isEnabled && !empty($rule['desc']))
                                    <div class="text-muted fs-12px line-clamp-2" title="{{ $rule['desc'] }}">
                                        {{ $rule['desc'] }}
                                    </div>
                                @elseif($isEnabled)
                                    <span class="text-muted fst-italic fs-12px">Menggunakan deskripsi standar</span>
                                @else
                                    <span class="text-muted fs-12px">Navigasi langsung tanpa modal</span>
                                @endif
                            </td>

                            <td class="text-end">
                                <button type="button"
                                        class="btn btn-sm btn-icon user-action-btn btn-outline-primary shadow-xs"
                                        wire:click="openEdit('{{ $route }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="openEdit('{{ $route }}')"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="left"
                                        data-bs-title="Ubah judul tampilan, kalimat konfirmasi, dan opsi buka tab untuk menu {{ $item['label'] }}"
                                        aria-label="Konfigurasi Detail {{ $item['label'] }}">
                                    <span wire:loading.remove wire:target="openEdit('{{ $route }}')">
                                        <em class="icon ni ni-setting"></em>
                                    </span>
                                    <span wire:loading wire:target="openEdit('{{ $route }}')" style="display: none;">
                                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                    </span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <x-custom.table.empty-state
                            colspan="7"
                            icon="ni-compass"
                            title="Tidak Ada Rute Menu yang Cocok"
                            description="Belum ada rute navigasi yang sesuai dengan kata kunci pencarian atau filter tata letak yang Anda pilih." />
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($editModalOpen)
        <div class="modal fade show d-block system-setting-modal-backdrop" id="smartNavEditModal" tabindex="-1" style="z-index: 1098;" wire:ignore.self>
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content web-settings-modal-content shadow-lg border-0 rounded-4">
                    <div class="modal-header web-settings-modal-header border-bottom py-3 px-4">
                        <div class="d-flex align-items-center gap-2">
                            <div class="smart-nav-icon-ring" style="width: 34px; height: 34px; font-size: 16px;">
                                <em class="icon ni ni-setting"></em>
                            </div>
                            <div>
                                <h5 class="modal-title fs-16px mb-0">Konfigurasi Smart Navigation</h5>
                                <small class="text-muted font-monospace">{{ $editingRoute }}</small>
                            </div>
                        </div>
                        <button type="button"
                            class="btn-close"
                            wire:click="closeEdit"
                            data-bs-toggle="tooltip"
                            data-bs-placement="left"
                            data-bs-title="Tutup jendela konfigurasi"
                            aria-label="Tutup"></button>
                    </div>

                    <form wire:submit.prevent="saveEdit">
                        <div class="modal-body p-4">
                            <div class="row g-3">
                                <div class="col-12">
                                    <div class="p-3 web-settings-soft-panel rounded-3 d-flex align-items-center justify-content-between">
                                        <div>
                                            <div class="fw-bold fs-14px web-settings-strong d-flex align-items-center gap-1.5">
                                                <span>Aktifkan Konfirmasi Navigasi</span>
                                                <x-custom.tooltip-hint text="Bila dinyalakan, sistem akan bertanya terlebih dahulu sebelum memindahkan layar ke menu ini." />
                                            </div>
                                            <small class="text-muted">Tampilkan modal konfirmasi ketika admin mengeklik menu ini di sidebar</small>
                                        </div>
                                        <div class="form-check form-switch m-0">
                                            <input class="form-check-input cursor-pointer" type="checkbox" role="switch" wire:model="editingEnabled" id="modalEnabledSwitch"
                                                data-bs-toggle="tooltip" data-bs-title="Nyalakan atau matikan kotak konfirmasi untuk menu ini">
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold d-flex align-items-center gap-1">
                                        <span>Judul Tampilan Menu</span>
                                        <x-custom.tooltip-hint text="Nama tujuan yang ditampilkan pada bagian judul kotak konfirmasi." />
                                    </label>
                                    <input type="text" class="form-control @error('editingTitle') is-invalid @enderror" wire:model="editingTitle" placeholder="Misal: Peta Interaktif">
                                    @error('editingTitle') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold d-flex align-items-center gap-1">
                                        <span>Tipe Layout Target</span>
                                        <x-custom.tooltip-hint text="Pilih kategori tampilan layar tujuan agar ikon dan warna penanda menyesuaikan secara otomatis." />
                                    </label>
                                    <x-custom.forms.select2
                                        model="editingLayout"
                                        label="Tipe Layout Target"
                                        :allow-clear="false"
                                        :required="true"
                                        :data="[
                                            ['value' => 'map', 'label' => 'Spatial Map (Peta Layar Penuh)'],
                                            ['value' => 'public', 'label' => 'Public Portal (Portal Publik)'],
                                            ['value' => 'fullscreen', 'label' => 'Fullscreen / Monitoring Layar Penuh'],
                                            ['value' => 'different', 'label' => 'Layout Tersendiri / Khusus'],
                                        ]"
                                    />
                                    @error('editingLayout') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-semibold d-flex align-items-center gap-1">
                                        <span>Nama Label Layout (Ditampilkan pada Badge)</span>
                                        <x-custom.tooltip-hint text="Teks singkat penanda jenis layar pada lencana kotak konfirmasi, misalnya: Antarmuka Layar Penuh." />
                                    </label>
                                    <input type="text" class="form-control @error('editingLayoutName') is-invalid @enderror" wire:model="editingLayoutName" placeholder="Misal: Antarmuka Layar Penuh">
                                    @error('editingLayoutName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-semibold d-flex align-items-center gap-1">
                                        <span>Deskripsi / Penjelasan Pada Modal</span>
                                        <x-custom.tooltip-hint text="Kalimat panduan singkat agar pengguna mengerti bahwa halaman tujuan memiliki tampilan berbeda." />
                                    </label>
                                    <textarea rows="3" class="form-control @error('editingDesc') is-invalid @enderror" wire:model="editingDesc" placeholder="Jelaskan perbedaan tampilan dan saran navigasi..."></textarea>
                                    @error('editingDesc') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-semibold mb-2 d-flex align-items-center gap-1">
                                        <span>Opsi Tombol Yang Diizinkan</span>
                                        <x-custom.tooltip-hint text="Sebaiknya selalu aktifkan Buka di Tab Baru agar halaman admin yang sedang dibuka pengguna tidak tertutup." />
                                    </label>
                                    <div class="row g-2">
                                        <div class="col-sm-6">
                                            <div class="form-check p-2.5 border rounded-3 web-settings-soft-panel">
                                                <input class="form-check-input ms-0 me-2" type="checkbox" wire:model="editingAllowNewTab" id="chkNewTab">
                                                <label class="form-check-label fw-medium" for="chkNewTab">
                                                    Izinkan "Buka di Tab Baru"
                                                    <small class="d-block text-muted fs-11px">Direkomendasikan agar tab saat ini tidak tertutup</small>
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-check p-2.5 border rounded-3 web-settings-soft-panel">
                                                <input class="form-check-input ms-0 me-2" type="checkbox" wire:model="editingAllowSameTab" id="chkSameTab">
                                                <label class="form-check-label fw-medium" for="chkSameTab">
                                                    Izinkan "Lanjutkan di Tab Ini"
                                                    <small class="d-block text-muted fs-11px">Navigasi penuh di tab browser yang sama</small>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer border-top py-3 px-4">
                            <button type="button"
                                    class="btn btn-light"
                                    wire:click="closeEdit"
                                    wire:loading.attr="disabled"
                                    wire:target="closeEdit,saveEdit"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    data-bs-title="Batalkan perubahan dan tutup jendela ini">
                                <span wire:loading.remove wire:target="closeEdit">Batal</span>
                                <span wire:loading wire:target="closeEdit" style="display: none;">Menutup...</span>
                            </button>
                            <button type="submit"
                                    class="btn btn-primary d-inline-flex align-items-center gap-1.5"
                                    wire:loading.attr="disabled"
                                    wire:target="saveEdit"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    data-bs-title="Simpan aturan konfirmasi perpindahan untuk menu ini">
                                <span wire:loading.remove wire:target="saveEdit">
                                    <em class="icon ni ni-check me-1"></em><span>Simpan Pengaturan</span>
                                </span>
                                <span wire:loading wire:target="saveEdit" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span>Menyimpan...</span>
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
