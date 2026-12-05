<div class="nk-content" wire:init="loadDataInit">
    {{-- Page Header --}}
    <x-custom.table.executive-header
        theme="blue"
        title="Pengaturan Status & Alur SOP Layanan"
        statusLabel="Konfigurasi Alur SOP"
        badge="Form Engine Terpadu"
        icon="ni-flow-alt"
        tooltip="Atur urutan tahapan proses layanan mulai dari berkas diajukan pemohon, diperiksa petugas, hingga dinyatakan selesai atau ditolak."
        description="Kelola tahapan alur proses pengajuan, verifikasi dokumen, penanganan petugas, hingga selesai.">
        <x-slot:actions>
            <x-custom.table.header-action-button
                icon="ni-arrow-left"
                label="Katalog Layanan"
                tooltip="Kembali ke halaman daftar Manajemen Katalog Layanan"
                variant="ghost"
                :href="route('admin.forms.services.index')" />

            @if ($canManage)
                <x-custom.table.header-action-button
                    icon="ni-plus-circle"
                    label="Tambah Status Baru"
                    tooltip="Tambahkan tahapan status baru ke dalam alur pengerjaan layanan"
                    variant="primary"
                    wireClick="createStatus"
                    wireTarget="createStatus"
                    loadingLabel="Membuka..." />
            @endif
        </x-slot:actions>

        @if ($canManage)
            <x-slot:moreActions>
                <x-custom.table.header-more-item
                    icon="ni-undo"
                    iconClass="text-warning"
                    label="Reset Alur Standar"
                    wire:confirm="Apakah Anda yakin ingin mengatur ulang status ke alur SOP standar sistem?"
                    wireClick="resetToDefaultWorkflow"
                    wireTarget="resetToDefaultWorkflow"
                    loadingLabel="Mereset..."
                    data-bs-toggle="tooltip"
                    data-bs-placement="left"
                    data-bs-title="Kembalikan tahapan status ke pengaturan bawaan standar sistem" />
            </x-slot:moreActions>
        @endif
    </x-custom.table.executive-header>

    @if (! $readyToLoad)
        <x-custom.shimmer.table :rows="6" :cols="6" />
    @else
    {{-- Target Layanan Selector Bar --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden"
        style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0369a1 100%);">
        <div class="card-body p-4 text-white">
            <div class="row align-items-center gy-3">
                <div class="col-lg-7">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm flex-shrink-0"
                            style="width: 48px; height: 48px; background: rgba(255, 255, 255, 0.12); border: 1.5px solid rgba(255, 255, 255, 0.25);">
                            <em class="icon ni ni-setting-alt text-white fs-4"></em>
                        </div>
                        <div>
                            <div class="text-white-50 small text-uppercase fw-semibold d-inline-flex align-items-center gap-1" style="letter-spacing: 0.5px;">
                                <span>Target Konfigurasi Layanan</span>
                                <x-custom.tooltip-hint text="Menunjukkan layanan mana yang alur statusnya sedang Anda atur saat ini." light />
                            </div>
                            <h5 class="fw-bold text-white mb-1">{{ $serviceName }}</h5>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge bg-white-dim text-white rounded-pill px-2.5 py-0.5"
                                    style="font-size: 11px;">
                                    <i class="fas fa-file-alt me-1"></i> Form: {{ $formName }}
                                </span>
                                <span class="badge bg-info-dim text-info rounded-pill px-2.5 py-0.5"
                                    style="font-size: 11px;">
                                    <i class="fas fa-check-circle me-1"></i> {{ count($statuses) }} Step Status Aktif
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="service-target-selector-box p-3 rounded-3 shadow-sm">
                        <label class="form-label small fw-bold mb-1 d-inline-flex align-items-center gap-1 text-dark">
                            <i class="fas fa-filter text-primary"></i>
                            <span>Pilih Layanan untuk Dikelola:</span>
                            <x-custom.tooltip-hint text="Pilih alur standar umum untuk berlaku di semua layanan, atau pilih satu nama layanan tertentu jika ingin membuat alur khusus." />
                        </label>
                        <x-custom.forms.select2 model="serviceId" label="Pilih Layanan" :data="$availableServices" />
                        <small class="text-muted d-block mt-1" style="font-size: 10.5px;">
                            *Pilih layanan spesifik atau kelola alur standar untuk semua layanan.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Visual SOP Flowchart Card --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden status-flowchart-card"
        style="border-left: 5px solid #10b981 !important;">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                        <span class="badge bg-success-dim text-success rounded-pill px-3 py-1 fw-bold">
                            <i class="fas fa-sitemap me-2"></i> VISUALISASI ALUR SOP PELAYANAN
                        </span>
                        <span class="text-muted small">Live Interactive Process (Urutan dari kiri ke kanan)</span>
                        <x-custom.tooltip-hint text="Bagan ini menggambarkan urutan perjalanan berkas dari tahap pertama di sebelah kiri hingga tuntas di sebelah kanan. Gunakan tombol panah pada tiap kotak untuk menggeser urutan." />
                    </div>
                    <p class="text-secondary small mb-0">
                        Berikut adalah urutan tahapan yang dilalui pemohon &amp; petugas mulai dari pengajuan baru masuk hingga selesai.
                    </p>
                </div>
                @if ($canManage)
                    <div class="d-flex align-items-center gap-2">
                        <button type="button"
                            wire:click="resetToDefaultWorkflow"
                            wire:loading.attr="disabled"
                            wire:target="resetToDefaultWorkflow"
                            wire:confirm="Apakah Anda yakin ingin mengatur ulang status ke alur SOP standar sistem?"
                            class="btn btn-sm btn-outline-secondary rounded-pill px-3 shadow-2xs d-inline-flex align-items-center gap-1">
                            <span wire:loading.remove wire:target="resetToDefaultWorkflow">
                                <i class="fas fa-undo-alt me-1 text-muted"></i> Reset Alur Standar
                            </span>
                            <span wire:loading wire:target="resetToDefaultWorkflow" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Mereset...
                            </span>
                        </button>
                        <button type="button"
                            wire:click="createStatus"
                            wire:loading.attr="disabled"
                            wire:target="createStatus"
                            class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm d-inline-flex align-items-center gap-1"
                            style="background: linear-gradient(135deg, #2563eb, #1d4ed8); border: none;">
                            <span wire:loading.remove wire:target="createStatus">
                                <i class="fas fa-plus-circle me-1"></i> Tambah Status Baru
                            </span>
                            <span wire:loading wire:target="createStatus" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Membuka...
                            </span>
                        </button>
                    </div>
                @endif
            </div>

            @php
                $progressStatuses = collect($statuses)
                    ->filter(fn ($s) => strtolower($s['category'] ?? '') !== 'cancel')
                    ->values();
                $terminalStatuses = collect($statuses)
                    ->filter(fn ($s) => strtolower($s['category'] ?? '') === 'cancel')
                    ->values();
                $iconColorMap = [
                    'primary' => '#3b82f6',
                    'secondary' => '#64748b',
                    'info' => '#0ea5e9',
                    'success' => '#10b981',
                    'warning' => '#f59e0b',
                    'danger' => '#ef4444',
                    'dark' => '#1e293b',
                ];
            @endphp

            {{-- Flow Pipeline Horizontal Scroll --}}
            <div class="sop-pipeline-container p-3 rounded-4 border shadow-inner">
                <div class="d-flex align-items-center flex-nowrap overflow-x-auto pb-2 pt-1 gap-2"
                    style="-webkit-overflow-scrolling: touch; scroll-snap-type: x mandatory;">
                    @forelse ($progressStatuses as $idx => $st)
                        @php
                            $tone = $st['color'] ?? 'primary';
                            $iconBg = $iconColorMap[$tone] ?? '#3b82f6';
                            $origIdx = collect($statuses)->search(fn ($item) => $item['id'] == $st['id']);
                        @endphp

                        {{-- Step Node --}}
                        <div class="sop-node-card sop-node-tone-{{ $tone }} flex-shrink-0 position-relative p-3 rounded-4 shadow-sm"
                            style="width: 210px; min-width: 210px; scroll-snap-align: start; word-break: break-word; transition: all 0.25s ease;"
                            wire:key="node-{{ $st['id'] ?? $idx }}">

                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="d-flex align-items-center gap-1.5">
                                    <span class="badge rounded-circle d-flex align-items-center justify-content-center text-white fw-bold shadow-xs"
                                        style="width: 24px; height: 24px; font-size: 11px; background: {{ $iconBg }};">
                                        {{ $idx + 1 }}
                                    </span>
                                    @php
                                        $nodeCat = strtolower($st['category'] ?? '');
                                        $nodeCatBadge = match ($nodeCat) {
                                            'diajukan' => 'bg-secondary',
                                            'diproses' => 'bg-primary',
                                            'selesai' => 'bg-success',
                                            'cancel' => 'bg-danger',
                                            default => 'bg-secondary',
                                        };
                                    @endphp
                                    <span class="badge {{ $nodeCatBadge }} text-white text-uppercase"
                                        style="font-size: 8.5px; padding: 2px 6px;">
                                        {{ $st['category'] ?? 'status' }}
                                    </span>
                                </div>
                                <span class="font-monospace text-muted" style="font-size: 10px; font-weight: 600;">
                                    {{ strtoupper($st['key']) }}
                                </span>
                            </div>

                            <div class="d-flex align-items-center gap-2 mb-2">
                                <div class="rounded-3 d-flex align-items-center justify-content-center text-white flex-shrink-0 shadow-xs"
                                    style="width: 32px; height: 32px; background: {{ $iconBg }};">
                                    <i class="{{ $st['icon'] ?: 'fas fa-check' }}" style="font-size: 13px;"></i>
                                </div>
                                <div class="fw-bold text-truncate text-dark" style="font-size: 13.5px;"
                                    title="{{ $st['label'] }}">
                                    {{ $st['label'] }}
                                </div>
                            </div>

                            <p class="text-secondary small mb-2 text-truncate-2"
                                style="font-size: 11.5px; height: 34px; line-height: 1.45;"
                                title="{{ $st['desc'] }}">
                                {{ $st['desc'] ?: 'Tidak ada deskripsi rincian.' }}
                            </p>

                            @if ($canManage)
                                <div class="d-flex align-items-center justify-content-between pt-2 border-top sop-node-footer">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-dim btn-outline-secondary btn-xs"
                                            wire:click="moveUp({{ $origIdx }})"
                                            wire:loading.attr="disabled"
                                            wire:target="moveUp({{ $origIdx }})"
                                            {{ $origIdx === 0 ? 'disabled' : '' }} title="Geser Maju">
                                            <i class="fas fa-chevron-left" style="font-size: 9px;"></i>
                                        </button>
                                        <button type="button" class="btn btn-dim btn-outline-secondary btn-xs"
                                            wire:click="moveDown({{ $origIdx }})"
                                            wire:loading.attr="disabled"
                                            wire:target="moveDown({{ $origIdx }})"
                                            {{ $origIdx === count($statuses) - 1 ? 'disabled' : '' }}
                                            title="Geser Mundur">
                                            <i class="fas fa-chevron-right" style="font-size: 9px;"></i>
                                        </button>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-dim btn-outline-primary btn-xs rounded-circle"
                                            wire:click="editStatus({{ $st['id'] }})"
                                            wire:loading.attr="disabled"
                                            wire:target="editStatus({{ $st['id'] }})"
                                            title="Edit Label/Warna">
                                            <i class="fas fa-pen" style="font-size: 10px;"></i>
                                        </button>
                                        <button type="button" class="btn btn-dim btn-outline-danger btn-xs rounded-circle"
                                            wire:click="deleteStatus({{ $st['id'] }})"
                                            wire:loading.attr="disabled"
                                            wire:target="deleteStatus({{ $st['id'] }})"
                                            wire:confirm="Hapus status ini?" title="Hapus Status">
                                            <i class="fas fa-trash" style="font-size: 10px;"></i>
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- Connecting Arrow --}}
                        @if (! $loop->last)
                            <div class="flex-shrink-0 text-muted d-flex align-items-center justify-content-center px-1">
                                <div class="d-flex align-items-center justify-content-center rounded-circle sop-arrow-circle border shadow-2xs"
                                    style="width: 24px; height: 24px;">
                                    <i class="fas fa-arrow-right text-primary" style="font-size: 10px;"></i>
                                </div>
                            </div>
                        @endif
                    @empty
                        <div class="p-4 text-center text-muted w-100">
                            <i class="fas fa-folder-open fs-2 mb-2"></i>
                            <p class="mb-2">Belum ada tahapan status yang dikonfigurasi untuk formulir ini.</p>
                            @if ($canManage)
                                <button type="button"
                                    class="btn btn-sm btn-primary rounded-pill d-inline-flex align-items-center gap-1"
                                    wire:click="resetToDefaultWorkflow"
                                    wire:loading.attr="disabled"
                                    wire:target="resetToDefaultWorkflow">
                                    <span wire:loading.remove wire:target="resetToDefaultWorkflow">
                                        <i class="fas fa-magic me-1"></i> Buat Alur Standar Otomatis
                                    </span>
                                    <span wire:loading wire:target="resetToDefaultWorkflow" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Membuat...
                                    </span>
                                </button>
                            @endif
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Full-Width Cancel / Ditolak Section Below --}}
            @if ($terminalStatuses->isNotEmpty())
                <div class="sop-terminal-section mt-3 p-3 rounded-4 border">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2 pb-2 border-bottom border-danger-subtle">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge rounded-pill text-white fw-bold px-2 py-1 fs-11px"
                                style="background-color: #ef4444;">
                                <i class="fas fa-ban me-1"></i> STATUS TERMINAL / PENGECUALIAN (DI LUAR ALUR PROGRES)
                            </span>
                            <span class="text-danger fw-bold small d-inline-flex align-items-center gap-1">
                                <span>Dapat Terjadi Kapan Saja Apabila Batal / Ditolak</span>
                                <x-custom.tooltip-hint text="Status Terminal berarti pemberhentian akhir: jika permohonan dibatalkan pemohon atau ditolak petugas, pengajuan langsung ditutup dan tidak lanjut ke tahap berikutnya." />
                            </span>
                        </div>
                        <span class="badge bg-danger-dim text-danger border border-danger-subtle rounded-pill fs-11px">
                            {{ $terminalStatuses->count() }} Status Terminal
                        </span>
                    </div>

                    <div class="row g-3">
                        @foreach ($terminalStatuses as $tSt)
                            <div class="col-md-6" wire:key="terminal-{{ $tSt['id'] }}">
                                <div class="sop-terminal-card p-3 rounded-3 border shadow-xs h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0"
                                                style="width: 32px; height: 32px; background: {{ $tSt['color'] === 'secondary' || $tSt['color'] === 'dark' ? '#64748b' : '#ef4444' }};">
                                                <i class="{{ $tSt['icon'] ?: 'fas fa-times-circle' }}"></i>
                                            </div>
                                            <div>
                                                <span class="fw-bold fs-13px d-block text-dark">{{ $tSt['label'] }}</span>
                                                <span class="font-monospace text-muted" style="font-size: 10px;">{{ strtoupper($tSt['key']) }}</span>
                                            </div>
                                        </div>
                                        @if ($canManage)
                                            <div class="d-flex align-items-center gap-1">
                                                <button type="button"
                                                    class="btn btn-dim btn-outline-primary btn-xs rounded-circle"
                                                    wire:click="editStatus({{ $tSt['id'] }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="editStatus({{ $tSt['id'] }})"
                                                    title="Edit Label/Warna">
                                                    <i class="fas fa-pen" style="font-size: 10px;"></i>
                                                </button>
                                                <button type="button"
                                                    class="btn btn-dim btn-outline-danger btn-xs rounded-circle"
                                                    wire:click="deleteStatus({{ $tSt['id'] }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="deleteStatus({{ $tSt['id'] }})"
                                                    wire:confirm="Hapus status ini?" title="Hapus Status">
                                                    <i class="fas fa-trash" style="font-size: 10px;"></i>
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                    <p class="text-secondary small mb-0" style="font-size: 12px; line-height: 1.45;">
                                        {{ $tSt['desc'] ?: 'Status terminal permohonan tidak dilanjutkan ke tahap berikutnya.' }}
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Detailed Table Management --}}
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-5 status-table-card">
        <div class="card-header border-bottom py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h6 class="mb-0 fw-bold d-flex align-items-center gap-2 text-dark">
                    <em class="icon ni ni-list-check text-primary fs-5"></em>
                    Daftar Rinci Konfigurasi Status ({{ count($statuses) }} Status Aktif)
                </h6>
                <small class="text-muted">Kelola nama label pemohon, kategori alur SOP, key database, warna tema badge, serta icon status.</small>
            </div>
            @if ($canManage)
                <button type="button"
                    wire:click="createStatus"
                    wire:loading.attr="disabled"
                    wire:target="createStatus"
                    class="btn btn-sm btn-outline-primary rounded-pill px-3 d-inline-flex align-items-center gap-1">
                    <span wire:loading.remove wire:target="createStatus">
                        <i class="fas fa-plus me-1"></i> Tambah Status
                    </span>
                    <span wire:loading wire:target="createStatus" style="display: none;">
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Membuka...
                    </span>
                </button>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="status-table-head">
                    <tr class="text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">
                        <th class="ps-4" style="width: 80px;">
                            <span class="d-inline-flex align-items-center gap-1">
                                <span>Urutan</span>
                                <x-custom.tooltip-hint text="Nomor urutan tahapan proses dari awal pengajuan hingga selesai." />
                            </span>
                        </th>
                        <th>
                            <span class="d-inline-flex align-items-center gap-1">
                                <span>Key Status (Sistem)</span>
                                <x-custom.tooltip-hint text="Kode unik huruf kapital tanpa spasi yang digunakan sistem untuk mengenali status ini di database." />
                            </span>
                        </th>
                        <th>
                            <span class="d-inline-flex align-items-center gap-1">
                                <span>Kategori SOP</span>
                                <x-custom.tooltip-hint text="Kelompok besar tahapan (Diajukan, Diproses, Selesai, atau Pembatalan/Penolakan)." />
                            </span>
                        </th>
                        <th>
                            <span class="d-inline-flex align-items-center gap-1">
                                <span>Label Tampilan</span>
                                <x-custom.tooltip-hint text="Nama status ramah pengguna yang akan dilihat oleh pemohon dan petugas." />
                            </span>
                        </th>
                        <th>Deskripsi Penjelasan</th>
                        <th class="text-center">
                            <span class="d-inline-flex align-items-center justify-content-center gap-1">
                                <span>Pratinjau Badge</span>
                                <x-custom.tooltip-hint text="Contoh bentuk lencana warna dan ikon status saat tampil di daftar pengajuan." />
                            </span>
                        </th>
                        @if ($canManage)
                            <th class="text-end pe-4" style="width: 110px;">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($statuses as $index => $row)
                        @php
                            $badgeColorClass = match ($row['color'] ?? 'primary') {
                                'success' => 'bg-success text-white',
                                'warning' => 'bg-warning text-dark',
                                'danger' => 'bg-danger text-white',
                                'info' => 'bg-info text-white',
                                'secondary' => 'bg-secondary text-white',
                                'dark' => 'bg-dark text-white',
                                default => 'bg-primary text-white',
                            };
                            $rowCat = strtolower($row['category'] ?? '');
                            $rowCatBadge = match ($rowCat) {
                                'diajukan' => 'badge-dim bg-secondary',
                                'diproses' => 'badge-dim bg-primary',
                                'selesai' => 'badge-dim bg-success',
                                'cancel' => 'badge-dim bg-danger',
                                default => 'badge-dim bg-secondary',
                            };
                        @endphp
                        <tr wire:key="row-{{ $row['id'] }}">
                            <td class="ps-4">
                                <span class="badge rounded-pill status-order-pill border px-2 py-1 fw-bold">
                                    #{{ $row['order'] }}
                                </span>
                            </td>
                            <td>
                                <code class="px-2 py-1 bg-primary-dim text-primary rounded font-monospace fw-bold"
                                    style="font-size: 12px;">
                                    {{ strtoupper($row['key']) }}
                                </code>
                            </td>
                            <td>
                                <span class="badge rounded-pill {{ $rowCatBadge }} px-2.5 py-1 fw-bold"
                                    style="font-size: 11px;">
                                    {{ strtoupper($row['category'] ?? '-') }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center shadow-xs"
                                        style="width: 28px; height: 28px; background: rgba(37, 99, 235, 0.12); color: #3b82f6;">
                                        <i class="{{ $row['icon'] ?: 'fas fa-info-circle' }}" style="font-size: 12px;"></i>
                                    </div>
                                    <span class="fw-bold text-dark">{{ $row['label'] }}</span>
                                </div>
                            </td>
                            <td>
                                <span class="text-muted small" style="line-height: 1.4; display: block; max-width: 300px;">
                                    {{ $row['desc'] ?: '-' }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill {{ $badgeColorClass }} px-3 py-1.5 shadow-xs d-inline-flex align-items-center gap-1.5"
                                    style="font-size: 11.5px;">
                                    <i class="{{ $row['icon'] ?: 'fas fa-circle' }}" style="font-size: 10px;"></i>
                                    {{ $row['label'] }}
                                </span>
                            </td>
                            @if ($canManage)
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                        <button type="button"
                                            class="btn btn-icon btn-xs btn-outline-primary rounded-circle"
                                            wire:click="editStatus({{ $row['id'] }})"
                                            wire:loading.attr="disabled"
                                            wire:target="editStatus({{ $row['id'] }})"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="Ubah nama tampilan, warna lencana, ikon, atau urutan status ini">
                                            <span wire:loading.remove wire:target="editStatus({{ $row['id'] }})">
                                                <em class="icon ni ni-edit"></em>
                                            </span>
                                            <span wire:loading wire:target="editStatus({{ $row['id'] }})" style="display: none;">
                                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                            </span>
                                        </button>

                                        <div class="dropdown d-inline-block">
                                            <button type="button"
                                                class="btn btn-icon btn-xs btn-outline-secondary rounded-circle"
                                                data-bs-toggle="dropdown"
                                                data-bs-display="static"
                                                data-tooltip="Menu pengatur urutan naik/turun atau hapus status"
                                                data-bs-placement="top"
                                                aria-label="Menu Aksi Status">
                                                <em class="icon ni ni-more-v"></em>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end status-action-dropdown shadow-sm">
                                                <li>
                                                    <button type="button"
                                                        class="dropdown-item"
                                                        wire:click="moveUp({{ $index }})"
                                                        wire:loading.attr="disabled"
                                                        wire:target="moveUp({{ $index }})"
                                                        {{ $index === 0 ? 'disabled' : '' }}>
                                                        <span wire:loading.remove wire:target="moveUp({{ $index }})">
                                                            <em class="icon ni ni-arrow-up me-2 text-primary"></em>Pindah Urutan ke Atas
                                                        </span>
                                                        <span wire:loading wire:target="moveUp({{ $index }})" style="display: none;">
                                                            <span class="spinner-border spinner-border-sm me-2"></span>Memindahkan...
                                                        </span>
                                                    </button>
                                                </li>
                                                <li>
                                                    <button type="button"
                                                        class="dropdown-item"
                                                        wire:click="moveDown({{ $index }})"
                                                        wire:loading.attr="disabled"
                                                        wire:target="moveDown({{ $index }})"
                                                        {{ $index === count($statuses) - 1 ? 'disabled' : '' }}>
                                                        <span wire:loading.remove wire:target="moveDown({{ $index }})">
                                                            <em class="icon ni ni-arrow-down me-2 text-info"></em>Pindah Urutan ke Bawah
                                                        </span>
                                                        <span wire:loading wire:target="moveDown({{ $index }})" style="display: none;">
                                                            <span class="spinner-border spinner-border-sm me-2"></span>Memindahkan...
                                                        </span>
                                                    </button>
                                                </li>
                                                <li><hr class="dropdown-divider my-1"></li>
                                                <li>
                                                    <button type="button"
                                                        class="dropdown-item text-danger"
                                                        wire:click="deleteStatus({{ $row['id'] }})"
                                                        wire:loading.attr="disabled"
                                                        wire:target="deleteStatus({{ $row['id'] }})"
                                                        wire:confirm="Hapus status ini?">
                                                        <span wire:loading.remove wire:target="deleteStatus({{ $row['id'] }})">
                                                            <em class="icon ni ni-trash me-2"></em>Hapus Status
                                                        </span>
                                                        <span wire:loading wire:target="deleteStatus({{ $row['id'] }})" style="display: none;">
                                                            <span class="spinner-border spinner-border-sm me-2"></span>Menghapus...
                                                        </span>
                                                    </button>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <x-custom.table.empty-state
                            :colspan="$canManage ? 7 : 6"
                            icon="ni-flow-alt"
                            title="Belum Ada Tahapan Status"
                            description="Belum ada baris status yang dikonfigurasi untuk layanan ini. Klik 'Tambah Status Baru' atau gunakan menu 'Reset Alur Standar'." />
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Modal for Adding/Editing Status --}}
    @if ($showFormModal)
        <div class="modal fade show status-modal-backdrop" tabindex="-1" style="display: block;" x-data x-transition>
            <div class="modal-dialog modal-dialog-centered modal-dialog-bottom-sheet" role="document">
                <div class="modal-content status-modal-content border-0 shadow-2xl rounded-4 overflow-hidden position-relative">
                    <div class="bottom-sheet-drag-handle d-md-none"
                        style="position: absolute; top: 6px; left: 50%; transform: translateX(-50%); z-index: 1060; background: rgba(148,163,184,0.45); width: 36px; height: 4px; border-radius: 2px;"></div>

                    <div class="modal-header border-bottom px-4 py-3">
                        <h5 class="modal-title fw-bold d-flex align-items-center gap-2 text-dark">
                            <i class="fas {{ $isEdit ? 'fa-pen-to-square text-primary' : 'fa-plus-circle text-success' }}"></i>
                            {{ $isEdit ? 'Edit Status Layanan' : 'Tambah Status Layanan Baru' }}
                        </h5>
                        <button type="button" class="btn-close" wire:click="$set('showFormModal', false)"></button>
                    </div>

                    <div class="modal-body p-4">
                        <form wire:submit.prevent="saveStatus">
                            {{-- Key Status --}}
                            <div class="mb-3">
                                <label class="form-label fw-bold d-inline-flex align-items-center gap-1">
                                    <span>Key Status (Identitas Kode Database) <span class="text-danger">*</span></span>
                                    <x-custom.tooltip-hint text="Kode singkat tanpa spasi untuk sistem, misalnya DIAJUKAN atau VERIFIKASI_BERKAS. Tidak dapat diubah setelah disimpan." />
                                </label>
                                <input type="text"
                                    class="form-control text-uppercase @error('statusKey') is-invalid @enderror"
                                    wire:model="statusKey" placeholder="contoh: DIAJUKAN, DIVERIFIKASI, dll"
                                    {{ $isEdit ? 'readonly' : '' }}>
                                <small class="text-muted">Kode unik UPPERCASE tanpa spasi (gunakan underscore `_`).</small>
                                @error('statusKey')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Category Selection --}}
                            <div class="mb-3">
                                <label class="form-label fw-bold d-inline-flex align-items-center gap-1">
                                    <span>Kategori Alur SOP <span class="text-danger">*</span></span>
                                    <x-custom.tooltip-hint text="Pilih kelompok tahapannya. Pilih Cancel jika status ini menandakan pembatalan atau penolakan berkas." />
                                </label>
                                @php
                                    $catOptions = collect($categoryOptions)->map(fn ($lbl, $val) => ['value' => $val, 'label' => $lbl])->values()->toArray();
                                @endphp
                                <x-custom.forms.select2 model="statusCategory" label="Kategori SOP" :data="$catOptions" />
                                <small class="text-muted d-block mt-1">Kategori membagi peran dan tahap pengajuan (diajukan, diproses, selesai, cancel).</small>
                                @error('statusCategory')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Label Status --}}
                            <div class="mb-3">
                                <label class="form-label fw-bold">
                                    Label Tampilan (Nama Publik) <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control @error('statusLabel') is-invalid @enderror"
                                    wire:model="statusLabel" placeholder="contoh: Menunggu Verifikasi Dokumen">
                                @error('statusLabel')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Description --}}
                            <div class="mb-3">
                                <label class="form-label fw-bold">Deskripsi Penjelasan (Opsional)</label>
                                <textarea class="form-control @error('statusDesc') is-invalid @enderror" wire:model="statusDesc" rows="2"
                                    placeholder="Jelaskan apa yang sedang terjadi pada tahap status ini..."></textarea>
                                @error('statusDesc')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Color Selection Palette --}}
                            <div class="mb-3">
                                <label class="form-label fw-bold">Pilih Warna Badge &amp; Card <span class="text-danger">*</span></label>
                                <div class="d-flex flex-wrap gap-2 pt-1">
                                    @foreach ($colorOptions as $opt)
                                        <button type="button"
                                            class="btn btn-sm d-inline-flex align-items-center gap-1.5 rounded-pill px-3 py-1.5 transition-all status-color-pill status-color-pill-{{ $opt['value'] }} {{ $statusColor === $opt['value'] ? 'is-selected shadow-sm' : 'opacity-75' }}"
                                            wire:click="selectColor('{{ $opt['value'] }}')"
                                            wire:loading.attr="disabled"
                                            wire:target="selectColor('{{ $opt['value'] }}')">
                                            <span class="rounded-circle" style="width: 12px; height: 12px; background: {{ $opt['hex'] }};"></span>
                                            <span class="fw-bold" style="font-size: 12px;">{{ $opt['label'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                                @error('statusColor')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Icon Selection Preset --}}
                            <div class="mb-3">
                                <label class="form-label fw-bold">Pilih Icon Status <span class="text-danger">*</span></label>
                                <div class="input-group mb-2">
                                    <span class="input-group-text">
                                        <i class="{{ $statusIcon ?: 'fas fa-icons' }} text-primary"></i>
                                    </span>
                                    <input type="text" class="form-control" wire:model.live="statusIcon" placeholder="fas fa-check-circle">
                                </div>
                                <div class="d-flex flex-wrap gap-1.5 p-2 rounded border status-icon-preset-box"
                                    style="max-height: 120px; overflow-y: auto;">
                                    @foreach ($iconPresets as $icClass => $icName)
                                        <button type="button"
                                            class="btn btn-xs rounded-pill d-inline-flex align-items-center gap-1 {{ $statusIcon === $icClass ? 'btn-primary' : 'btn-outline-secondary' }}"
                                            wire:click="selectIcon('{{ $icClass }}')"
                                            title="{{ $icName }}">
                                            <i class="{{ $icClass }}"></i>
                                            <span style="font-size: 11px;">{{ $icName }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Order Number --}}
                            <div class="mb-4">
                                <label class="form-label fw-bold">Nomor Urutan SOP <span class="text-danger">*</span></label>
                                <input type="number" class="form-control @error('statusOrder') is-invalid @enderror"
                                    wire:model="statusOrder" min="1">
                                @error('statusOrder')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Buttons --}}
                            <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                                <button type="button" class="btn btn-secondary rounded-pill px-3"
                                    wire:click="$set('showFormModal', false)">
                                    Batal
                                </button>
                                <button type="submit"
                                    wire:loading.attr="disabled"
                                    wire:target="saveStatus"
                                    class="btn btn-primary rounded-pill px-4 shadow-sm d-inline-flex align-items-center gap-1"
                                    style="background: linear-gradient(135deg, #2563eb, #1d4ed8); border: none;">
                                    <span wire:loading.remove wire:target="saveStatus">
                                        <i class="fas fa-save me-1"></i> Simpan Status
                                    </span>
                                    <span wire:loading wire:target="saveStatus" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menyimpan...
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <style>
        .status-flowchart-card,
        .status-table-card,
        .status-modal-content {
            background-color: #ffffff;
        }
        .status-table-head {
            background-color: #f8fafc;
        }
        .status-order-pill {
            background-color: #f1f5f9;
            color: #334155;
            border-color: #cbd5e1 !important;
        }
        .status-modal-backdrop {
            background: rgba(15, 23, 42, 0.6);
            z-index: 1060;
            backdrop-filter: blur(4px);
        }
        .status-icon-preset-box {
            background-color: #f8fafc;
            border-color: #e2e8f0 !important;
        }
        .sop-terminal-section {
            background-color: #fff5f5;
            border-color: #fecaca !important;
        }
        .sop-terminal-card {
            background-color: #ffffff;
            border-color: #fecaca !important;
        }
        .sop-arrow-circle {
            background-color: #ffffff;
            border-color: #cbd5e1 !important;
        }
        .sop-node-tone-primary { background: #eff6ff; border: 1.5px solid #93c5fd; }
        .sop-node-tone-secondary { background: #f8fafc; border: 1.5px solid #cbd5e1; }
        .sop-node-tone-info { background: #f0f9ff; border: 1.5px solid #7dd3fc; }
        .sop-node-tone-success { background: #ecfdf5; border: 1.5px solid #6ee7b7; }
        .sop-node-tone-warning { background: #fffbeb; border: 1.5px solid #fcd34d; }
        .sop-node-tone-danger { background: #fef2f2; border: 1.5px solid #fca5a5; }
        .sop-node-tone-dark { background: #f1f5f9; border: 1.5px solid #94a3b8; }

        .status-color-pill { border: 2px solid #e2e8f0; }
        .status-color-pill-primary { background: #eff6ff; color: #1d4ed8; }
        .status-color-pill-secondary { background: #f8fafc; color: #475569; }
        .status-color-pill-info { background: #f0f9ff; color: #0369a1; }
        .status-color-pill-success { background: #ecfdf5; color: #047857; }
        .status-color-pill-warning { background: #fffbeb; color: #b45309; }
        .status-color-pill-danger { background: #fef2f2; color: #b91c1c; }
        .status-color-pill-dark { background: #f1f5f9; color: #0f172a; }
        .status-color-pill.is-selected { border-color: currentColor; }

        /* 5 Quad-Ancestor Dark Mode Compliance */
        .dark-mode .status-flowchart-card,
        [data-theme="dark"] .status-flowchart-card,
        [data-bs-theme="dark"] .status-flowchart-card,
        html.dark-mode .status-flowchart-card,
        body.dark-mode .status-flowchart-card,
        .dark-mode .status-table-card,
        [data-theme="dark"] .status-table-card,
        [data-bs-theme="dark"] .status-table-card,
        html.dark-mode .status-table-card,
        body.dark-mode .status-table-card,
        .dark-mode .status-modal-content,
        [data-theme="dark"] .status-modal-content,
        [data-bs-theme="dark"] .status-modal-content,
        html.dark-mode .status-modal-content,
        body.dark-mode .status-modal-content {
            background-color: #141c26 !important;
            border-color: #203247 !important;
            color: #cbd5e1 !important;
        }

        .dark-mode .status-flowchart-card .text-dark,
        [data-theme="dark"] .status-flowchart-card .text-dark,
        [data-bs-theme="dark"] .status-flowchart-card .text-dark,
        html.dark-mode .status-flowchart-card .text-dark,
        body.dark-mode .status-flowchart-card .text-dark,
        .dark-mode .status-table-card .text-dark,
        [data-theme="dark"] .status-table-card .text-dark,
        [data-bs-theme="dark"] .status-table-card .text-dark,
        html.dark-mode .status-table-card .text-dark,
        body.dark-mode .status-table-card .text-dark,
        .dark-mode .status-modal-content .text-dark,
        [data-theme="dark"] .status-modal-content .text-dark,
        [data-bs-theme="dark"] .status-modal-content .text-dark,
        html.dark-mode .status-modal-content .text-dark,
        body.dark-mode .status-modal-content .text-dark {
            color: #f1f5f9 !important;
        }

        .dark-mode .status-table-head,
        [data-theme="dark"] .status-table-head,
        [data-bs-theme="dark"] .status-table-head,
        html.dark-mode .status-table-head,
        body.dark-mode .status-table-head,
        .dark-mode .status-icon-preset-box,
        [data-theme="dark"] .status-icon-preset-box,
        [data-bs-theme="dark"] .status-icon-preset-box,
        html.dark-mode .status-icon-preset-box,
        body.dark-mode .status-icon-preset-box,
        .dark-mode .sop-pipeline-container,
        [data-theme="dark"] .sop-pipeline-container,
        [data-bs-theme="dark"] .sop-pipeline-container,
        html.dark-mode .sop-pipeline-container,
        body.dark-mode .sop-pipeline-container {
            background-color: #182230 !important;
            border-color: #253347 !important;
        }

        .dark-mode .service-target-selector-box,
        [data-theme="dark"] .service-target-selector-box,
        [data-bs-theme="dark"] .service-target-selector-box,
        html.dark-mode .service-target-selector-box,
        body.dark-mode .service-target-selector-box {
            background-color: #141c26 !important;
            border-color: #253347 !important;
        }

        .dark-mode .status-order-pill,
        [data-theme="dark"] .status-order-pill,
        [data-bs-theme="dark"] .status-order-pill,
        html.dark-mode .status-order-pill,
        body.dark-mode .status-order-pill,
        .dark-mode .sop-arrow-circle,
        [data-theme="dark"] .sop-arrow-circle,
        [data-bs-theme="dark"] .sop-arrow-circle,
        html.dark-mode .sop-arrow-circle,
        body.dark-mode .sop-arrow-circle {
            background-color: #192534 !important;
            color: #e2e8f0 !important;
            border-color: #2b3d52 !important;
        }

        .dark-mode .sop-node-card,
        [data-theme="dark"] .sop-node-card,
        [data-bs-theme="dark"] .sop-node-card,
        html.dark-mode .sop-node-card,
        body.dark-mode .sop-node-card {
            background-color: #192534 !important;
            border-color: #2b3d52 !important;
            color: #e2e8f0 !important;
        }

        .dark-mode .sop-node-tone-primary,
        [data-theme="dark"] .sop-node-tone-primary,
        [data-bs-theme="dark"] .sop-node-tone-primary,
        html.dark-mode .sop-node-tone-primary,
        body.dark-mode .sop-node-tone-primary { background-color: #152233 !important; border-color: rgba(59, 130, 246, 0.4) !important; }

        .dark-mode .sop-node-tone-info,
        [data-theme="dark"] .sop-node-tone-info,
        [data-bs-theme="dark"] .sop-node-tone-info,
        html.dark-mode .sop-node-tone-info,
        body.dark-mode .sop-node-tone-info { background-color: #132532 !important; border-color: rgba(14, 165, 233, 0.4) !important; }

        .dark-mode .sop-node-tone-success,
        [data-theme="dark"] .sop-node-tone-success,
        [data-bs-theme="dark"] .sop-node-tone-success,
        html.dark-mode .sop-node-tone-success,
        body.dark-mode .sop-node-tone-success { background-color: #13271f !important; border-color: rgba(16, 185, 129, 0.4) !important; }

        .dark-mode .sop-node-tone-warning,
        [data-theme="dark"] .sop-node-tone-warning,
        [data-bs-theme="dark"] .sop-node-tone-warning,
        html.dark-mode .sop-node-tone-warning,
        body.dark-mode .sop-node-tone-warning { background-color: #282012 !important; border-color: rgba(245, 158, 11, 0.4) !important; }

        .dark-mode .sop-node-tone-danger,
        [data-theme="dark"] .sop-node-tone-danger,
        [data-bs-theme="dark"] .sop-node-tone-danger,
        html.dark-mode .sop-node-tone-danger,
        body.dark-mode .sop-node-tone-danger { background-color: #27161b !important; border-color: rgba(239, 68, 68, 0.4) !important; }

        .dark-mode .sop-terminal-section,
        [data-theme="dark"] .sop-terminal-section,
        [data-bs-theme="dark"] .sop-terminal-section,
        html.dark-mode .sop-terminal-section,
        body.dark-mode .sop-terminal-section {
            background-color: #231419 !important;
            border-color: rgba(239, 68, 68, 0.35) !important;
        }

        .dark-mode .sop-terminal-card,
        [data-theme="dark"] .sop-terminal-card,
        [data-bs-theme="dark"] .sop-terminal-card,
        html.dark-mode .sop-terminal-card,
        body.dark-mode .sop-terminal-card {
            background-color: #141c26 !important;
            border-color: #2b3d52 !important;
        }

        .dark-mode .status-color-pill,
        [data-theme="dark"] .status-color-pill,
        [data-bs-theme="dark"] .status-color-pill,
        html.dark-mode .status-color-pill,
        body.dark-mode .status-color-pill {
            background-color: #192534 !important;
            border-color: #2b3d52 !important;
            color: #e2e8f0 !important;
        }
        .service-target-selector-box {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
        }
        .status-action-dropdown {
            z-index: 1065 !important;
        }
        .dark-mode .status-action-dropdown,
        [data-theme="dark"] .status-action-dropdown,
        [data-bs-theme="dark"] .status-action-dropdown,
        html.dark-mode .status-action-dropdown,
        body.dark-mode .status-action-dropdown {
            background-color: #192534 !important;
            border-color: #2b3d52 !important;
        }
        .dark-mode .status-action-dropdown .dropdown-item,
        [data-theme="dark"] .status-action-dropdown .dropdown-item,
        [data-bs-theme="dark"] .status-action-dropdown .dropdown-item,
        html.dark-mode .status-action-dropdown .dropdown-item,
        body.dark-mode .status-action-dropdown .dropdown-item {
            color: #cbd5e1 !important;
        }
        .dark-mode .status-action-dropdown .dropdown-item:hover,
        [data-theme="dark"] .status-action-dropdown .dropdown-item:hover,
        [data-bs-theme="dark"] .status-action-dropdown .dropdown-item:hover,
        html.dark-mode .status-action-dropdown .dropdown-item:hover,
        body.dark-mode .status-action-dropdown .dropdown-item:hover {
            background-color: rgba(59, 130, 246, 0.16) !important;
            color: #ffffff !important;
        }
        .dark-mode .service-target-selector-box .text-dark,
        [data-theme="dark"] .service-target-selector-box .text-dark,
        [data-bs-theme="dark"] .service-target-selector-box .text-dark,
        html.dark-mode .service-target-selector-box .text-dark,
        body.dark-mode .service-target-selector-box .text-dark {
            color: #f1f5f9 !important;
        }
    </style>
</div>
