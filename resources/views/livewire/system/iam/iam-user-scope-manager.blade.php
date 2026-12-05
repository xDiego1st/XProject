<div class="container-fluid" wire:init="loadDataInit">
    <div class="nk-content-inner">
        <div class="nk-content-body">

            <x-custom.table.executive-header
                theme="emerald"
                title="Data Scopes &amp; Batasan Unit"
                badge="IAM + OrganizationScope"
                icon="ni-shield-check"
                tooltip="Organization Scope membatasi data yang dapat dibuka setiap pengguna agar hanya mencakup unit kerja tempat ia ditugaskan beserta sub-unit di bawahnya."
                description="Tetapkan batasan akses data per pengguna ke unit organisasi (berlaku otomatis ke seluruh sub-unit turunan secara fail-closed).">
                @if ($canManage)
                    <x-slot:actions>
                        <span class="d-inline-flex"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="Tambahkan penugasan cakupan unit organisasi (Data Scope) baru untuk pengguna">
                            <button type="button"
                                class="btn exec-action-btn btn-primary shadow-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#modalAddScope"
                                aria-label="Tambah Data Scope Pengguna"
                                @click="$wire.call('prepareCreate')">
                                <em class="icon ni ni-plus-circle exec-action-icon"></em>
                                <span class="exec-action-label">Tambah Scope</span>
                            </button>
                        </span>
                    </x-slot:actions>
                    <x-slot:moreActions>
                        <x-custom.table.header-more-item
                            icon="{{ $withTrash ? 'ni-list' : 'ni-trash' }}"
                            label="{{ $withTrash ? 'Tampilkan Scope Aktif' : 'Lihat Tempat Sampah' }}"
                            wire-click="toggleSwitchTrash" />
                    </x-slot:moreActions>
                @endif
            </x-custom.table.executive-header>

            @include('livewire.system.iam.partials.iam-navigation', ['active' => 'overrides'])

            @if (! $readyToLoad)
                <x-custom.shimmer.metric-cards :count="4" />
            @else
                <div class="row g-3 mb-4">
                    <x-custom.cards.metric-card title="Total Data Scopes" :value="$stats['total']" subtitle="Semua penugasan terdaftar" theme="primary" icon="ni-lock-alt" />
                    <x-custom.cards.metric-card title="Scope Aktif" :value="$stats['active']" subtitle="Diterapkan pada query" theme="success" icon="ni-check-circle-fill" />
                    <x-custom.cards.metric-card title="Scope Unit Organisasi" :value="$stats['org_units']" subtitle="Terhubung ke pohon unit" theme="indigo" icon="ni-building" />
                    <x-custom.cards.metric-card title="Pengguna Terscope" :value="$stats['scoped_users']" subtitle="Akun dengan batasan akses" theme="info" icon="ni-users" />
                </div>
            @endif

            <x-custom.table.filter-panel-styles />

            <div x-data="{ showFilters: @entangle('showFilters') }">
                <x-custom.table.card :ready="$readyToLoad" :shimmer-rows="5" :shimmer-cols="6">
                    <x-custom.table.toolbar
                        :show-search="true"
                        search-model="textSearch"
                        search-placeholder="Cari nama/email pengguna, tipe scope, kode unit, atau label..."
                        :show-filter="true"
                        filter-target="showFilters"
                        :filter-active-count="$this->getActiveFilterCount()"
                        :show-display="true"
                        :per-page="$perPage"
                        :show-options="$show"
                        :order="$order">
                        @if ($canManage)
                            <x-slot:left>
                                <div class="d-flex align-items-center gap-2 flex-nowrap">
                                    <div class="bulk-select-wrap w-200px" wire:ignore>
                                        <select id="selectBulkAction_{{ $this->getId() }}"
                                            class="form-select js-select2"
                                            data-search="off"
                                            data-placeholder="Aksi Massal"
                                            data-csp-selectbox-id="selectBulkAction_{{ $this->getId() }}" data-csp-selectbox-model="bulkAction" data-csp-selectbox-defer="false">
                                            <option value="">Aksi Massal</option>
                                            @if ($withTrash)
                                                <option value="restore">Pulihkan Data</option>
                                                <option value="force_delete">Hapus Permanen</option>
                                            @else
                                                <option value="delete">Pindah ke Sampah</option>
                                            @endif
                                        </select>
                                    </div>
                                    <button type="button"
                                        class="btn btn-sm btn-outline-primary rounded-pill px-3"
                                        @click.prevent="$confirmBulkAction($wire, 'Yakin ingin memproses data scope yang dipilih?')"
                                        wire:loading.attr="disabled"
                                        wire:target="bulkButton"
                                        data-bs-toggle="tooltip"
                                        data-bs-title="Jalankan aksi massal untuk semua baris data scope yang terpilih">
                                        <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
                                        <span wire:loading wire:target="bulkButton" style="display: none;">
                                            <span class="spinner-border spinner-border-sm me-1"></span>Proses...
                                        </span>
                                    </button>
                                </div>
                            </x-slot:left>
                        @endif
                    </x-custom.table.toolbar>

                    <div x-show="showFilters" style="display: none;" x-transition>
                        <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Data Scope" icon="ni-filter" />
                    </div>

                    @if ($withTrash)
                        <x-custom.table.trash-banner label="data scope" />
                    @endif

                    @if ($data)
                        <x-custom.table.selection-banner
                            :selected="$selected"
                            :select-all-matching="$selectAllMatching"
                            :excluded-ids="$excludedIds"
                            :total="$data->total()"
                            label="data scope" />
                    @endif

                    <div class="p-0 card-inner table-responsive nk-tb-scrollable">
                        <table class="table table-hover align-middle mb-0" style="min-width: 880px;">
                            <thead class="user-table-head table-light text-muted small text-uppercase">
                                <tr>
                                    @if ($canManage)
                                        <th style="width: 42px;">
                                            <div class="custom-control custom-control-sm custom-checkbox notext">
                                                <input type="checkbox" class="custom-control-input" id="scope-all-{{ $this->getId() }}" wire:model.live="selectAll">
                                                <label class="custom-control-label" for="scope-all-{{ $this->getId() }}"></label>
                                            </div>
                                        </th>
                                    @endif
                                    <th>Pengguna</th>
                                    <th>
                                        <span class="d-inline-flex align-items-center gap-1">
                                            <span>Tipe Scope</span>
                                            <x-custom.tooltip-hint text="Jenis pembatasan cakupan data, seperti Unit Organisasi yang mengikuti struktur pohon divisi/bagian." />
                                        </span>
                                    </th>
                                    <th>
                                        <span class="d-inline-flex align-items-center gap-1">
                                            <span>Nilai / Unit Organisasi</span>
                                            <x-custom.tooltip-hint text="Unit organisasi yang diizinkan bagi pengguna ini. Seluruh sub-unit aktif di bawahnya otomatis ikut tercakup." />
                                        </span>
                                    </th>
                                    <th>Diberikan Oleh</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-end pe-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if ($data)
                                    @forelse ($data as $scope)
                                        @php
                                            $typeLabel = $scopeTypeLabels[$scope->scope_type] ?? \Illuminate\Support\Str::headline((string) $scope->scope_type);
                                        @endphp
                                        <tr class="user-row-item" wire:key="iam-scope-row-{{ $scope->id }}">
                                            @if ($canManage)
                                                <td>
                                                    <div class="custom-control custom-control-sm custom-checkbox notext">
                                                        <input type="checkbox"
                                                            class="custom-control-input"
                                                            id="scope-chk-{{ $scope->id }}"
                                                            wire:model.live="selected"
                                                            value="{{ $scope->id }}">
                                                        <label class="custom-control-label" for="scope-chk-{{ $scope->id }}"></label>
                                                    </div>
                                                </td>
                                            @endif
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="user-avatar bg-primary-dim text-primary sm d-none d-sm-flex flex-shrink-0">
                                                        <span>{{ strtoupper(substr((string) ($scope->user->name ?? 'US'), 0, 2)) }}</span>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold text-dark">{{ $scope->user->name ?? 'User Dihapus' }}</div>
                                                        <div class="small text-muted">{{ $scope->user->email ?? '-' }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge badge-soft-indigo rounded-pill px-2.5 py-1">
                                                    {{ $typeLabel }}
                                                </span>
                                                <div class="small font-monospace text-muted mt-0.5">{{ $scope->scope_type }}</div>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark">{{ $scope->scope_label ?: $scope->scope_value }}</div>
                                                <code class="small text-primary">{{ $scope->scope_value }}</code>
                                                @if ($scope->reason)
                                                    <div class="small text-muted text-truncate" style="max-width: 240px;">{{ $scope->reason }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="small text-muted">{{ $scope->grantedBy->name ?? 'Sistem' }}</span>
                                                <div class="small text-muted">{{ $scope->created_at?->format('d M Y H:i') }}</div>
                                            </td>
                                            <td class="text-center">
                                                <x-custom.badge.live-status
                                                    :status="$scope->is_active ? 'active' : 'inactive'"
                                                    :label="$scope->is_active ? 'Aktif' : 'Nonaktif'"
                                                    :pulse="$scope->is_active"
                                                    theme="light"
                                                    size="xs" />
                                            </td>
                                            <td class="text-end pe-4">
                                                @if ($canManage)
                                                    <div class="d-inline-flex align-items-center gap-1">
                                                        @if ($withTrash)
                                                            <button type="button"
                                                                class="btn btn-xs btn-icon btn-outline-success rounded-circle"
                                                                wire:click="restoreScope({{ $scope->id }})"
                                                                wire:loading.attr="disabled"
                                                                wire:target="restoreScope({{ $scope->id }})"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Pulihkan batasan akses scope ini dari tempat sampah"
                                                                aria-label="Pulihkan Scope">
                                                                <span wire:loading.remove wire:target="restoreScope({{ $scope->id }})">
                                                                    <em class="icon ni ni-undo"></em>
                                                                </span>
                                                                <span wire:loading wire:target="restoreScope({{ $scope->id }})" style="display: none;">
                                                                    <span class="spinner-border spinner-border-sm"></span>
                                                                </span>
                                                            </button>
                                                        @else
                                                            <button type="button"
                                                                class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                                                wire:click="editScope({{ $scope->id }})"
                                                                wire:loading.attr="disabled"
                                                                wire:target="editScope({{ $scope->id }})"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Ubah unit cakupan atau catatan scope pengguna ini"
                                                                aria-label="Edit Scope">
                                                                <span wire:loading.remove wire:target="editScope({{ $scope->id }})">
                                                                    <em class="icon ni ni-edit"></em>
                                                                </span>
                                                                <span wire:loading wire:target="editScope({{ $scope->id }})" style="display: none;">
                                                                    <span class="spinner-border spinner-border-sm"></span>
                                                                </span>
                                                            </button>

                                                            <div class="dropdown d-inline-block">
                                                                <button type="button"
                                                                    class="btn btn-xs btn-icon btn-outline-secondary rounded-circle"
                                                                    data-bs-toggle="dropdown"
                                                                    data-tooltip="Opsi lanjutan untuk data scope ini"
                                                                    data-bs-placement="top"
                                                                    aria-expanded="false"
                                                                    aria-label="Opsi lanjutan scope">
                                                                    <em class="icon ni ni-more-v"></em>
                                                                </button>
                                                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                                    <li>
                                                                        <button type="button" class="dropdown-item"
                                                                            wire:click="toggleActive({{ $scope->id }})"
                                                                            wire:loading.attr="disabled"
                                                                            wire:target="toggleActive({{ $scope->id }})">
                                                                            <span wire:loading.remove wire:target="toggleActive({{ $scope->id }})">
                                                                                <em class="icon ni {{ $scope->is_active ? 'ni-pause-circle text-warning' : 'ni-play-circle text-success' }} me-1"></em>
                                                                                <span>{{ $scope->is_active ? 'Nonaktifkan Scope' : 'Aktifkan Scope' }}</span>
                                                                            </span>
                                                                            <span wire:loading wire:target="toggleActive({{ $scope->id }})" style="display: none;">
                                                                                <span class="spinner-border spinner-border-sm me-1"></span>Memproses...
                                                                            </span>
                                                                        </button>
                                                                    </li>
                                                                    <li><hr class="dropdown-divider my-1"></li>
                                                                    <li>
                                                                        <button type="button" class="dropdown-item text-danger"
                                                                            @click.prevent="$confirmAction($wire, 'removeScope', {{ $scope->id }}, 'Cabut batasan akses scope &quot;{{ addslashes($scope->scope_value) }}&quot;?', true)"
                                                                            wire:loading.attr="disabled"
                                                                            wire:target="removeScope({{ $scope->id }})">
                                                                            <span wire:loading.remove wire:target="removeScope({{ $scope->id }})">
                                                                                <em class="icon ni ni-trash me-1"></em>
                                                                                <span>Cabut Scope</span>
                                                                            </span>
                                                                            <span wire:loading wire:target="removeScope({{ $scope->id }})" style="display: none;">
                                                                                <span class="spinner-border spinner-border-sm me-1"></span>Mencabut...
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
                                            colspan="{{ $canManage ? 7 : 6 }}"
                                            icon="ni-shield-check"
                                            title="Tidak ada data scope ditemukan"
                                            description="Tambahkan batasan unit organisasi atau tipe scope untuk membatasi akses data pengguna." />
                                    @endforelse
                                @endif
                            </tbody>
                        </table>
                    </div>

                    @if ($data)
                        <x-custom.table.pagination :paginator="$data" />
                    @endif
                </x-custom.table.card>
            </div>

        </div>
    </div>

    <x-custom.job-progress-overlay />

    <!-- Modal Add/Edit Data Scope -->
    <div class="modal fade" id="modalAddScope" tabindex="-1" aria-labelledby="modalAddScopeLabel" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content scope-modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header scope-modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold text-dark" id="modalAddScopeLabel">
                        <em class="icon ni ni-shield-check text-primary me-2"></em>
                        {{ $editingScopeId ? 'Edit Data Scope Pengguna' : 'Tambah Data Scope Pengguna' }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <form wire:submit="saveScope">
                    <div class="modal-body scope-modal-body p-4">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-bold text-dark small">Pengguna <span class="text-danger">*</span></label>
                                <x-custom.forms.select2
                                    model="userId"
                                    label="Pengguna"
                                    :data="$this->userOptions()"
                                    placeholder="Pilih Pengguna..."
                                    :allow-clear="false"
                                    :required="true"
                                    :is-live="false" />
                                @error('userId') <span class="text-danger small d-block">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark small d-inline-flex align-items-center gap-1">
                                    <span>Tipe Scope <span class="text-danger">*</span></span>
                                    <x-custom.tooltip-hint text="Pilih jenis pembatasan akses data. Unit Organisasi adalah tipe standar yang mengikuti hirarki struktur unit." />
                                </label>
                                <x-custom.forms.select2
                                    model="scopeType"
                                    label="Tipe Scope"
                                    :data="$this->scopeTypeOptions()"
                                    placeholder="Pilih Tipe Scope"
                                    :allow-clear="false"
                                    :required="true"
                                    :is-live="true" />
                                @error('scopeType') <span class="text-danger small d-block">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-md-6">
                                @if ($scopeType === \App\Platform\Iam\IamUserScope::TYPE_ORGANIZATION_UNIT)
                                    <label class="form-label fw-bold text-dark small d-inline-flex align-items-center gap-1">
                                        <span>Unit Organisasi <span class="text-danger">*</span></span>
                                        <x-custom.tooltip-hint text="Pengguna yang ditugaskan ke unit ini otomatis diizinkan mengakses data unit tersebut beserta sub-unit aktif di bawahnya." />
                                    </label>
                                    <x-custom.forms.select2
                                        model="scopeValue"
                                        label="Unit Organisasi"
                                        :data="$this->organizationUnitOptions()"
                                        placeholder="Pilih Unit Organisasi..."
                                        :allow-clear="false"
                                        :required="true"
                                        :is-live="false" />
                                    <small class="text-muted">Otomatis mencakup seluruh sub-unit turunan yang aktif.</small>
                                @else
                                    <label class="form-label fw-bold text-dark small">Nilai Batasan (Value) <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" wire:model="scopeValue" placeholder="Contoh: DIV-FINANCE atau CAB-01">
                                    <small class="text-muted">Masukkan kode atau identifier batasan akses yang valid.</small>
                                @endif
                                @error('scopeValue') <span class="text-danger small d-block">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark small">Label Tampilan (Opsional)</label>
                                <input type="text" class="form-control" wire:model="scopeLabel" placeholder="Otomatis dari nama unit jika dikosongkan">
                                @error('scopeLabel') <span class="text-danger small d-block">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark small">Alasan / Catatan (Opsional)</label>
                                <input type="text" class="form-control" wire:model="reason" placeholder="Contoh: Kepala Divisi Regional">
                                @error('reason') <span class="text-danger small d-block">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="scopeActiveSwitch" wire:model="isActive">
                                    <label class="form-check-label fw-semibold text-dark" for="scopeActiveSwitch">
                                        Aktifkan scope ini
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer scope-modal-footer border-top px-4 py-3">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit"
                            class="btn btn-primary rounded-pill px-4 d-inline-flex align-items-center gap-1"
                            wire:loading.attr="disabled"
                            wire:target="saveScope">
                            <span wire:loading.remove wire:target="saveScope">
                                <em class="icon ni ni-save me-1"></em>Simpan Scope
                            </span>
                            <span wire:loading wire:target="saveScope" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        .scope-modal-header,
        .scope-modal-footer {
            background: #f8fafc;
        }
        .scope-modal-content,
        .scope-modal-body {
            background: #ffffff;
        }
        .dark-mode .scope-modal-content,
        [data-theme="dark"] .scope-modal-content,
        [data-bs-theme="dark"] .scope-modal-content,
        html.dark-mode .scope-modal-content,
        body.dark-mode .scope-modal-content,
        .dark-mode .scope-modal-body,
        [data-theme="dark"] .scope-modal-body,
        [data-bs-theme="dark"] .scope-modal-body,
        html.dark-mode .scope-modal-body,
        body.dark-mode .scope-modal-body {
            background: #141c26 !important;
            border-color: #203247 !important;
            color: #cbd5e1 !important;
        }
        .dark-mode .scope-modal-header,
        [data-theme="dark"] .scope-modal-header,
        [data-bs-theme="dark"] .scope-modal-header,
        html.dark-mode .scope-modal-header,
        body.dark-mode .scope-modal-header,
        .dark-mode .scope-modal-footer,
        [data-theme="dark"] .scope-modal-footer,
        [data-bs-theme="dark"] .scope-modal-footer,
        html.dark-mode .scope-modal-footer,
        body.dark-mode .scope-modal-footer {
            background: #192534 !important;
            border-color: #203247 !important;
        }
        .dark-mode .scope-modal-content .text-dark,
        [data-theme="dark"] .scope-modal-content .text-dark,
        [data-bs-theme="dark"] .scope-modal-content .text-dark,
        html.dark-mode .scope-modal-content .text-dark,
        body.dark-mode .scope-modal-content .text-dark {
            color: #f1f5f9 !important;
        }
    </style>

    <script @nonce>
        document.addEventListener('livewire:init', () => {
            const modalEl = document.getElementById('modalAddScope');
            if (modalEl) {
                modalEl.addEventListener('hidden.bs.modal', () => {
                    const wireEl = modalEl.closest('[wire\\:id]');
                    if (wireEl && window.Livewire) {
                        window.Livewire.find(wireEl.getAttribute('wire:id'))?.call('resetForm');
                    }
                });
            }

            Livewire.on('open-scope-modal', () => {
                const el = document.getElementById('modalAddScope');
                if (el && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(el).show();
                }
            });

            Livewire.on('close-scope-modal', () => {
                const el = document.getElementById('modalAddScope');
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
