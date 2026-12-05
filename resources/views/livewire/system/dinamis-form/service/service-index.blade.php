<div wire:init="loadDataInit">
    <x-custom.table.executive-header
        theme="blue"
        title="Manajemen Katalog Layanan"
        statusLabel="Katalog & Alur Layanan"
        badge="Service Catalog"
        icon="ni-list-check"
        tooltip="Pusat pengaturan daftar kategori layanan, sub-layanan bertingkat, penautan formulir pendaftaran, serta tahapan proses SOP."
        description="Kelola hierarki kategori layanan, tautan formulir dinamis mandiri, dan alur status SOP terpadu.">
        <x-slot:actions>
            <x-custom.table.header-action-button
                icon="ni-setting-alt"
                label="Status & Alur SOP"
                tooltip="Atur tahapan proses verifikasi dan status penyelesaian permohonan layanan"
                variant="outline-primary"
                :href="route('admin.forms.services.status')" />

            @if ($canManage)
                <x-custom.table.header-action-button
                    icon="ni-plus"
                    label="Tambah Layanan"
                    tooltip="Tambahkan kategori layanan utama atau layanan baru ke dalam katalog"
                    variant="primary"
                    wireClick="$dispatch('createService')"
                    wireTarget="createService" />
            @endif
        </x-slot:actions>

        @if ($hasStandaloneFormsRoute)
            <x-slot:moreActions>
                <x-custom.table.header-more-item
                    icon="ni-file-docs"
                    label="Kelola Form Builder Mandiri"
                    :href="route('admin.forms.index')"
                    data-bs-toggle="tooltip"
                    data-bs-placement="left"
                    data-bs-title="Buka halaman Dynamic Forms Studio untuk merancang template formulir mandiri" />
            </x-slot:moreActions>
        @endif
    </x-custom.table.executive-header>

    {{-- Quick Stats Metric Cards --}}
    @if (! $readyToLoad)
        <x-custom.shimmer.metric-cards :count="3" col="col-md-4 col-sm-6" />
    @else
        <div class="row g-3 mb-4">
            <x-custom.cards.metric-card
                col="col-md-4 col-sm-6"
                title="Total Layanan"
                :value="$totalServices ?? 0"
                subtitle="{{ $activeServices ?? 0 }} Aktif · {{ $totalCategories ?? 0 }} Kategori Induk"
                tooltip="Jumlah keseluruhan kategori layanan, sub-layanan, dan varian yang terdaftar di katalog."
                theme="primary"
                icon="ni-layers" />

            <x-custom.cards.metric-card
                col="col-md-4 col-sm-6"
                title="Alur SOP & Status"
                :value="count($sopSteps ?? []) . ' Tahapan'"
                subtitle="Diajukan · Diproses · Selesai"
                tooltip="Jumlah tahapan proses standar yang dilalui setiap pengajuan layanan dari awal hingga tuntas."
                theme="info"
                icon="ni-flow-alt" />

            <x-custom.cards.metric-card
                col="col-md-4 col-sm-12"
                title="Formulir Terhubung"
                :value="($linkedFormsCount ?? 0) . ' Form'"
                subtitle="Tautan Dinamis & Versi Terpadu"
                tooltip="Jumlah layanan yang sudah dihubungkan dengan formulir digital siap isi."
                theme="success"
                icon="ni-file-docs" />
        </div>
    @endif

    {{-- SOP Workflow Showcase Card --}}
    <div class="nk-block mb-4">
        <div class="card card-bordered shadow-sm overflow-hidden service-sop-showcase-card">
            <div class="card-inner border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <div class="p-2 rounded-3 text-white flex-shrink-0"
                        style="background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);">
                        <em class="icon ni ni-flow-alt fs-5"></em>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-1.5 flex-wrap">
                            <h6 class="mb-0 fw-bold text-dark">Visualisasi Alur Standar SOP &amp; Siklus Hidup Status Layanan</h6>
                            <x-custom.tooltip-hint text="Gambaran urutan tahapan standar operasional prosedur (SOP) yang dilalui berkas pemohon dari pengajuan baru sampai selesai." />
                        </div>
                        <span class="fs-12px text-muted">Seluruh pendaftaran layanan berjalan terpadu melalui {{ count($sopSteps ?? []) }} tahapan alur utama progresif:</span>
                    </div>
                </div>
                <div>
                    <a href="{{ route('admin.forms.services.status') }}"
                        class="btn btn-sm btn-outline-primary shadow-sm d-inline-flex align-items-center gap-1"
                        data-bs-toggle="tooltip"
                        data-bs-title="Buka halaman pengaturan urutan status dan alur SOP layanan">
                        <em class="icon ni ni-setting-alt"></em>
                        <span>Kelola Alur Status SOP</span>
                        <em class="icon ni ni-arrow-right"></em>
                    </a>
                </div>
            </div>
            <div class="card-inner p-3 p-md-4">
                <div class="row g-3">
                    {{-- FASE 1: DIAJUKAN --}}
                    <div class="col-lg-3 col-md-6">
                        <div class="h-100 p-3 rounded-3 border dinamis-sop-phase-diajukan">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge rounded-pill text-white fw-bold px-2 py-1 fs-11px"
                                    style="background-color: #3b82f6;">1. DIAJUKAN</span>
                                <span class="badge sop-phase-counter text-primary border border-primary-subtle rounded-pill fs-11px">1 Step</span>
                            </div>
                            <div class="d-flex align-items-start gap-2 dinamis-sop-step-box p-2 rounded-2 border shadow-xs">
                                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                                    style="width: 32px; height: 32px; background: #3b82f6; color: #fff;">
                                    <em class="icon ni ni-send-alt fs-14px"></em>
                                </div>
                                <div class="overflow-hidden">
                                    <span class="fw-bold d-block fs-13px">Diajukan</span>
                                    <small class="text-muted fs-11px d-block text-truncate">Pengajuan baru masuk antrean</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- FASE 2: DIPROSES --}}
                    <div class="col-lg-5 col-md-6">
                        <div class="h-100 p-3 rounded-3 border dinamis-sop-phase-diproses">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge rounded-pill text-white fw-bold px-2 py-1 fs-11px"
                                    style="background-color: #8b5cf6;">2. DIPROSES</span>
                                <span class="badge sop-phase-counter text-purple border border-purple-subtle rounded-pill fs-11px">2 Step Berurutan</span>
                            </div>
                            <div class="d-flex flex-column gap-2">
                                <div class="d-flex align-items-center justify-content-between dinamis-sop-step-box px-3 py-2 rounded-2 border shadow-xs">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge badge-dot" style="background: #6366f1;"></span>
                                        <span class="fs-12px fw-bold">Diverifikasi</span>
                                    </div>
                                    <small class="text-muted fs-11px">Pemeriksaan berkas &amp; kelengkapan</small>
                                </div>
                                <div class="d-flex align-items-center justify-content-between dinamis-sop-step-box px-3 py-2 rounded-2 border shadow-xs">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge badge-dot" style="background: #8b5cf6;"></span>
                                        <span class="fs-12px fw-bold">Sedang Diproses</span>
                                    </div>
                                    <small class="text-muted fs-11px">Penanganan teknis &amp; operasional</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- FASE 3: SELESAI --}}
                    <div class="col-lg-4 col-md-12">
                        <div class="h-100 p-3 rounded-3 border dinamis-sop-phase-selesai">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge rounded-pill text-white fw-bold px-2 py-1 fs-11px"
                                    style="background-color: #10b981;">3. SELESAI</span>
                                <span class="badge sop-phase-counter text-success border border-success-subtle rounded-pill fs-11px">1 Step Akhir</span>
                            </div>
                            <div class="d-flex align-items-start gap-2 dinamis-sop-step-box p-2 rounded-2 border shadow-xs">
                                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                                    style="width: 32px; height: 32px; background: #10b981; color: #fff;">
                                    <em class="icon ni ni-check-circle-cut fs-14px"></em>
                                </div>
                                <div class="overflow-hidden">
                                    <span class="fw-bold d-block fs-13px text-success">Selesai</span>
                                    <small class="text-muted fs-11px d-block text-truncate">Layanan tuntas &amp; berkas diarsipkan</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- FASE PENGECUALIAN / CANCEL --}}
                    <div class="col-12 mt-2">
                        <div class="p-3 rounded-3 border dinamis-sop-phase-batal">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2 pb-2 border-bottom border-danger-subtle">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge rounded-pill text-white fw-bold px-2 py-1 fs-11px"
                                        style="background-color: #ef4444;">STATUS TERMINAL / PENGECUALIAN</span>
                                    <span class="text-danger fw-bold fs-12px d-inline-flex align-items-center gap-1">
                                        <em class="icon ni ni-alert-circle"></em>
                                        <span>Status Khusus di Luar Alur Tahapan Reguler</span>
                                        <x-custom.tooltip-hint text="Status Terminal artinya kondisi pemberhentian akhir: jika permohonan dibatalkan pemohon atau ditolak petugas, proses langsung berhenti dan tidak lanjut ke tahap berikutnya." />
                                    </span>
                                </div>
                                <span class="badge sop-phase-counter text-danger border border-danger-subtle rounded-pill fs-11px">
                                    Dapat Terjadi Kapan Saja
                                </span>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="dinamis-sop-step-box p-3 rounded-2 border shadow-xs h-100">
                                        <div class="d-flex align-items-center justify-content-between mb-1">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                                                    style="width: 28px; height: 28px; background: #64748b; color: #fff;">
                                                    <em class="icon ni ni-cross-circle fs-13px"></em>
                                                </div>
                                                <span class="fw-bold fs-13px">Dibatalkan (CANCELLED)</span>
                                            </div>
                                            <span class="badge badge-dim bg-secondary fs-10px">Oleh Pemohon</span>
                                        </div>
                                        <p class="text-muted fs-12px mb-0 mt-2" style="line-height: 1.45;">
                                            Permohonan dibatalkan secara mandiri oleh pemohon sebelum atau saat proses pengerjaan berlangsung.
                                        </p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="dinamis-sop-step-box p-3 rounded-2 border shadow-xs h-100">
                                        <div class="d-flex align-items-center justify-content-between mb-1">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                                                    style="width: 28px; height: 28px; background: #ef4444; color: #fff;">
                                                    <em class="icon ni ni-na fs-13px"></em>
                                                </div>
                                                <span class="fw-bold text-danger fs-13px">Ditolak (REJECTED)</span>
                                            </div>
                                            <span class="badge badge-dim bg-danger fs-10px">Oleh Admin / Verifikator</span>
                                        </div>
                                        <p class="text-muted fs-12px mb-0 mt-2" style="line-height: 1.45;">
                                            Permohonan ditolak oleh petugas verifikator karena berkas tidak valid atau belum memenuhi ketentuan.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <x-custom.table.filter-panel-styles />

    <div class="nk-block" x-data="{ showFilters: @entangle('showFilters') }">
        <x-custom.table.card :ready="$readyToLoad" :shimmer-rows="6" :shimmer-cols="5">
            <x-custom.table.toolbar
                :show-search="true"
                search-model="textSearch"
                search-placeholder="Cari nama layanan, kategori, atau tipe..."
                :show-filter="true"
                filter-target="showFilters"
                :filter-active-count="$this->getActiveFilterCount()"
                :show-display="true"
                :per-page="$perPage"
                :show-options="$show"
                :order="$order">
                @if ($canManage)
                    <x-slot:left>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <div class="bulk-select-wrap" style="min-width: 220px;">
                                <x-custom.forms.select2
                                    model="bulkAction"
                                    label="Aksi Massal"
                                    :data="[['value' => 'delete', 'label' => 'Hapus Layanan Terpilih']]" />
                            </div>
                            <button type="button"
                                class="btn btn-sm btn-primary rounded-3 d-inline-flex align-items-center gap-1"
                                @if (! $this->hasBulkSelection() || empty($bulkAction)) disabled @endif
                                wire:loading.attr="disabled"
                                wire:target="bulkButton"
                                @click.prevent="$confirmBulkAction($wire)">
                                <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
                                <span wire:loading wire:target="bulkButton" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                </span>
                            </button>
                        </div>
                    </x-slot:left>
                @endif
            </x-custom.table.toolbar>

            <div x-show="showFilters" style="display: none;" x-transition>
                <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Katalog Layanan" icon="ni-filter" />
            </div>

            <x-custom.table.selection-banner
                :selected="$selected"
                :select-all-matching="$selectAllMatching"
                :excluded-ids="$excludedIds"
                :total="$services?->total() ?? 0"
                label="kategori layanan" />

            <div class="card-inner p-0">
                <div class="nk-tb-list nk-tb-ulist">
                    <div class="nk-tb-item nk-tb-head service-table-head border-bottom">
                        @if ($canManage)
                            <div class="nk-tb-col nk-tb-col-check">
                                <div class="custom-control custom-control-sm custom-checkbox notext">
                                    <input type="checkbox" class="custom-control-input" id="uid-all"
                                        wire:model.live="selectAll">
                                    <label class="custom-control-label" for="uid-all"></label>
                                </div>
                            </div>
                        @endif
                        <div class="nk-tb-col">
                            <span class="sub-text fw-bold d-inline-flex align-items-center gap-1">
                                <span>Nama Layanan / Kategori</span>
                                <x-custom.tooltip-hint text="Klik pada baris kategori utama untuk membuka atau menyembunyikan daftar sub-layanan dan variannya." />
                            </span>
                        </div>
                        <div class="nk-tb-col tb-col-md">
                            <span class="sub-text fw-bold d-inline-flex align-items-center gap-1">
                                <span>Jenis Layanan</span>
                                <x-custom.tooltip-hint text="Tingkatan item dalam struktur katalog (Kategori Induk, Sub-Layanan, atau Varian)." />
                            </span>
                        </div>
                        <div class="nk-tb-col tb-col-md">
                            <span class="sub-text fw-bold d-inline-flex align-items-center gap-1">
                                <span>Formulir Terkait</span>
                                <x-custom.tooltip-hint text="Nama formulir digital yang akan diisi pemohon ketika memilih layanan ini." />
                            </span>
                        </div>
                        <div class="nk-tb-col text-center tb-col-sm">
                            <span class="sub-text fw-bold d-inline-flex align-items-center justify-content-center gap-1">
                                <span>Status</span>
                                <x-custom.tooltip-hint text="Layanan berstatus Aktif dapat dipilih oleh pengguna, sedangkan Tidak Aktif disembunyikan sementara." />
                            </span>
                        </div>
                        <div class="nk-tb-col nk-tb-col-tools text-end"><span class="sub-text fw-bold">Aksi</span></div>
                    </div>

                    @if ($services)
                        @foreach ($services as $parent)
                        <div style="display: contents" x-data="{ expanded: false }" wire:key="service-parent-{{ $parent->id }}">
                            <div class="nk-tb-item cursor-pointer service-cat-row border-bottom transition-all"
                                :class="expanded ? 'is-expanded' : ''">
                                @if ($canManage)
                                    <div class="nk-tb-col nk-tb-col-check" @click.stop>
                                        <div class="custom-control custom-control-sm custom-checkbox notext">
                                            <input type="checkbox" class="custom-control-input"
                                                id="uid{{ $parent->id }}" wire:model.live="selected"
                                                value="{{ $parent->id }}">
                                            <label class="custom-control-label" for="uid{{ $parent->id }}"></label>
                                        </div>
                                    </div>
                                @endif
                                <div class="nk-tb-col" @click="expanded = !expanded">
                                    <div class="d-flex align-items-center">
                                        @if ($parent->children->count() > 0)
                                            <div class="btn btn-icon btn-trigger btn-xs me-2 rounded-circle"
                                                style="width: 24px; height: 24px; background: rgba(2, 132, 199, 0.08);">
                                                <em class="icon ni text-primary transition-transform fs-14px"
                                                    :class="expanded ? 'ni-chevron-down' : 'ni-chevron-right'"></em>
                                            </div>
                                        @else
                                            <em class="icon ni ni-bullet text-muted me-2 opacity-0"></em>
                                        @endif
                                        <div class="user-avatar bg-primary-dim sm me-3 rounded-3 shadow-xs">
                                            <em class="icon ni ni-layers"></em>
                                        </div>
                                        <div>
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <span class="fw-bold fs-15px text-dark">{{ $parent->name }}</span>
                                                @if ($parent->children->count() > 0)
                                                    <span class="badge badge-dim bg-primary rounded-pill px-2 py-0 fs-11px">
                                                        {{ $parent->children->count() }} Sub-Layanan
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="d-flex align-items-center flex-wrap gap-1 mt-1">
                                                <span class="badge badge-dim bg-outline-primary rounded-pill px-2 py-0 fs-11px">
                                                    <em class="icon ni ni-flow-alt me-1"></em>{{ ($parent->effective_statuses ?? collect())->filter(fn ($st) => strtolower($st->category ?? '') !== 'cancel')->count() }} Step SOP
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="nk-tb-col tb-col-md" @click="expanded = !expanded">
                                    <span class="badge rounded-pill bg-outline-primary" style="font-size: 10px;">
                                        {{ strtoupper(str_replace('_', ' ', $parent->type ?: 'LAYANAN')) }}
                                    </span>
                                </div>
                                <div class="nk-tb-col tb-col-md" @click="expanded = !expanded">
                                    @if ($parent->form)
                                        <span class="badge service-form-pill rounded-pill px-2.5 py-1 fs-11px border">
                                            <em class="icon ni ni-file-docs me-1 text-primary"></em>{{ $parent->form->name ?? $parent->form->title }}
                                        </span>
                                    @else
                                        <span class="text-muted fs-12px">Belum ditautkan</span>
                                    @endif
                                </div>
                                <div class="nk-tb-col text-center tb-col-sm" @click="expanded = !expanded">
                                    <x-custom.badge.live-status
                                        :status="$parent->is_active ? 'active' : 'inactive'"
                                        :label="$parent->is_active ? 'Aktif' : 'Tidak Aktif'"
                                        size="xs" />
                                </div>
                                <div class="nk-tb-col nk-tb-col-tools" @click.stop>
                                    <ul class="nk-tb-actions gx-1">
                                        <li>
                                            <div class="dropdown">
                                                <a href="#" class="dropdown-toggle btn btn-xs btn-icon btn-trigger rounded-circle"
                                                    data-bs-toggle="dropdown"
                                                    data-tooltip="Menu kelola kategori, sub-layanan, formulir, dan alur SOP"
                                                    data-bs-placement="top"
                                                    aria-label="Menu Aksi Kategori"><em class="icon ni ni-more-v"></em></a>
                                                <div class="dropdown-menu dropdown-menu-end">
                                                    <ul class="link-list-opt no-bdr">
                                                        @if ($canManage)
                                                            <li><a href="#"
                                                                    wire:click.prevent="$dispatch('createService', {parentId: '{{ $parent->id }}'})"><em
                                                                        class="icon ni ni-plus"></em><span>Tambah Sub-Layanan</span></a></li>
                                                        @endif
                                                        <li><a href="{{ route('admin.forms.services.schema', $parent->id) }}"><em
                                                                    class="icon ni ni-file-docs"></em><span>Form Layanan</span></a></li>
                                                        <li><a href="#"
                                                                wire:click.prevent="$dispatch('previewServiceForm', {id: '{{ $parent->id }}'})"><em
                                                                    class="icon ni ni-eye"></em><span>Preview Form</span></a></li>
                                                        <li class="divider"></li>
                                                        <li><a href="{{ route('admin.forms.services.status.service', $parent->id) }}"><em
                                                                    class="icon ni ni-setting-alt text-primary"></em><span>Pengaturan Status &amp; SOP ({{ ($parent->effective_statuses ?? collect())->count() }} Step)</span></a></li>
                                                        @if ($canManage)
                                                            <li class="divider"></li>
                                                            <li><a href="#"
                                                                    wire:click.prevent="$dispatch('editService', {id: '{{ $parent->id }}'})"><em
                                                                        class="icon ni ni-edit"></em><span>Edit Kategori</span></a></li>
                                                            <li><a href="#"
                                                                    @click.prevent="$confirmAction($wire, 'deleteService', '{{ $parent->id }}', 'Yakin ingin menghapus layanan ini?', true)"
                                                                    class="text-danger"><em
                                                                        class="icon ni ni-trash"></em><span>Hapus Kategori</span></a></li>
                                                        @endif
                                                    </ul>
                                                </div>
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            @foreach ($parent->children as $child)
                                <div style="display: contents" x-data="{ subExpanded: false }" wire:key="service-child-{{ $child->id }}">
                                    <div class="nk-tb-item service-child-row border-bottom cursor-pointer"
                                        style="display: none;" x-show="expanded">
                                        @if ($canManage)
                                            <div class="nk-tb-col nk-tb-col-check" @click.stop style="padding-left: 2rem;">
                                                <div class="custom-control custom-control-sm custom-checkbox notext">
                                                    <input type="checkbox" class="custom-control-input"
                                                        id="uid{{ $child->id }}" wire:model.live="selected"
                                                        value="{{ $child->id }}">
                                                    <label class="custom-control-label" for="uid{{ $child->id }}"></label>
                                                </div>
                                            </div>
                                        @endif
                                        <div class="nk-tb-col" @click="subExpanded = !subExpanded">
                                            <div class="d-flex align-items-center">
                                                <span class="text-primary-subtle fw-bold me-2" style="font-family: monospace; font-size: 13px;">└──</span>
                                                @if ($child->children->count() > 0)
                                                    <div class="btn btn-icon btn-trigger btn-xs me-2 rounded-circle"
                                                        style="width: 24px; height: 24px; background: rgba(14, 165, 233, 0.1);">
                                                        <em class="icon ni text-info transition-transform fs-14px"
                                                            :class="subExpanded ? 'ni-chevron-down' : 'ni-chevron-right'"></em>
                                                    </div>
                                                @else
                                                    <div class="user-avatar bg-info-dim xs me-2 rounded-2">
                                                        <em class="icon ni ni-folder fs-12px"></em>
                                                    </div>
                                                @endif
                                                <div>
                                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                                        <span class="fw-bold fs-14px text-dark">{{ $child->name }}</span>
                                                        @if ($child->children->count() > 0)
                                                            <span class="badge badge-dim bg-info rounded-pill px-2 py-0 fs-11px"
                                                                title="Klik untuk melihat/sembunyikan {{ $child->children->count() }} varian layanan">
                                                                <em class="icon ni ni-layers me-1"></em>{{ $child->children->count() }} Varian
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="d-flex align-items-center flex-wrap gap-1 mt-1">
                                                        <span class="badge badge-dim bg-outline-primary rounded-pill px-2 py-0 fs-11px">
                                                            <em class="icon ni ni-flow-alt me-1"></em>{{ ($child->effective_statuses ?? collect())->filter(fn ($st) => strtolower($st->category ?? '') !== 'cancel')->count() }} Step SOP
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="nk-tb-col tb-col-md" @click="subExpanded = !subExpanded">
                                            <span class="badge rounded-pill bg-outline-primary" style="font-size: 10px;">
                                                {{ strtoupper(str_replace('_', ' ', $child->type ?: 'SUB_LAYANAN')) }}
                                            </span>
                                        </div>
                                        <div class="nk-tb-col tb-col-md" @click="subExpanded = !subExpanded">
                                            @if ($child->effective_form)
                                                <span class="badge service-form-pill rounded-pill px-2.5 py-1 fs-11px border">
                                                    <em class="icon ni ni-file-docs me-1 text-primary"></em>{{ $child->effective_form->name ?? $child->effective_form->title }}
                                                </span>
                                            @else
                                                <span class="text-muted fs-12px">Belum ditautkan</span>
                                            @endif
                                        </div>
                                        <div class="nk-tb-col text-center tb-col-sm" @click="subExpanded = !subExpanded">
                                            <x-custom.badge.live-status
                                                :status="$child->is_active ? 'active' : 'inactive'"
                                                :label="$child->is_active ? 'Aktif' : 'Tidak Aktif'"
                                                size="xs" />
                                        </div>
                                        <div class="nk-tb-col nk-tb-col-tools" @click.stop>
                                            <ul class="nk-tb-actions gx-1">
                                                <li>
                                                    <div class="dropdown">
                                                        <a href="#" class="dropdown-toggle btn btn-xs btn-icon btn-trigger rounded-circle"
                                                            data-bs-toggle="dropdown"
                                                            data-tooltip="Menu kelola sub-layanan, pratinjau formulir, dan pengaturan SOP"
                                                            data-bs-placement="top"
                                                            aria-label="Menu Aksi Sub-Layanan"><em class="icon ni ni-more-v"></em></a>
                                                        <div class="dropdown-menu dropdown-menu-end">
                                                            <ul class="link-list-opt no-bdr">
                                                                @if ($canManage)
                                                                    <li><a href="#"
                                                                            wire:click.prevent="$dispatch('createService', {parentId: '{{ $child->id }}'})"><em
                                                                                class="icon ni ni-plus"></em><span>Tambah Sub-Layanan</span></a></li>
                                                                @endif
                                                                @if ($child->children->count() === 0)
                                                                    <li><a href="{{ route('admin.forms.services.schema', $child->id) }}"><em
                                                                                class="icon ni ni-file-docs"></em><span>Form Layanan</span></a></li>
                                                                    <li><a href="#"
                                                                            wire:click.prevent="$dispatch('previewServiceForm', {id: '{{ $child->id }}'})"><em
                                                                                class="icon ni ni-eye"></em><span>Preview Form</span></a></li>
                                                                @endif
                                                                <li><a href="{{ route('admin.forms.services.status.service', $child->id) }}"><em
                                                                            class="icon ni ni-setting-alt text-primary"></em><span>Pengaturan Status &amp; SOP ({{ ($child->effective_statuses ?? collect())->count() }} Step)</span></a></li>
                                                                @if ($canManage)
                                                                    <li class="divider"></li>
                                                                    <li><a href="#"
                                                                            wire:click.prevent="$dispatch('editService', {id: '{{ $child->id }}'})"><em
                                                                                class="icon ni ni-edit"></em><span>Edit Layanan</span></a></li>
                                                                    <li><a href="#"
                                                                            @click.prevent="$confirmAction($wire, 'deleteService', '{{ $child->id }}', 'Yakin ingin menghapus layanan ini?', true)"
                                                                            class="text-danger"><em
                                                                                class="icon ni ni-trash"></em><span>Hapus Layanan</span></a></li>
                                                                @endif
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>

                                    @if ($child->children->count() > 0)
                                        <div class="nk-tb-item compact-sub-header border-bottom"
                                            x-show="expanded && subExpanded" style="display: none;">
                                            @if ($canManage)
                                                <div class="nk-tb-col nk-tb-col-check py-1"></div>
                                            @endif
                                            <div class="nk-tb-col py-1" style="padding-left: 3.5rem;">
                                                <div class="d-flex align-items-center">
                                                    <em class="icon ni ni-level-down text-info me-2 fs-13px"></em>
                                                    <span class="fs-11px fw-bold text-uppercase text-info tracking-wider">
                                                        Rincian Varian / Sub-Item ({{ $child->children->count() }} Item)
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="nk-tb-col tb-col-md py-1"><span class="fs-10px text-muted fw-bold text-uppercase">Tipe</span></div>
                                            <div class="nk-tb-col tb-col-md py-1"><span class="fs-10px text-muted fw-bold text-uppercase">Formulir</span></div>
                                            <div class="nk-tb-col text-center tb-col-sm py-1"><span class="fs-10px text-muted fw-bold text-uppercase">Status</span></div>
                                            <div class="nk-tb-col nk-tb-col-tools text-end py-1"><span class="fs-10px text-muted fw-bold text-uppercase">Aksi</span></div>
                                        </div>

                                        @foreach ($child->children as $subchild)
                                            <div class="nk-tb-item border-bottom compact-sub-row"
                                                style="display: none;" x-show="expanded && subExpanded" wire:key="service-subchild-{{ $subchild->id }}">
                                                @if ($canManage)
                                                    <div class="nk-tb-col nk-tb-col-check" @click.stop style="padding-left: 3.5rem;">
                                                        <div class="custom-control custom-control-sm custom-checkbox notext">
                                                            <input type="checkbox" class="custom-control-input"
                                                                id="uid{{ $subchild->id }}" wire:model.live="selected"
                                                                value="{{ $subchild->id }}">
                                                            <label class="custom-control-label" for="uid{{ $subchild->id }}"></label>
                                                        </div>
                                                    </div>
                                                @endif
                                                <div class="nk-tb-col">
                                                    <div class="d-flex align-items-center">
                                                        <span class="text-muted opacity-50 me-2" style="font-family: monospace;">├──</span>
                                                        <span class="badge badge-dim bg-outline-info me-2 px-1 py-0 fs-10px" style="min-width: 22px; text-align: center;">
                                                            {{ $loop->iteration }}
                                                        </span>
                                                        <div>
                                                            <span class="fs-12px fw-medium d-inline-block text-dark">{{ $subchild->name }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="nk-tb-col tb-col-md">
                                                    <span class="badge badge-dim bg-outline-secondary"
                                                        style="font-size: 10px; padding: 2px 6px;">{{ strtoupper(str_replace('_', ' ', $subchild->type ?: 'VARIAN')) }}</span>
                                                </div>
                                                <div class="nk-tb-col tb-col-md">
                                                    @if ($subchild->effective_form)
                                                        <span class="badge service-form-pill rounded-pill fs-10px border">
                                                            <em class="icon ni ni-file-docs me-1 text-primary"></em>{{ $subchild->effective_form->name ?? $subchild->effective_form->title }}
                                                        </span>
                                                    @else
                                                        <span class="text-muted fs-11px">Mewarisi / Belum ditautkan</span>
                                                    @endif
                                                </div>
                                                <div class="nk-tb-col text-center tb-col-sm">
                                                    <x-custom.badge.live-status
                                                        :status="$subchild->is_active ? 'active' : 'inactive'"
                                                        :label="$subchild->is_active ? 'Aktif' : 'Nonaktif'"
                                                        size="xs" />
                                                </div>
                                                <div class="nk-tb-col nk-tb-col-tools" @click.stop>
                                                    <ul class="nk-tb-actions gx-1">
                                                        @if ($canManage)
                                                            <li>
                                                                <a href="#" wire:click.prevent="$dispatch('editService', {id: '{{ $subchild->id }}'})"
                                                                    class="btn btn-icon btn-trigger btn-xs rounded-circle text-primary"
                                                                    data-bs-toggle="tooltip"
                                                                    data-bs-title="Ubah nama atau pengaturan varian layanan ini">
                                                                    <em class="icon ni ni-edit"></em>
                                                                </a>
                                                            </li>
                                                        @endif
                                                        <li>
                                                            <div class="dropdown">
                                                                <a href="#" class="dropdown-toggle btn btn-icon btn-trigger btn-xs rounded-circle"
                                                                    data-bs-toggle="dropdown"
                                                                    data-tooltip="Menu aksi varian layanan lainnya"
                                                                    data-bs-placement="top"
                                                                    aria-label="Menu Aksi Varian"><em class="icon ni ni-more-v"></em></a>
                                                                <div class="dropdown-menu dropdown-menu-end">
                                                                    <ul class="link-list-opt no-bdr">
                                                                        @if ($subchild->effective_form)
                                                                            <li><a href="{{ route('admin.forms.services.schema', $subchild->id) }}"><em
                                                                                        class="icon ni ni-file-docs"></em><span>Form Layanan</span></a></li>
                                                                            <li><a href="#"
                                                                                    wire:click.prevent="$dispatch('previewServiceForm', {id: '{{ $subchild->id }}'})"><em
                                                                                        class="icon ni ni-eye"></em><span>Preview Form</span></a></li>
                                                                        @endif
                                                                        <li><a href="{{ route('admin.forms.services.status.service', $subchild->id) }}"><em
                                                                                    class="icon ni ni-setting-alt text-primary"></em><span>Pengaturan Status &amp; SOP ({{ ($subchild->effective_statuses ?? collect())->count() }} Step)</span></a></li>
                                                                        @if ($canManage)
                                                                            <li class="divider"></li>
                                                                            <li><a href="#"
                                                                                    wire:click.prevent="$dispatch('editService', {id: '{{ $subchild->id }}'})"><em
                                                                                        class="icon ni ni-edit"></em><span>Edit Layanan</span></a></li>
                                                                            <li><a href="#"
                                                                                    @click.prevent="$confirmAction($wire, 'deleteService', '{{ $subchild->id }}', 'Yakin ingin menghapus layanan ini?', true)"
                                                                                    class="text-danger"><em
                                                                                        class="icon ni ni-trash"></em><span>Hapus Layanan</span></a></li>
                                                                        @endif
                                                                    </ul>
                                                                </div>
                                                            </div>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </div>
                                        @endforeach
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        @endforeach
                    @endif
                </div>

                @if ($services && $services->isEmpty())
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <tbody>
                                <x-custom.table.empty-state
                                    :colspan="$canManage ? 6 : 5"
                                    icon="ni-inbox"
                                    title="Belum ada data layanan pada katalog"
                                    description="Tambahkan kategori atau sub-layanan baru, atau sesuaikan kata kunci pencarian dan filter aktif." />
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            @if ($services)
                <x-custom.table.pagination :paginator="$services" />
            @endif
        </x-custom.table.card>
    </div>

    @livewire('system.dinamis-form.service.service-form')
    @livewire('modals.service-form-preview-modal')
    <x-custom.job-progress-overlay />

    <style>
        .service-table-head {
            background-color: #f8fafc;
        }
        .service-cat-row {
            background-color: #ffffff;
        }
        .service-cat-row:hover,
        .service-cat-row.is-expanded {
            background-color: #f8fafc;
        }
        .service-child-row {
            background-color: #f8fafc;
        }
        .service-child-row:hover {
            background-color: #f1f5f9;
        }
        .service-form-pill {
            background-color: #f8fafc;
            color: #334155;
            border-color: #cbd5e1 !important;
        }
        .compact-sub-header .nk-tb-col {
            padding-top: 0.45rem !important;
            padding-bottom: 0.45rem !important;
            background-color: #f1f5f9;
        }
        .compact-sub-row {
            border-left: 3px solid #0ea5e9 !important;
        }
        .compact-sub-row .nk-tb-col {
            padding-top: 0.45rem !important;
            padding-bottom: 0.45rem !important;
            font-size: 12px;
            background-color: #ffffff;
        }
        .compact-sub-row:hover .nk-tb-col {
            background-color: #f8fafc;
        }

        /* 5 Quad-Ancestor Dark Mode Compliance */
        .dark-mode .service-table-head,
        [data-theme="dark"] .service-table-head,
        [data-bs-theme="dark"] .service-table-head,
        html.dark-mode .service-table-head,
        body.dark-mode .service-table-head {
            background-color: #182230 !important;
            border-color: #203247 !important;
        }

        .dark-mode .service-cat-row,
        [data-theme="dark"] .service-cat-row,
        [data-bs-theme="dark"] .service-cat-row,
        html.dark-mode .service-cat-row,
        body.dark-mode .service-cat-row {
            background-color: #141c26 !important;
            border-color: #203247 !important;
        }

        .dark-mode .service-cat-row:hover,
        [data-theme="dark"] .service-cat-row:hover,
        [data-bs-theme="dark"] .service-cat-row:hover,
        html.dark-mode .service-cat-row:hover,
        body.dark-mode .service-cat-row:hover,
        .dark-mode .service-cat-row.is-expanded,
        [data-theme="dark"] .service-cat-row.is-expanded,
        [data-bs-theme="dark"] .service-cat-row.is-expanded,
        html.dark-mode .service-cat-row.is-expanded,
        body.dark-mode .service-cat-row.is-expanded {
            background-color: #192534 !important;
        }

        .dark-mode .service-child-row,
        [data-theme="dark"] .service-child-row,
        [data-bs-theme="dark"] .service-child-row,
        html.dark-mode .service-child-row,
        body.dark-mode .service-child-row {
            background-color: #16202c !important;
            border-color: #203247 !important;
        }

        .dark-mode .service-child-row:hover,
        [data-theme="dark"] .service-child-row:hover,
        [data-bs-theme="dark"] .service-child-row:hover,
        html.dark-mode .service-child-row:hover,
        body.dark-mode .service-child-row:hover {
            background-color: #1d2b3b !important;
        }

        .dark-mode .service-form-pill,
        [data-theme="dark"] .service-form-pill,
        [data-bs-theme="dark"] .service-form-pill,
        html.dark-mode .service-form-pill,
        body.dark-mode .service-form-pill {
            background-color: #192534 !important;
            color: #e2e8f0 !important;
            border-color: #2b3d52 !important;
        }

        .dark-mode .compact-sub-header .nk-tb-col,
        [data-theme="dark"] .compact-sub-header .nk-tb-col,
        [data-bs-theme="dark"] .compact-sub-header .nk-tb-col,
        html.dark-mode .compact-sub-header .nk-tb-col,
        body.dark-mode .compact-sub-header .nk-tb-col {
            background-color: #16202c !important;
            border-color: #203247 !important;
        }

        .dark-mode .compact-sub-row .nk-tb-col,
        [data-theme="dark"] .compact-sub-row .nk-tb-col,
        [data-bs-theme="dark"] .compact-sub-row .nk-tb-col,
        html.dark-mode .compact-sub-row .nk-tb-col,
        body.dark-mode .compact-sub-row .nk-tb-col {
            background-color: #141c26 !important;
            border-color: #203247 !important;
        }

        .dark-mode .compact-sub-row:hover .nk-tb-col,
        [data-theme="dark"] .compact-sub-row:hover .nk-tb-col,
        [data-bs-theme="dark"] .compact-sub-row:hover .nk-tb-col,
        html.dark-mode .compact-sub-row:hover .nk-tb-col,
        body.dark-mode .compact-sub-row:hover .nk-tb-col {
            background-color: #192534 !important;
        }

        .dark-mode .service-sop-showcase-card .text-dark,
        [data-theme="dark"] .service-sop-showcase-card .text-dark,
        [data-bs-theme="dark"] .service-sop-showcase-card .text-dark,
        html.dark-mode .service-sop-showcase-card .text-dark,
        body.dark-mode .service-sop-showcase-card .text-dark,
        .dark-mode .nk-tb-list .text-dark,
        [data-theme="dark"] .nk-tb-list .text-dark,
        [data-bs-theme="dark"] .nk-tb-list .text-dark,
        html.dark-mode .nk-tb-list .text-dark,
        body.dark-mode .nk-tb-list .text-dark {
            color: #f1f5f9 !important;
        }

        .dark-mode .dinamis-sop-phase-diajukan,
        [data-theme="dark"] .dinamis-sop-phase-diajukan,
        [data-bs-theme="dark"] .dinamis-sop-phase-diajukan,
        html.dark-mode .dinamis-sop-phase-diajukan,
        body.dark-mode .dinamis-sop-phase-diajukan {
            background-color: #152233 !important;
            border-color: rgba(59, 130, 246, 0.35) !important;
        }

        .dark-mode .dinamis-sop-phase-diproses,
        [data-theme="dark"] .dinamis-sop-phase-diproses,
        [data-bs-theme="dark"] .dinamis-sop-phase-diproses,
        html.dark-mode .dinamis-sop-phase-diproses,
        body.dark-mode .dinamis-sop-phase-diproses {
            background-color: #1e1d33 !important;
            border-color: rgba(139, 92, 246, 0.35) !important;
        }

        .dark-mode .dinamis-sop-phase-selesai,
        [data-theme="dark"] .dinamis-sop-phase-selesai,
        [data-bs-theme="dark"] .dinamis-sop-phase-selesai,
        html.dark-mode .dinamis-sop-phase-selesai,
        body.dark-mode .dinamis-sop-phase-selesai {
            background-color: #13271f !important;
            border-color: rgba(16, 185, 129, 0.35) !important;
        }

        .dark-mode .dinamis-sop-phase-batal,
        [data-theme="dark"] .dinamis-sop-phase-batal,
        [data-bs-theme="dark"] .dinamis-sop-phase-batal,
        html.dark-mode .dinamis-sop-phase-batal,
        body.dark-mode .dinamis-sop-phase-batal {
            background-color: #27161b !important;
            border-color: rgba(239, 68, 68, 0.35) !important;
        }

        .dark-mode .dinamis-sop-step-box,
        [data-theme="dark"] .dinamis-sop-step-box,
        [data-bs-theme="dark"] .dinamis-sop-step-box,
        html.dark-mode .dinamis-sop-step-box,
        body.dark-mode .dinamis-sop-step-box {
            background-color: #141c26 !important;
            border-color: #253347 !important;
            color: #f1f5f9 !important;
        }

        .dark-mode .sop-phase-counter,
        [data-theme="dark"] .sop-phase-counter,
        [data-bs-theme="dark"] .sop-phase-counter,
        html.dark-mode .sop-phase-counter,
        body.dark-mode .sop-phase-counter {
            background-color: #141c26 !important;
        }
    </style>
</div>
