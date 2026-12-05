<div class="nk-content-body" wire:init="loadDataInit">
    @include('livewire.system.iam.partials.iam-styles')

    <div class="sec-main-content-wrap">
        @if (!($isEmbedded ?? false))
            <!-- ========================================================================= -->
            <!-- 1. TOP HERO BANNER                                                        -->
            <!-- ========================================================================= -->
            <div class="sec-hero-banner p-3 p-md-4 mb-4 text-white position-relative">
                <div class="sec-hero-glow" aria-hidden="true"></div>
                <div class="row align-items-center g-3 position-relative" style="z-index: 2;">
                    <div class="col-lg-7">
                        <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                            <x-custom.badge.live-status theme="light" color="emerald" label="PERMISSION CATALOG • SYSTEM REGISTRY ACTIVE" />
                            <span class="badge bg-dark bg-opacity-50 text-white-50 border border-white border-opacity-10 px-2-5 py-1 rounded-pill small">
                                <em class="icon ni ni-lock-alt me-1 text-success"></em>Centralized Authorization
                            </span>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                            <h2 class="text-white fw-bold mb-0" style="font-size: clamp(1.3rem, 2.8vw, 1.85rem);">
                                Katalog Izin (Permissions Catalog)
                            </h2>
                            <x-custom.tooltip-hint light text="Daftar kamus seluruh kode izin fitur di dalam sistem beserta kategori modul, tingkat risiko keamanan, dan peran yang memegangnya." />
                        </div>
                        <p class="text-white-50 mb-0 small" style="line-height: 1.5;">
                            Daftar seluruh hak akses terdaftar di sistem. Dikelompokkan berdasarkan modul aplikasi, tingkat sensitivitas risiko, dan relasi peran pemegang hak akses.
                        </p>
                    </div>
                    <div class="col-lg-5 text-lg-end">
                        <div class="d-flex align-items-center justify-content-lg-end gap-2 flex-wrap">
                            <a href="{{ route('admin.iam.permission-groups.index') }}" wire:navigate
                               data-bs-toggle="tooltip" data-bs-placement="bottom"
                               data-bs-title="Kelola daftar kategori modul untuk mengelompokkan kode izin"
                               class="btn btn-sm btn-white btn-outline-light rounded-pill px-3 shadow-sm">
                                <em class="icon ni ni-layers text-primary me-1"></em>
                                <span>Kelompok Izin</span>
                            </a>
                            <a href="{{ route('admin.iam.access.index') }}" wire:navigate
                               data-bs-toggle="tooltip" data-bs-placement="bottom"
                               data-bs-title="Buka matriks centang hak akses berdasarkan peran jabatan"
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
            @include('livewire.system.iam.partials.iam-navigation', ['active' => 'permissions'])
        @endif

        @if (! $readyToLoad)
            @if (!($isEmbedded ?? false))
                <x-custom.shimmer.metric-cards :count="4" class="mb-4" />
            @endif
            <x-custom.shimmer.table :rows="8" :cols="5" />
        @else
            @if (!($isEmbedded ?? false))
            <!-- ========================================================================= -->
            <!-- 3. TOP METRIC STATS                                                       -->
            <!-- ========================================================================= -->
            <div class="row g-3 mb-4">
                <!-- Metric 1: Total Permissions -->
                <div class="col-6 col-lg-3">
                    <div class="sec-stat-card sec-card-indigo p-3 p-md-4 h-100">
                        <div class="d-flex align-items-start justify-content-between mb-2">
                            <div>
                                <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Total Izin Sistem</span>
                                <div class="d-flex align-items-baseline gap-2 mt-1">
                                    <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.4rem, 2.5vw, 1.85rem);">
                                        {{ $totalPermissions }}
                                    </h3>
                                    <span class="badge bg-indigo-dim text-indigo rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;">
                                        Item
                                    </span>
                                </div>
                            </div>
                            <div class="sec-icon-circle" style="background: linear-gradient(135deg, #4f46e5, #6366f1);">
                                <em class="icon ni ni-grid-sq"></em>
                            </div>
                        </div>
                        <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                            Status: <strong class="text-dark">Katalog Otorisasi Global</strong>
                        </div>
                    </div>
                </div>

                <!-- Metric 2: Total Groups -->
                <div class="col-6 col-lg-3">
                    <div class="sec-stat-card sec-card-cyan p-3 p-md-4 h-100">
                        <div class="d-flex align-items-start justify-content-between mb-2">
                            <div>
                                <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Kelompok Modul</span>
                                <div class="d-flex align-items-baseline gap-2 mt-1">
                                    <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.4rem, 2.5vw, 1.85rem);">
                                        {{ $totalGroups }}
                                    </h3>
                                    <span class="badge bg-info-dim text-info rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;">
                                        Modul
                                    </span>
                                </div>
                            </div>
                            <div class="sec-icon-circle" style="background: linear-gradient(135deg, #0284c7, #06b6d4);">
                                <em class="icon ni ni-layers"></em>
                            </div>
                        </div>
                        <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                            Kategori: <strong class="text-dark">Struktur Modul Terkelola</strong>
                        </div>
                    </div>
                </div>

                <!-- Metric 3: High-Risk Permissions -->
                <div class="col-6 col-lg-3">
                    <div class="sec-stat-card sec-card-rose p-3 p-md-4 h-100">
                        <div class="d-flex align-items-start justify-content-between mb-2">
                            <div>
                                <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Sensitif / High-Risk</span>
                                <div class="d-flex align-items-baseline gap-2 mt-1">
                                    <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.4rem, 2.5vw, 1.85rem);">
                                        {{ $highRiskCount }}
                                    </h3>
                                    <span class="badge bg-danger-dim text-danger rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;">
                                        Kritis
                                    </span>
                                </div>
                            </div>
                            <div class="sec-icon-circle" style="background: linear-gradient(135deg, #e11d48, #ea580c);">
                                <em class="icon ni ni-shield-alert"></em>
                            </div>
                        </div>
                        <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                            Aksi: <strong class="text-danger">Delete, Manage &amp; Security</strong>
                        </div>
                    </div>
                </div>

                <!-- Metric 4: Uncategorized Permissions -->
                <div class="col-6 col-lg-3">
                    <div class="sec-stat-card sec-card-amber p-3 p-md-4 h-100">
                        <div class="d-flex align-items-start justify-content-between mb-2">
                            <div>
                                <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Belum Terkategori</span>
                                <div class="d-flex align-items-baseline gap-2 mt-1">
                                    <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.4rem, 2.5vw, 1.85rem);">
                                        {{ $uncategorizedCount }}
                                    </h3>
                                    <span class="badge {{ $uncategorizedCount > 0 ? 'bg-warning text-dark' : 'bg-success text-white' }} rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;">
                                        {{ $uncategorizedCount > 0 ? 'Perlu Grup' : 'Semua Terpetakan' }}
                                    </span>
                                </div>
                            </div>
                            <div class="sec-icon-circle" style="background: linear-gradient(135deg, #d97706, #f59e0b);">
                                <em class="icon ni ni-folder"></em>
                            </div>
                        </div>
                        <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                            Status: <strong class="text-dark">{{ $uncategorizedCount === 0 ? 'Optimal 100%' : 'Ada Izin Baru' }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- ========================================================================= -->
        <!-- 4. PERMISSIONS CATALOG TABLE                                              -->
        <!-- ========================================================================= -->
        <div class="sec-section-card mb-4" x-data="{ showFilters: @entangle('showFilters'), showSearch: false }">
            <!-- Card Header -->
            <div class="sec-card-header sec-header-indigo">
                <div class="d-flex align-items-center gap-2">
                    <div class="sec-icon-circle" style="width: 32px; height: 32px; font-size: 15px; background: linear-gradient(135deg, #4f46e5, #6366f1);">
                        <em class="icon ni ni-grid-sq"></em>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-0 fs-15px">Daftar Katalog Izin</h5>
                        <div class="small text-muted fs-11px">Terdapat {{ $data->total() }} izin terdaftar dalam sistem</div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <!-- Search Input -->
                    <div class="form-control-wrap" style="min-width: 250px;">
                        <div class="form-icon form-icon-left">
                            <em class="icon ni ni-search text-muted"></em>
                        </div>
                        <input type="text"
                               class="form-control form-control-sm rounded-pill sec-input"
                               style="height: 38px;"
                               placeholder="Cari izin / nama / kode..."
                               wire:model.live.debounce.300ms="search">
                    </div>

                    <!-- Filter Toggle Button -->
                    <button type="button" 
                            class="btn btn-sm btn-icon rounded-pill border {{ $showFilters ? 'btn-primary' : 'btn-outline-light text-dark' }}"
                            @click="showFilters = !showFilters"
                            title="Filter Modul">
                        <em class="icon ni ni-filter"></em>
                    </button>
                </div>
            </div>

            <!-- Filter Panel -->
            <div x-show="showFilters" style="display: none;" x-transition class="p-3 border-bottom bg-light-subtle">
                <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Modul Izin" icon="ni-filter-fill" />
            </div>

            <!-- Table -->
            <div class="p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead class="table-light fs-11px text-muted text-uppercase">
                            <tr>
                                <th class="ps-3 py-3" style="width: 45px;">No</th>
                                <th class="py-3">
                                    <span class="d-inline-flex align-items-center gap-1">
                                        <span>Izin &amp; Kode Teknis</span>
                                        <x-custom.tooltip-hint text="Nama fitur yang mudah dibaca beserta kode teknis internal yang diperiksa oleh sistem keamanan." />
                                    </span>
                                </th>
                                <th class="py-3">Modul / Kelompok</th>
                                <th class="py-3 text-center">
                                    <span class="d-inline-flex align-items-center gap-1">
                                        <span>Tingkat Sensitivitas</span>
                                        <x-custom.tooltip-hint text="High-Risk menandakan aksi berdampak tinggi seperti menghapus data atau mengubah pengaturan sistem; Normal adalah akses lihat atau operasional harian." />
                                    </span>
                                </th>
                                <th class="pe-3 py-3">Digunakan Oleh Role</th>
                            </tr>
                        </thead>
                        <tbody class="fs-13px">
                            @forelse ($data as $index => $perm)
                                <tr wire:key="perm-catalog-{{ $perm->id }}">
                                    <td class="ps-3 text-muted fs-12px">
                                        {{ ($data->currentPage() - 1) * $data->perPage() + $loop->iteration }}
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark fs-13px">{{ $perm->human_label }}</div>
                                        <div class="font-monospace fs-11px text-secondary">{{ $perm->name }}</div>
                                    </td>
                                    <td>
                                        @php
                                            $permGroup = $perm->group;
                                        @endphp
                                        @if ($permGroup)
                                            <span class="badge bg-light text-primary border fs-11px px-2-5 py-1 rounded-pill d-inline-flex align-items-center gap-1">
                                                <em class="icon {{ $permGroup->icon ?? 'ni ni-box' }}"></em>
                                                <span>{{ $permGroup->display_name }}</span>
                                                <button type="button" wire:click.prevent="openCategoryModal({{ $perm->id }})"
                                                        wire:loading.attr="disabled" wire:target="openCategoryModal({{ $perm->id }})"
                                                        class="btn btn-icon btn-xs py-0 px-1 text-primary ms-1"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-title="Pindahkan izin ini ke kelompok modul lain">
                                                    <span wire:loading.remove wire:target="openCategoryModal({{ $perm->id }})"><em class="icon ni ni-edit"></em></span>
                                                    <span wire:loading wire:target="openCategoryModal({{ $perm->id }})" style="display: none;"><span class="spinner-border spinner-border-sm" style="width: 10px; height: 10px;"></span></span>
                                                </button>
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-dim text-secondary border fs-11px px-2-5 py-1 rounded-pill d-inline-flex align-items-center gap-1">
                                                <span>Uncategorized</span>
                                                <button type="button" wire:click.prevent="openCategoryModal({{ $perm->id }})"
                                                        wire:loading.attr="disabled" wire:target="openCategoryModal({{ $perm->id }})"
                                                        class="btn btn-icon btn-xs py-0 px-1 text-secondary ms-1"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-title="Pilih kelompok modul untuk izin ini">
                                                    <span wire:loading.remove wire:target="openCategoryModal({{ $perm->id }})"><em class="icon ni ni-plus"></em></span>
                                                    <span wire:loading wire:target="openCategoryModal({{ $perm->id }})" style="display: none;"><span class="spinner-border spinner-border-sm" style="width: 10px; height: 10px;"></span></span>
                                                </button>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($perm->sensitivity_level === 'High-Risk')
                                            <span class="badge bg-danger-dim text-danger border border-danger-subtle fs-11px px-2-5 py-1 rounded-pill">
                                                <em class="icon ni ni-alert-fill me-0-5"></em> High-Risk
                                            </span>
                                        @elseif ($perm->sensitivity_level === 'Sensitive')
                                            <span class="badge bg-warning-dim text-warning border border-warning-subtle fs-11px px-2-5 py-1 rounded-pill">
                                                Sensitive
                                            </span>
                                        @else
                                            <span class="badge bg-light text-muted border fs-11px px-2-5 py-1 rounded-pill">
                                                Normal
                                            </span>
                                        @endif
                                    </td>
                                    <td class="pe-3">
                                        <div class="d-flex flex-wrap gap-1">
                                            @forelse ($perm->roles as $r)
                                                <x-role-badge :role="$r" />
                                            @empty
                                                <span class="text-muted fs-11px fst-italic">Belum diberikan ke role</span>
                                            @endforelse
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <x-custom.table.empty-state
                                    colspan="5"
                                    icon="ni-grid-sq"
                                    title="Tidak ada permission yang sesuai"
                                    description="Coba gunakan kata kunci pencarian atau sesuaikan filter modul yang lain." />
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-custom.table.pagination :paginator="$data" />
            </div>
        </div>
        @endif

        <!-- ========================================================================= -->
        <!-- 5. CATEGORY MAPPING MODAL                                                 -->
        <!-- ========================================================================= -->
        @if ($showCategoryModal)
            <div class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); z-index: 1050;">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content shadow-2xl border-0 rounded-16 overflow-hidden">
                        <div class="modal-header border-bottom py-3 px-4 bg-light-subtle d-flex align-items-center justify-content-between">
                            <h5 class="modal-title fs-16px fw-bold text-dark mb-0">Atur Kelompok / Modul Permission</h5>
                            <button type="button" class="btn-close" wire:click="closeCategoryModal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-4">
                            @if ($errors->has('category_input'))
                                <div class="alert alert-danger fs-12px mb-3">
                                    {{ $errors->first('category_input') }}
                                </div>
                            @endif

                            <div class="form-group mb-3">
                                <label class="form-label fs-12px fw-bold text-dark">Pilih Kelompok Yang Ada</label>
                                @php
                                    $permGroupSelectOptions = \App\Models\Iam\IamPermissionGroup::orderBy('sort_order')
                                        ->get()
                                        ->map(fn ($g) => ['value' => (string) $g->id, 'label' => $g->display_name])
                                        ->values()
                                        ->all();
                                @endphp
                                <x-custom.forms.select2
                                    model="selectedGroupId"
                                    label="Pilih Kelompok Yang Ada"
                                    placeholder="-- Pilih Kelompok --"
                                    :allow-clear="true"
                                    :data="$permGroupSelectOptions" />
                            </div>

                            <div class="text-center text-muted fs-11px my-2">atau buat baru</div>

                            <div class="form-group mb-4">
                                <label class="form-label fs-12px fw-bold text-dark">Nama Kelompok Baru</label>
                                <input type="text" class="form-control sec-input" style="height: 42px;" placeholder="Contoh: Manajemen Laporan" wire:model="newGroupName">
                            </div>

                            <div class="d-flex align-items-center justify-content-end gap-2">
                                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" wire:click="closeCategoryModal">Batal</button>
                                <x-custom.button variant="primary" icon="ni-save" wire:click="saveCategory">Simpan Kelompok</x-custom.button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
