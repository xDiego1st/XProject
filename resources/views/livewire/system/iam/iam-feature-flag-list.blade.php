<div class="nk-content-body" wire:init="loadDataInit">
    @include('livewire.system.iam.partials.iam-styles')

    <div class="sec-main-content-wrap">
        <!-- ========================================================================= -->
        <!-- 1. TOP HERO BANNER                                                        -->
        <!-- ========================================================================= -->
        <div class="sec-hero-banner p-3 p-md-4 mb-4 text-white position-relative">
            <div class="sec-hero-glow" aria-hidden="true"></div>
            <div class="row align-items-center g-3 position-relative" style="z-index: 2;">
                <div class="col-lg-7">
                    <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                        <x-custom.badge.live-status color="emerald" theme="light" label="RUNTIME TOGGLE • DYNAMIC GOVERNANCE" />
                        <span class="badge bg-dark bg-opacity-50 text-white-50 border border-white border-opacity-10 px-2.5 py-1 rounded-pill small">
                            <em class="icon ni ni-flag me-1 text-teal"></em>Runtime Toggles Active
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <h2 class="text-white fw-bold mb-0" style="font-size: clamp(1.3rem, 2.8vw, 1.85rem);">
                            Feature Flags &amp; Runtime Toggles
                        </h2>
                        <x-custom.tooltip-hint light text="Feature Flag Rollout memungkinkan Anda menyalakan atau mematikan fitur aplikasi seketika maupun bertahap untuk peran/pengguna tertentu tanpa mengubah kode program." />
                    </div>
                    <p class="text-white-50 mb-0 small" style="line-height: 1.5;">
                        Pusat kendali status aktif/nonaktif fitur sistem secara real-time, rilis bertahap (canary), dan aturan pengecualian (override) per peran atau pengguna tanpa perlu redeploy kode.
                    </p>
                </div>
                <div class="col-lg-5 text-lg-end">
                    <div class="d-flex align-items-center justify-content-lg-end gap-2 flex-wrap">
                        <span class="d-inline-flex"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="Daftarkan saklar fitur baru untuk mengendalikan modul aplikasi">
                            <x-custom.button variant="primary" icon="ni-plus" data-bs-toggle="modal" data-bs-target="#modalAddFlag">
                                Tambah Feature Flag
                            </x-custom.button>
                        </span>
                        <a href="{{ route('admin.iam.access.index') }}"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="Buka matriks hak akses peran (Role Matrix)"
                            class="btn btn-sm btn-outline-light text-white rounded-pill px-3">
                            <em class="icon ni ni-shield-check text-success me-1"></em>
                            <span>Role Matrix</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- 2. QUICK NAVIGATION TABS                                                  -->
        <!-- ========================================================================= -->
        @include('livewire.system.iam.partials.iam-navigation', ['active' => 'feature-flags'])

        @if (! $readyToLoad)
            <x-custom.shimmer.metric-cards :count="4" class="mb-4" />
            <x-custom.shimmer.table :rows="6" :cols="6" />
        @else
        <!-- ========================================================================= -->
        <!-- 3. TOP METRIC STATS                                                       -->
        <!-- ========================================================================= -->
        <div class="row g-3 mb-4">
            <!-- Metric 1: Total Flags -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-indigo p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Total Feature Flags</span>
                            <div class="d-flex align-items-baseline gap-2 mt-1">
                                <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.4rem, 2.5vw, 1.85rem);">
                                    {{ $totalFlags }}
                                </h3>
                                <span class="badge bg-indigo-dim text-indigo rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;">
                                    Toggles
                                </span>
                            </div>
                        </div>
                        <div class="sec-icon-circle" style="background: linear-gradient(135deg, #4f46e5, #6366f1);">
                            <em class="icon ni ni-flag"></em>
                        </div>
                    </div>
                    <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                        Status: <strong class="text-dark">Registri Fitur Sistem</strong>
                    </div>
                </div>
            </div>

            <!-- Metric 2: Active Flags -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-emerald p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Flags Aktif (Global ON)</span>
                            <div class="d-flex align-items-baseline gap-2 mt-1">
                                <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.4rem, 2.5vw, 1.85rem);">
                                    {{ $activeFlags }}
                                </h3>
                                <span class="badge bg-success-dim text-success rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;">
                                    Aktif
                                </span>
                            </div>
                        </div>
                        <div class="sec-icon-circle" style="background: linear-gradient(135deg, #059669, #10b981);">
                            <em class="icon ni ni-check-circle"></em>
                        </div>
                    </div>
                    <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                        Cakupan: <strong class="text-success">Rilis Terbuka Seluruh Akses</strong>
                    </div>
                </div>
            </div>

            <!-- Metric 3: Target Scopes -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-amber p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Target Khusus (Scopes)</span>
                            <div class="d-flex align-items-baseline gap-2 mt-1">
                                <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.4rem, 2.5vw, 1.85rem);">
                                    {{ $totalTargets }}
                                </h3>
                                <span class="badge bg-warning-dim text-warning rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;">
                                    Aturan
                                </span>
                            </div>
                        </div>
                        <div class="sec-icon-circle" style="background: linear-gradient(135deg, #d97706, #f59e0b);">
                            <em class="icon ni ni-target"></em>
                        </div>
                    </div>
                    <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                        Pengecualian: <strong class="text-warning">Aturan Role / User Spesifik</strong>
                    </div>
                </div>
            </div>

            <!-- Metric 4: Inactive Flags -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-rose p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Flags Non-Aktif (OFF)</span>
                            <div class="d-flex align-items-baseline gap-2 mt-1">
                                <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.4rem, 2.5vw, 1.85rem);">
                                    {{ $inactiveFlags }}
                                </h3>
                                <span class="badge bg-danger-dim text-danger rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;">
                                    Mati
                                </span>
                            </div>
                        </div>
                        <div class="sec-icon-circle" style="background: linear-gradient(135deg, #e11d48, #f43f5e);">
                            <em class="icon ni ni-cross-circle"></em>
                        </div>
                    </div>
                    <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                        Proteksi: <strong class="text-danger">Akses Ditutup Sementara</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- 4. DATA TABLE SECTION CARD                                                -->
        <!-- ========================================================================= -->
        <div class="sec-section-card mb-4" x-data="{ showFilters: @entangle('showFilters'), showSearch: false }">
            <!-- Card Header -->
            <div class="sec-card-header sec-header-emerald p-3 p-md-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="sec-icon-circle" style="background: linear-gradient(135deg, #0d9488, #14b8a6); width: 40px; height: 40px; font-size: 18px;">
                        <em class="icon ni ni-flag-fill"></em>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-0 fs-6">Daftar Feature Flags &amp; Runtime Switches</h5>
                        <span class="small text-muted" style="font-size: 12px;">
                            Kelola saklar aktivasi modul, target pengguna atau peran khusus, dan rilis fitur terencana.
                        </span>
                    </div>
                </div>

                <!-- Right Tools -->
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <!-- Bulk Action Dropdown if selection exists -->
                    @if(count($selected) > 0)
                        <div class="d-flex align-items-center gap-1 p-1 rounded-pill border shadow-xs">
                            <span class="badge bg-primary text-white rounded-pill px-2 py-1 small">
                                {{ count($selected) }} Terpilih
                            </span>
                            <div class="bulk-select-wrap" style="width: 160px;" wire:ignore>
                                <select id="selectBulkAction_{{ $this->getId() }}" class="form-select form-select-xs js-select2"
                                    data-search="off" data-placeholder="Aksi Massal" wire:model="bulkAction"
                                    data-csp-selectbox-id="selectBulkAction_{{ $this->getId() }}" data-csp-selectbox-model="bulkAction" data-csp-selectbox-defer="false">
                                    <option value="">Aksi Massal</option>
                                    @role(['SUPER-ADMIN'])
                                        <option value="delete">Hapus Terpilih</option>
                                    @endrole
                                </select>
                            </div>
                            <button type="button"
                                class="btn btn-xs btn-primary rounded-pill px-2"
                                @click.prevent="$confirmBulkAction($wire, 'Yakin ingin menghapus feature flag yang dipilih?')"
                                wire:loading.attr="disabled"
                                wire:target="bulkButton">
                                <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
                                <span wire:loading wire:target="bulkButton" style="display: none;">
                                    <span class="spinner-border spinner-border-sm"></span>
                                </span>
                            </button>
                        </div>
                    @endif

                    <!-- Filter Toggle Button -->
                    <button type="button" 
                            class="sec-pill-btn d-inline-flex align-items-center gap-1.5" 
                            :class="{ 'active': showFilters }"
                            data-bs-toggle="tooltip"
                            data-bs-title="Saring daftar feature flag berdasarkan kategori atau status aktif"
                            @click.prevent="showFilters = !showFilters">
                        <em class="icon ni ni-filter"></em>
                        <span>Filter</span>
                    </button>

                    <!-- Per Page Dropdown -->
                    <div class="dropdown">
                        <button type="button" class="sec-pill-btn dropdown-toggle d-inline-flex align-items-center gap-1" data-bs-toggle="dropdown">
                            <em class="icon ni ni-setting"></em>
                            <span>{{ $perPage }} Data</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end border rounded-12 p-1 shadow-sm">
                            <a class="dropdown-item rounded-8 py-1.5 small {{ $perPage == 10 ? 'active fw-bold' : '' }}" href="#" wire:click.prevent="$set('perPage', 10)">10 Baris</a>
                            <a class="dropdown-item rounded-8 py-1.5 small {{ $perPage == 20 ? 'active fw-bold' : '' }}" href="#" wire:click.prevent="$set('perPage', 20)">20 Baris</a>
                            <a class="dropdown-item rounded-8 py-1.5 small {{ $perPage == 50 ? 'active fw-bold' : '' }}" href="#" wire:click.prevent="$set('perPage', 50)">50 Baris</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Search & Filter Bar -->
            <div class="p-3 border-bottom border-light-subtle bg-light bg-opacity-40">
                <div class="row g-2 align-items-center">
                    <div class="col-md-6 col-lg-5">
                        <div class="form-control-wrap position-relative">
                            <div class="form-icon form-icon-left text-muted">
                                <em class="icon ni ni-search"></em>
                            </div>
                            <input wire:model.live.debounce.300ms="search" 
                                   type="text" 
                                   class="form-control sec-input ps-5" 
                                   placeholder="Cari berdasarkan nama fitur atau key...">
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-7 text-md-end">
                        <span class="text-muted small">
                            Menampilkan <strong class="text-dark">{{ $data->total() }}</strong> total feature flag
                        </span>
                    </div>
                </div>
            </div>

            <!-- Collapsible Table Filter Panel -->
            <div x-show="showFilters" style="display: none;" x-transition class="p-3 border-bottom border-light-subtle">
                <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Feature Flags" icon="ni-filter-fill" />
            </div>

            <!-- Table Responsive Body -->
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3 text-center" style="width: 44px;">
                                <div class="custom-control custom-control-sm custom-checkbox notext">
                                    <input type="checkbox" class="custom-control-input" id="uid-all" wire:model.live="selectAll">
                                    <label class="custom-control-label" for="uid-all"></label>
                                </div>
                            </th>
                            <th style="min-width: 250px;">Key / Nama Fitur</th>
                            <th style="min-width: 130px;">Kategori</th>
                            <th style="min-width: 160px;">
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span>Target Spesifik</span>
                                    <x-custom.tooltip-hint text="Jumlah aturan pengecualian khusus yang memaksa fitur menyala atau mati bagi peran atau pengguna tertentu." />
                                </span>
                            </th>
                            <th style="min-width: 150px;">
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span>Status Global</span>
                                    <x-custom.tooltip-hint text="Saklar utama fitur untuk seluruh pengguna secara umum apabila tidak ada aturan pengecualian target khusus." />
                                </span>
                            </th>
                            <th class="text-end pe-3" style="min-width: 110px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data as $flag)
                            <tr wire:key="flag-row-{{ $flag->id }}">
                                <!-- Checkbox -->
                                <td class="ps-3 text-center">
                                    <div class="custom-control custom-control-sm custom-checkbox notext">
                                        <input type="checkbox" class="custom-control-input" id="uid-{{ $flag->id }}" wire:model.live="selected" value="{{ $flag->id }}">
                                        <label class="custom-control-label" for="uid-{{ $flag->id }}"></label>
                                    </div>
                                </td>

                                <!-- Fitur & Key -->
                                <td>
                                    <div class="d-flex align-items-center gap-2.5">
                                        <div class="sec-icon-circle" style="width: 34px; height: 34px; font-size: 14px; background: {{ $flag->is_enabled ? 'linear-gradient(135deg, #0d9488, #14b8a6)' : 'linear-gradient(135deg, #64748b, #94a3b8)' }}; flex-shrink: 0;">
                                            <em class="icon ni ni-flag"></em>
                                        </div>
                                        <div>
                                            <a href="{{ route('admin.iam.feature-flags.show', $flag->id) }}" class="fw-bold text-dark d-block text-decoration-none">
                                                {{ $flag->display_name }}
                                            </a>
                                            <div class="d-flex align-items-center gap-1.5 mt-0.5">
                                                <span class="badge bg-light text-dark font-monospace border px-1.5 py-0.5" style="font-size: 11px;">
                                                    {{ $flag->key }}
                                                </span>
                                                @if($flag->description)
                                                    <span class="text-muted small text-truncate d-none d-md-inline" style="max-width: 280px;" title="{{ $flag->description }}">
                                                        • {{ $flag->description }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Kategori -->
                                <td>
                                    <span class="badge rounded-pill bg-info-subtle text-info border border-info-subtle px-2.5 py-1 small fw-semibold">
                                        {{ Str::ucfirst($flag->category) }}
                                    </span>
                                </td>

                                <!-- Target Spesifik -->
                                <td>
                                    <a href="{{ route('admin.iam.feature-flags.show', $flag->id) }}" class="badge rounded-pill {{ $flag->targets_count > 0 ? 'bg-warning-subtle text-warning border border-warning-subtle' : 'bg-light text-muted border' }} px-2.5 py-1 text-decoration-none d-inline-flex align-items-center gap-1">
                                        <em class="icon ni ni-target"></em>
                                        <span>{{ $flag->targets_count }} Aturan Target</span>
                                    </a>
                                </td>

                                <!-- Status Global Switch -->
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" 
                                                   class="custom-control-input" 
                                                   id="flag-switch-{{ $flag->id }}" 
                                                   {{ $flag->is_enabled ? 'checked' : '' }} 
                                                   wire:click="toggleFlag({{ $flag->id }})">
                                            <label class="custom-control-label fw-bold small {{ $flag->is_enabled ? 'text-success' : 'text-muted' }}" for="flag-switch-{{ $flag->id }}">
                                                {{ $flag->is_enabled ? 'ON (Aktif)' : 'OFF (Mati)' }}
                                            </label>
                                        </div>
                                    </div>
                                </td>

                                <!-- Aksi -->
                                <td class="text-end pe-3">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <a href="{{ route('admin.iam.feature-flags.show', $flag->id) }}"
                                            class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="Kelola aturan pengecualian target role atau pengguna"
                                            aria-label="Kelola Target Overrides">
                                            <em class="icon ni ni-eye"></em>
                                        </a>
                                        <div class="dropdown d-inline-block">
                                            <button type="button"
                                                class="btn btn-xs btn-icon btn-outline-secondary rounded-circle"
                                                data-bs-toggle="dropdown"
                                                data-tooltip="Opsi lanjutan untuk feature flag ini"
                                                data-bs-placement="top"
                                                aria-label="Menu aksi flag">
                                                <em class="icon ni ni-more-v"></em>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-end border rounded-12 p-1 shadow-sm">
                                                <a class="dropdown-item rounded-8 py-1.5 small text-primary" href="{{ route('admin.iam.feature-flags.show', $flag->id) }}">
                                                    <em class="icon ni ni-eye me-1.5"></em>
                                                    <span>Kelola Target Overrides</span>
                                                </a>
                                                <div class="dropdown-divider my-1"></div>
                                                <button type="button"
                                                    class="dropdown-item rounded-8 py-1.5 small text-danger"
                                                    @click.prevent="$confirmAction($wire, 'deleteFlag', {{ $flag->id }}, 'Yakin ingin menghapus feature flag &quot;{{ addslashes($flag->display_name) }}&quot;? Seluruh target override yang terkait akan ikut dihapus.', true)"
                                                    wire:loading.attr="disabled"
                                                    wire:target="deleteFlag({{ $flag->id }})">
                                                    <span wire:loading.remove wire:target="deleteFlag({{ $flag->id }})">
                                                        <em class="icon ni ni-trash me-1.5"></em>
                                                        <span>Hapus Flag</span>
                                                    </span>
                                                    <span wire:loading wire:target="deleteFlag({{ $flag->id }})" style="display: none;">
                                                        <span class="spinner-border spinner-border-sm me-1.5"></span>Menghapus...
                                                    </span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-custom.table.empty-state
                                colspan="6"
                                icon="ni-flag"
                                title="Tidak Ada Feature Flag Ditemukan"
                                description="Belum ada data feature flag yang sesuai dengan pencarian atau filter Anda.">
                                <x-custom.button variant="primary" icon="ni-plus" data-bs-toggle="modal" data-bs-target="#modalAddFlag">
                                    Tambah Feature Flag Pertama
                                </x-custom.button>
                            </x-custom.table.empty-state>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Card Footer Pagination -->
            <x-custom.table.pagination :paginator="$data" />
        </div>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- 5. MODAL TAMBAH FEATURE FLAG                                              -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="modalAddFlag" wire:ignore.self tabindex="-1" aria-labelledby="modalAddFlagLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content ff-modal-content rounded-16 border-0 shadow-lg">
                <div class="modal-header border-bottom border-light-subtle p-3 p-md-4">
                    <div class="d-flex align-items-center gap-2.5">
                        <div class="sec-icon-circle" style="width: 36px; height: 36px; font-size: 16px; background: linear-gradient(135deg, #0d9488, #14b8a6);">
                            <em class="icon ni ni-flag"></em>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-dark mb-0 fs-6" id="modalAddFlagLabel">Tambah Feature Flag Baru</h5>
                            <span class="small text-muted" style="font-size: 11.5px;">Daftarkan saklar fitur runtime baru ke dalam sistem IAM</span>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form wire:submit.prevent="saveFlag">
                    <div class="modal-body p-3 p-md-4">
                        <!-- Key -->
                        <div class="form-group mb-3">
                            <label class="form-label fw-bold small text-dark d-inline-flex align-items-center gap-1" for="flagKey">
                                <span>Flag Key (Unik Identitas Sistem) <span class="text-danger">*</span></span>
                                <x-custom.tooltip-hint text="Kode pengenal teknis yang dipakai aplikasi untuk memeriksa status aktif fitur ini (contoh: module.analytics)." />
                            </label>
                            <div class="form-control-wrap">
                                <input type="text" 
                                       class="form-control sec-input font-monospace @error('key') is-invalid @enderror" 
                                       id="flagKey" 
                                       wire:model="key" 
                                       placeholder="contoh: module.analytics, enable_2fa_enforcement">
                            </div>
                            @error('key')
                                <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                            @enderror
                            <span class="form-text text-muted small" style="font-size: 11px;">Gunakan format snake_case atau dot tanpa spasi.</span>
                        </div>

                        <!-- Display Name -->
                        <div class="form-group mb-3">
                            <label class="form-label fw-bold small text-dark" for="flagDisplayName">
                                Nama Tampilan Fitur <span class="text-danger">*</span>
                            </label>
                            <div class="form-control-wrap">
                                <input type="text" 
                                       class="form-control sec-input @error('display_name') is-invalid @enderror" 
                                       id="flagDisplayName" 
                                       wire:model="display_name" 
                                       placeholder="contoh: Modul Analitik Pelaporan">
                            </div>
                            @error('display_name')
                                <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Category -->
                        <div class="form-group mb-3">
                            <label class="form-label fw-bold small text-dark" for="flagCategory">
                                Kategori Modul <span class="text-danger">*</span>
                            </label>
                            <div class="form-control-wrap">
                                <input type="text" 
                                       class="form-control sec-input @error('category') is-invalid @enderror" 
                                       id="flagCategory" 
                                       wire:model="category" 
                                       placeholder="contoh: core, module, security, beta">
                            </div>
                            @error('category')
                                <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Description -->
                        <div class="form-group mb-3">
                            <label class="form-label fw-bold small text-dark" for="flagDescription">
                                Deskripsi Fitur
                            </label>
                            <div class="form-control-wrap">
                                <textarea class="form-control sec-input @error('description') is-invalid @enderror" 
                                          id="flagDescription" 
                                          wire:model="description" 
                                          rows="3" 
                                          style="height: auto;"
                                          placeholder="Tuliskan tujuan fungsional fitur dan dampak pengaktifan saklar ini..."></textarea>
                            </div>
                            @error('description')
                                <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Switch Global Status Awal -->
                        <div class="form-group p-3 rounded-12 border border-light-subtle bg-light bg-opacity-50">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <label class="form-label fw-bold small text-dark mb-0" for="flagIsEnabled">Status Global Awal</label>
                                    <div class="small text-muted" style="font-size: 11.5px;">Bila ON, fitur langsung dapat diakses sesuai izin role.</div>
                                </div>
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="flagIsEnabled" wire:model="is_enabled">
                                    <label class="custom-control-label fw-bold small {{ $is_enabled ? 'text-success' : 'text-muted' }}" for="flagIsEnabled">
                                        {{ $is_enabled ? 'ON' : 'OFF' }}
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer border-top border-light-subtle p-3 p-md-4 d-flex justify-content-between">
                        <button type="button" class="btn btn-outline-light rounded-pill px-3" data-bs-dismiss="modal">
                            Batal
                        </button>
                        <x-custom.button variant="primary" icon="ni-check" type="submit" loading="saveFlag">
                            Simpan Feature Flag
                        </x-custom.button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        .ff-modal-content {
            background: #ffffff;
        }
        .dark-mode .ff-modal-content,
        [data-theme="dark"] .ff-modal-content,
        [data-bs-theme="dark"] .ff-modal-content,
        html.dark-mode .ff-modal-content,
        body.dark-mode .ff-modal-content {
            background: #141c26 !important;
            border-color: #203247 !important;
            color: #cbd5e1 !important;
        }
    </style>
</div>
