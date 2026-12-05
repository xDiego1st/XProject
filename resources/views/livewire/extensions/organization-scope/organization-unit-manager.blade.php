<div class="container-fluid" wire:init="loadDataInit">
    <div class="nk-content-inner">
        <div class="nk-content-body">

            <x-custom.table.executive-header
                theme="emerald"
                title="Struktur Unit Organisasi"
                badge="Extension: OrganizationScope"
                icon="ni-building"
                tooltip="Susun pohon struktur unit kerja (Kantor Pusat, Divisi, Cabang, Tim) untuk membatasi jangkauan data tiap pengguna secara otomatis."
                description="Kelola hirarki unit organisasi untuk pembatasan cakupan data (Data Scope) multi-level secara fail-closed.">
                @if ($canManage)
                    <x-slot:actions>
                        <span class="d-inline-flex"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="Tambahkan unit organisasi, divisi, atau tim baru">
                            <button type="button"
                                class="btn exec-action-btn btn-primary shadow-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#orgUnitModal"
                                aria-label="Tambah Unit Organisasi Baru"
                                @click="$wire.call('prepareCreate')">
                                <em class="icon ni ni-plus-circle exec-action-icon"></em>
                                <span class="exec-action-label">Tambah Unit</span>
                            </button>
                        </span>
                    </x-slot:actions>
                    <x-slot:moreActions>
                        <x-custom.table.header-more-item
                            icon="{{ $withTrash ? 'ni-list' : 'ni-trash' }}"
                            label="{{ $withTrash ? 'Tampilkan Unit Aktif' : 'Lihat Tempat Sampah' }}"
                            wire-click="toggleSwitchTrash" />
                    </x-slot:moreActions>
                @endif
            </x-custom.table.executive-header>

            @if (! $readyToLoad)
                <x-custom.shimmer.metric-cards :count="4" />
            @else
                <div class="row g-3 mb-4">
                    <x-custom.cards.metric-card title="Total Unit" :value="$stats['total']" subtitle="Unit dalam struktur aktif" theme="primary" icon="ni-building" />
                    <x-custom.cards.metric-card title="Unit Aktif" :value="$stats['active']" subtitle="Siap diterapkan pada scope" theme="success" icon="ni-check-circle-fill" />
                    <x-custom.cards.metric-card title="Root Organisasi" :value="$stats['roots']" subtitle="Unit level teratas" theme="indigo" icon="ni-layers-fill" />
                    <x-custom.cards.metric-card title="User Scope Terhubung" :value="$stats['linked_scopes']" subtitle="Penugasan scope aktif" theme="info" icon="ni-users" />
                </div>
            @endif

            @error('delete')
                <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-3" role="alert">
                    <em class="icon ni ni-alert-circle me-2"></em>{{ $message }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @enderror

            <x-custom.table.filter-panel-styles />

            <div x-data="{ showFilters: @entangle('showFilters') }">
                <x-custom.table.card :ready="$readyToLoad" :shimmer-rows="5" :shimmer-cols="6">
                    <x-custom.table.toolbar
                        :show-search="true"
                        search-model="textSearch"
                        search-placeholder="Cari kode unit, nama unit, atau tipe..."
                        :show-filter="true"
                        filter-target="showFilters"
                        :filter-active-count="$this->getActiveFilterCount()"
                        :show-display="true"
                        :per-page="$perPage"
                        :show-options="$show"
                        :order="$order" />

                    <div x-show="showFilters" style="display: none;" x-transition>
                        <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Unit Organisasi" icon="ni-filter" />
                    </div>

                    @if ($withTrash)
                        <x-custom.table.trash-banner label="unit organisasi" />
                    @endif

                    <div class="p-0 card-inner table-responsive nk-tb-scrollable">
                        <table class="table table-hover align-middle mb-0" style="min-width: 860px;">
                            <thead class="user-table-head table-light text-muted small text-uppercase">
                                <tr>
                                    <th>Unit Organisasi</th>
                                    <th>
                                        <span class="d-inline-flex align-items-center gap-1">
                                            <span>Induk / Hirarki</span>
                                            <x-custom.tooltip-hint text="Unit atasan langsung. Akses yang diberikan pada unit induk otomatis berlaku juga untuk seluruh sub-unit aktif di bawahnya." />
                                        </span>
                                    </th>
                                    <th>Tipe</th>
                                    <th class="text-center">
                                        <span class="d-inline-flex align-items-center gap-1">
                                            <span>Sub-Unit &amp; Scope</span>
                                            <x-custom.tooltip-hint text="Organization Scope memastikan pengguna hanya melihat data milik unit tugasnya beserta sub-unit turunannya." />
                                        </span>
                                    </th>
                                    <th class="text-center">Status</th>
                                    <th class="text-end pe-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if ($units)
                                    @forelse ($units as $unit)
                                        @php
                                            $depth = $depthMap[(int) $unit->id] ?? 0;
                                            $typeLabel = $unitTypeLabels[$unit->type] ?? ucfirst((string) $unit->type);
                                        @endphp
                                        <tr class="user-row-item" wire:key="org-unit-row-{{ $unit->id }}">
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    @if ($depth > 0)
                                                        <span class="badge org-depth-badge rounded-pill px-2 py-0.5 font-monospace">L{{ $depth }}</span>
                                                    @else
                                                        <span class="badge org-root-badge rounded-pill px-2 py-0.5 font-monospace">ROOT</span>
                                                    @endif
                                                    <div>
                                                        <div class="fw-bold text-dark">{{ $unit->name }}</div>
                                                        <code class="small text-primary">{{ $unit->code }}</code>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                @if ($unit->parent)
                                                    <div class="fw-semibold text-dark small">{{ $unit->parent->name }}</div>
                                                    <code class="small text-muted">{{ $unit->parent->code }}</code>
                                                @else
                                                    <span class="text-muted small fst-italic">Top-Level (Tanpa Induk)</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge badge-soft-indigo rounded-pill px-2.5 py-1">
                                                    {{ $typeLabel }}
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <div class="d-inline-flex align-items-center gap-2">
                                                    <span class="badge badge-soft-info rounded-pill px-2.5 py-1">
                                                        {{ $unit->children_count }} Anak
                                                    </span>
                                                    <span class="badge badge-soft-purple rounded-pill px-2.5 py-1">
                                                        {{ $unit->scopes_count }} User
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <x-custom.badge.live-status
                                                    :status="$unit->is_active ? 'active' : 'inactive'"
                                                    :label="$unit->is_active ? 'Aktif' : 'Nonaktif'"
                                                    :pulse="$unit->is_active"
                                                    theme="light"
                                                    size="xs" />
                                            </td>
                                            <td class="text-end pe-4">
                                                @if ($canManage)
                                                    <div class="d-inline-flex align-items-center gap-1">
                                                        @if ($withTrash)
                                                            <button type="button"
                                                                class="btn btn-xs btn-outline-success rounded-pill px-2.5"
                                                                wire:click="restoreUnit({{ $unit->id }})"
                                                                wire:loading.attr="disabled"
                                                                wire:target="restoreUnit({{ $unit->id }})"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Kembalikan unit organisasi ini menjadi aktif">
                                                                <span wire:loading.remove wire:target="restoreUnit({{ $unit->id }})">
                                                                    <em class="icon ni ni-undo me-1"></em>Pulihkan
                                                                </span>
                                                                <span wire:loading wire:target="restoreUnit({{ $unit->id }})" style="display: none;">
                                                                    <span class="spinner-border spinner-border-sm"></span>
                                                                </span>
                                                            </button>
                                                        @else
                                                            <button type="button"
                                                                class="btn btn-xs btn-icon btn-outline-info rounded-circle"
                                                                wire:click="prepareChild({{ $unit->id }})"
                                                                wire:loading.attr="disabled"
                                                                wire:target="prepareChild({{ $unit->id }})"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Tambah sub-unit langsung di bawah {{ $unit->name }}"
                                                                aria-label="Tambah Sub-Unit">
                                                                <span wire:loading.remove wire:target="prepareChild({{ $unit->id }})">
                                                                    <em class="icon ni ni-plus"></em>
                                                                </span>
                                                                <span wire:loading wire:target="prepareChild({{ $unit->id }})" style="display: none;">
                                                                    <span class="spinner-border spinner-border-sm"></span>
                                                                </span>
                                                            </button>

                                                            <button type="button"
                                                                class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                                                wire:click="editUnit({{ $unit->id }})"
                                                                wire:loading.attr="disabled"
                                                                wire:target="editUnit({{ $unit->id }})"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Ubah nama, kode, atau induk unit organisasi ini"
                                                                aria-label="Edit Unit">
                                                                <span wire:loading.remove wire:target="editUnit({{ $unit->id }})">
                                                                    <em class="icon ni ni-edit"></em>
                                                                </span>
                                                                <span wire:loading wire:target="editUnit({{ $unit->id }})" style="display: none;">
                                                                    <span class="spinner-border spinner-border-sm"></span>
                                                                </span>
                                                            </button>

                                                            <div class="dropdown d-inline-block">
                                                                <button type="button"
                                                                    class="btn btn-xs btn-icon btn-outline-secondary rounded-circle"
                                                                    data-bs-toggle="dropdown"
                                                                    data-tooltip="Opsi lanjutan unit organisasi"
                                                                    data-bs-placement="top"
                                                                    aria-expanded="false"
                                                                    aria-label="Opsi lanjutan">
                                                                    <em class="icon ni ni-more-v"></em>
                                                                </button>
                                                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                                    <li>
                                                                        <button type="button" class="dropdown-item"
                                                                            wire:click="toggleActive({{ $unit->id }})"
                                                                            wire:loading.attr="disabled"
                                                                            wire:target="toggleActive({{ $unit->id }})">
                                                                            <span wire:loading.remove wire:target="toggleActive({{ $unit->id }})">
                                                                                <em class="icon ni {{ $unit->is_active ? 'ni-pause-circle text-warning' : 'ni-play-circle text-success' }} me-1"></em>
                                                                                <span>{{ $unit->is_active ? 'Nonaktifkan Unit' : 'Aktifkan Unit' }}</span>
                                                                            </span>
                                                                            <span wire:loading wire:target="toggleActive({{ $unit->id }})" style="display: none;">
                                                                                <span class="spinner-border spinner-border-sm me-1"></span>Memproses...
                                                                            </span>
                                                                        </button>
                                                                    </li>
                                                                    <li><hr class="dropdown-divider my-1"></li>
                                                                    <li>
                                                                        <button type="button" class="dropdown-item text-danger"
                                                                            wire:confirm="Hapus unit organisasi '{{ $unit->name }}'?"
                                                                            wire:click="deleteUnit({{ $unit->id }})"
                                                                            wire:loading.attr="disabled"
                                                                            wire:target="deleteUnit({{ $unit->id }})">
                                                                            <span wire:loading.remove wire:target="deleteUnit({{ $unit->id }})">
                                                                                <em class="icon ni ni-trash me-1"></em>Hapus Unit
                                                                            </span>
                                                                            <span wire:loading wire:target="deleteUnit({{ $unit->id }})" style="display: none;">
                                                                                <span class="spinner-border spinner-border-sm me-1"></span>Menghapus...
                                                                            </span>
                                                                        </button>
                                                                    </li>
                                                                </ul>
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <x-custom.table.empty-state
                                            colspan="6"
                                            icon="ni-building"
                                            title="Belum ada unit organisasi"
                                            description="Tambahkan unit organisasi pertama untuk membentuk hirarki cakupan data." />
                                    @endforelse
                                @endif
                            </tbody>
                        </table>
                    </div>

                    @if ($units)
                        <x-custom.table.pagination :paginator="$units" />
                    @endif
                </x-custom.table.card>
            </div>

        </div>
    </div>

    <!-- Client-Side Triggered Modal Create/Edit Organization Unit -->
    <div class="modal fade" id="orgUnitModal" tabindex="-1" aria-labelledby="orgUnitModalLabel" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content org-modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header org-modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold text-dark" id="orgUnitModalLabel">
                        <em class="icon ni ni-building text-primary me-2"></em>
                        {{ $editingUnitId ? 'Edit Unit Organisasi' : 'Tambah Unit Organisasi' }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <form wire:submit="saveUnit">
                    <div class="modal-body org-modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark small d-inline-flex align-items-center gap-1">
                                    <span>Kode Unit <span class="text-danger">*</span></span>
                                    <x-custom.tooltip-hint text="Kode singkat unik yang digunakan sistem untuk menandai kepemilikan data unit ini (contoh: HQ, DIV-FIN, CAB-01)." />
                                </label>
                                <input type="text" class="form-control font-monospace" wire:model="code" placeholder="Contoh: DIV-FINANCE">
                                <small class="text-muted">Huruf kapital/angka, tanda hubung, titik, atau underscore.</small>
                                @error('code') <span class="text-danger small d-block">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark small">Nama Unit <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" wire:model="name" placeholder="Contoh: Divisi Keuangan">
                                @error('name') <span class="text-danger small d-block">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark small">Tipe Unit <span class="text-danger">*</span></label>
                                <x-custom.forms.select2
                                    model="type"
                                    label="Tipe Unit"
                                    :data="$this->unitTypeOptions()"
                                    placeholder="Pilih Tipe Unit"
                                    :allow-clear="false"
                                    :required="true"
                                    :is-live="false" />
                                @error('type') <span class="text-danger small d-block">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark small d-inline-flex align-items-center gap-1">
                                    <span>Induk Unit (Opsional)</span>
                                    <x-custom.tooltip-hint text="Pilih unit atasan jika unit ini berada di bawah divisi/kantor lain, atau biarkan kosong jika ini adalah unit puncak (Top-Level)." />
                                </label>
                                <x-custom.forms.select2
                                    model="parentId"
                                    label="Induk Unit"
                                    :data="$this->parentFormOptions()"
                                    placeholder="Top-Level (Tanpa Induk)"
                                    :allow-clear="true"
                                    :is-live="false" />
                                @error('parentId') <span class="text-danger small d-block">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="orgUnitActiveSwitch" wire:model="isActive">
                                    <label class="form-check-label fw-semibold text-dark" for="orgUnitActiveSwitch">
                                        Aktifkan unit organisasi ini
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer org-modal-footer border-top px-4 py-3">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit"
                            class="btn btn-primary rounded-pill px-4 d-inline-flex align-items-center gap-1"
                            wire:loading.attr="disabled"
                            wire:target="saveUnit">
                            <span wire:loading.remove wire:target="saveUnit">
                                <em class="icon ni ni-save me-1"></em>Simpan Unit
                            </span>
                            <span wire:loading wire:target="saveUnit" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        .org-modal-header,
        .org-modal-footer {
            background: #f8fafc;
        }
        .org-modal-content,
        .org-modal-body {
            background: #ffffff;
        }
        .badge.org-depth-badge {
            --bs-badge-color: #4f46e5;
            background-color: #eef2ff !important;
            color: #4f46e5 !important;
            border: 1px solid #c7d2fe !important;
        }
        .badge.org-root-badge {
            --bs-badge-color: #047857;
            background-color: #ecfdf5 !important;
            color: #047857 !important;
            border: 1px solid #a7f3d0 !important;
        }
        .dark-mode .org-modal-content,
        [data-theme="dark"] .org-modal-content,
        [data-bs-theme="dark"] .org-modal-content,
        html.dark-mode .org-modal-content,
        body.dark-mode .org-modal-content,
        .dark-mode .org-modal-body,
        [data-theme="dark"] .org-modal-body,
        [data-bs-theme="dark"] .org-modal-body,
        html.dark-mode .org-modal-body,
        body.dark-mode .org-modal-body {
            background: #141c26 !important;
            border-color: #203247 !important;
            color: #cbd5e1 !important;
        }
        .dark-mode .org-modal-header,
        [data-theme="dark"] .org-modal-header,
        [data-bs-theme="dark"] .org-modal-header,
        html.dark-mode .org-modal-header,
        body.dark-mode .org-modal-header,
        .dark-mode .org-modal-footer,
        [data-theme="dark"] .org-modal-footer,
        [data-bs-theme="dark"] .org-modal-footer,
        html.dark-mode .org-modal-footer,
        body.dark-mode .org-modal-footer {
            background: #192534 !important;
            border-color: #203247 !important;
        }
        .dark-mode .org-modal-content .text-dark,
        [data-theme="dark"] .org-modal-content .text-dark,
        [data-bs-theme="dark"] .org-modal-content .text-dark,
        html.dark-mode .org-modal-content .text-dark,
        body.dark-mode .org-modal-content .text-dark {
            color: #f1f5f9 !important;
        }
        .dark-mode .badge.org-depth-badge,
        [data-theme="dark"] .badge.org-depth-badge,
        [data-bs-theme="dark"] .badge.org-depth-badge,
        html.dark-mode .badge.org-depth-badge,
        body.dark-mode .badge.org-depth-badge {
            --bs-badge-color: #a5b4fc;
            background-color: rgba(99, 102, 241, 0.2) !important;
            color: #a5b4fc !important;
            border-color: rgba(99, 102, 241, 0.4) !important;
        }
        .dark-mode .badge.org-root-badge,
        [data-theme="dark"] .badge.org-root-badge,
        [data-bs-theme="dark"] .badge.org-root-badge,
        html.dark-mode .badge.org-root-badge,
        body.dark-mode .badge.org-root-badge {
            --bs-badge-color: #6ee7b7;
            background-color: rgba(16, 185, 129, 0.2) !important;
            color: #6ee7b7 !important;
            border-color: rgba(16, 185, 129, 0.4) !important;
        }
    </style>

    <script @nonce>
        document.addEventListener('livewire:init', () => {
            const modalEl = document.getElementById('orgUnitModal');
            if (modalEl) {
                modalEl.addEventListener('hidden.bs.modal', () => {
                    const wireEl = modalEl.closest('[wire\\:id]');
                    if (wireEl && window.Livewire) {
                        window.Livewire.find(wireEl.getAttribute('wire:id'))?.call('resetForm');
                    }
                });
            }

            Livewire.on('open-org-unit-modal', () => {
                const el = document.getElementById('orgUnitModal');
                if (el && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(el).show();
                }
            });

            Livewire.on('close-org-unit-modal', () => {
                const el = document.getElementById('orgUnitModal');
                if (el && typeof bootstrap !== 'undefined') {
                    const instance = bootstrap.Modal.getInstance(el);
                    if (instance) {
                        instance.hide();
                    }
                }
            });
        });
    </script>
</div>
