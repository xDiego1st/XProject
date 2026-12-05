<div wire:init="loadDataInit">
    <div class="nk-content ">
        <div class="container-fluid">
            <div class="nk-content-inner">
                <div class="nk-content-body">
                    @if (!($isEmbedded ?? false))
                        <x-custom.table.executive-header
                            theme="emerald"
                            title="Manajemen Role & Hirarki Peran"
                            badge="IAM ROLE GOVERNANCE"
                            icon="ni-shield-star"
                            tooltip="Kelola daftar peran jabatan pengguna beserta skala tingkat wewenang (Role Hierarchy Level 1–100)."
                            description="Kelola daftar peran sistem, tingkat hirarki wewenang, dan pemetaan anggota (terdapat {{ $data ? $data->total() : '...' }} role terdaftar).">
                            <x-slot:actions>
                                @if (auth()->user()?->hasRole('SUPER-ADMIN') || auth()->user()?->can('iam.manage'))
                                    <x-custom.table.header-action-button
                                        wire-click="openCreateRoleModal"
                                        wire-target="openCreateRoleModal"
                                        variant="primary"
                                        icon="ni-plus"
                                        label="Buat Role Baru"
                                        tooltip="Buat peran (role) kustom baru lengkap dengan level hirarki wewenang" />
                                @endif
                                <x-custom.table.header-action-button
                                    href="{{ route('admin.iam.access.index') }}"
                                    wire:navigate
                                    variant="ghost"
                                    icon="ni-shield-check"
                                    label="Matriks Izin Role"
                                    tooltip="Buka halaman pengaturan centang hak akses untuk seluruh role" />
                            </x-slot:actions>
                        </x-custom.table.executive-header>

                        @include('livewire.system.iam.partials.iam-navigation', ['active' => 'access'])
                    @endif

                    <x-custom.table.filter-panel-styles />

                    @if (! $readyToLoad)
                        <x-custom.shimmer.table :rows="6" :cols="6" />
                    @else
                    <div class="nk-block" x-data="{ showFilters: @entangle('showFilters') }">
                        <x-custom.table.card>
                            <x-custom.table.toolbar
                                :show-search="true"
                                search-model="search"
                                search-placeholder="Cari nama role atau nama tampilan..."
                                :show-filter="true"
                                filter-target="showFilters"
                                :filter-active-count="$this->getActiveFilterCount()"
                                :show-display="true"
                                :per-page="$perPage"
                                :show-options="$show"
                                :show-order="false">
                                <x-slot:left>
                                    <div class="d-flex align-items-center gap-2 flex-nowrap">
                                        <div class="form-wrap" style="min-width: 190px;" wire:ignore>
                                            <select id="selectBulkAction_{{ $this->getId() }}" class="form-select js-select2"
                                                data-search="on" data-placeholder="Pilih Aksi Massal"
                                                wire:model="bulkAction"
                                                data-csp-selectbox-id="selectBulkAction_{{ $this->getId() }}" data-csp-selectbox-model="bulkAction">
                                                <option value="">Aksi Massal</option>
                                                @if (auth()->user()->hasRole('SUPER-ADMIN') || auth()->user()->hasPermissionTo('iam.manage'))
                                                    <option value="delete">Hapus Role Kustom</option>
                                                @endif
                                            </select>
                                        </div>
                                        <button type="button"
                                            class="btn btn-sm btn-primary rounded-pill px-3"
                                            wire:click.prevent="bulkButton"
                                            wire:loading.attr="disabled"
                                            wire:target="bulkButton"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="Jalankan aksi massal untuk baris role yang dicentang">
                                            <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
                                            <span wire:loading wire:target="bulkButton" style="display: none;">
                                                <span class="spinner-border spinner-border-sm"></span>
                                            </span>
                                        </button>
                                        @if (($isEmbedded ?? false) && (auth()->user()?->hasRole('SUPER-ADMIN') || auth()->user()?->can('iam.manage')))
                                            <button type="button"
                                                class="btn btn-sm btn-success rounded-pill px-3"
                                                wire:click="openCreateRoleModal"
                                                wire:loading.attr="disabled"
                                                wire:target="openCreateRoleModal">
                                                <span wire:loading.remove wire:target="openCreateRoleModal">
                                                    <em class="icon ni ni-plus me-1"></em>Buat Role
                                                </span>
                                                <span wire:loading wire:target="openCreateRoleModal" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm me-1"></span>Membuka...
                                                </span>
                                            </button>
                                        @endif
                                    </div>
                                </x-slot:left>
                            </x-custom.table.toolbar>

                            <x-custom.table.selection-banner
                                :selected="$selected"
                                :select-all-matching="$selectAllMatching"
                                :excluded-ids="$excludedIds"
                                :total="$data->total()"
                                label="role" />

                            <div x-show="showFilters" style="display: none;" x-transition>
                                <x-custom.table.filter-panel :component="$this" title="Filter Role" icon="ni-filter-fill" />
                            </div>

                            <div class="p-0 card-inner table-responsive nk-tb-scrollable">
                                <table class="table table-hover align-middle mb-0" style="min-width: 780px;">
                                    <thead class="user-table-head table-light text-muted small text-uppercase">
                                        <tr>
                                            <th class="ps-4" style="width: 48px;">
                                                <div class="custom-control custom-control-sm custom-checkbox notext">
                                                    <input type="checkbox" class="custom-control-input"
                                                        id="uid-all" wire:model.live="selectAll">
                                                    <label class="custom-control-label" for="uid-all"></label>
                                                </div>
                                            </th>
                                            <th>Nama Peran (Role)</th>
                                            <th class="text-center">
                                                <span class="d-inline-flex align-items-center gap-1">
                                                    <span>Level Hirarki</span>
                                                    <x-custom.tooltip-hint text="Role Hierarchy Level (1–100) menentukan tingkatan wewenang. Pengguna tidak dapat mengubah atau menghapus akun yang memiliki level peran lebih tinggi darinya." />
                                                </span>
                                            </th>
                                            <th class="text-center">Pengguna</th>
                                            <th class="text-center">Izin Aktif</th>
                                            <th class="text-center">Tipe Role</th>
                                            <th class="text-end pe-4">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($data as $role)
                                            @php
                                                $isSysRole = (bool) $role->is_system;
                                                $roleLevel = (int) ($role->level ?? 10);
                                                $roleColor = match (strtoupper((string) $role->name)) {
                                                    'SUPER-ADMIN' => 'danger',
                                                    'ADMIN', 'ADMINISTRATOR' => 'primary',
                                                    'MANAGER' => 'info',
                                                    default => 'secondary',
                                                };
                                                $roleIcon = match (strtoupper((string) $role->name)) {
                                                    'SUPER-ADMIN' => 'ni ni-shield-star',
                                                    'ADMIN', 'ADMINISTRATOR' => 'ni ni-shield-check',
                                                    'MANAGER' => 'ni ni-briefcase',
                                                    default => 'ni ni-shield',
                                                };
                                            @endphp
                                            <tr class="user-row-item" wire:key="role-row-{{ $role->id }}">
                                                <td class="ps-4">
                                                    <div class="custom-control custom-control-sm custom-checkbox notext">
                                                        <input type="checkbox" class="custom-control-input"
                                                            id="uid{{ $role->id }}" wire:model.live="selected"
                                                            value="{{ $role->id }}">
                                                        <label class="custom-control-label" for="uid{{ $role->id }}"></label>
                                                    </div>
                                                </td>
                                                <td>
                                                    <a href="/system/iam/roles/{{ $role->id }}" class="d-inline-flex align-items-center gap-2.5 text-decoration-none">
                                                        <div class="user-avatar sm bg-{{ $roleColor }}">
                                                            <em class="icon {{ $roleIcon }}"></em>
                                                        </div>
                                                        <div>
                                                            <div class="fw-bold text-dark">{{ $role->name }}</div>
                                                            <code class="small text-muted">{{ $role->name }}</code>
                                                        </div>
                                                    </a>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge badge-soft-indigo font-monospace rounded-pill px-2.5 py-1"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-title="Tingkat wewenang {{ $roleLevel }} dari skala maksimal 100">
                                                        Lv. {{ $roleLevel }}
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="fw-semibold text-dark">{{ number_format($role->users_count) }}</span>
                                                    <span class="text-muted small">Akun</span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="fw-semibold text-dark">{{ $role->name === 'SUPER-ADMIN' ? 'Semua' : number_format($role->permissions_count) }}</span>
                                                    <span class="text-muted small">Izin</span>
                                                </td>
                                                <td class="text-center">
                                                    @if ($isSysRole)
                                                        <x-custom.badge.live-status status="rose" :pulse="false" size="xs" label="System Role"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-title="Peran bawaan inti sistem yang dilindungi agar tidak terhapus secara tidak sengaja" />
                                                    @else
                                                        <x-custom.badge.live-status status="emerald" :pulse="false" size="xs" label="Custom Role"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-title="Peran tambahan yang dapat disesuaikan maupun dihapus bila sudah tidak digunakan" />
                                                    @endif
                                                </td>
                                                <td class="text-end pe-4">
                                                    <div class="d-inline-flex align-items-center gap-1">
                                                        <a href="/system/iam/roles/{{ $role->id }}"
                                                            class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-title="Lihat detail anggota, hak akses, dan pengaturan role ini"
                                                            aria-label="Lihat Detail Role">
                                                            <em class="icon ni ni-eye"></em>
                                                        </a>

                                                        <div class="dropdown d-inline-block">
                                                            <button type="button"
                                                                class="btn btn-xs btn-icon btn-outline-secondary rounded-circle"
                                                                data-bs-toggle="dropdown"
                                                                data-tooltip="Opsi lanjutan untuk role {{ $role->name }}"
                                                                data-bs-placement="top"
                                                                aria-expanded="false"
                                                                aria-label="Menu aksi role">
                                                                <em class="icon ni ni-more-v"></em>
                                                            </button>
                                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                                <li>
                                                                    <a class="dropdown-item" href="/system/iam/roles/{{ $role->id }}">
                                                                        <em class="icon ni ni-eye text-primary me-1"></em><span>Lihat Detail</span>
                                                                    </a>
                                                                </li>
                                                                <li>
                                                                    <button type="button" class="dropdown-item"
                                                                        wire:click.prevent="cloneRole({{ $role->id }})"
                                                                        wire:loading.attr="disabled"
                                                                        wire:target="cloneRole({{ $role->id }})">
                                                                        <span wire:loading.remove wire:target="cloneRole({{ $role->id }})">
                                                                            <em class="icon ni ni-copy text-info me-1"></em><span>Gandakan (Clone) Role</span>
                                                                        </span>
                                                                        <span wire:loading wire:target="cloneRole({{ $role->id }})" style="display: none;">
                                                                            <span class="spinner-border spinner-border-sm me-1"></span>Menggandakan...
                                                                        </span>
                                                                    </button>
                                                                </li>
                                                                @if (!$isSysRole)
                                                                    <li><hr class="dropdown-divider my-1"></li>
                                                                    <li>
                                                                        <button type="button" class="dropdown-item text-danger"
                                                                            wire:click.prevent="deleteRole({{ $role->id }})"
                                                                            wire:confirm="Yakin ingin menghapus role ini?"
                                                                            wire:loading.attr="disabled"
                                                                            wire:target="deleteRole({{ $role->id }})">
                                                                            <span wire:loading.remove wire:target="deleteRole({{ $role->id }})">
                                                                                <em class="icon ni ni-trash me-1"></em><span>Hapus Role</span>
                                                                            </span>
                                                                            <span wire:loading wire:target="deleteRole({{ $role->id }})" style="display: none;">
                                                                                <span class="spinner-border spinner-border-sm me-1"></span>Menghapus...
                                                                            </span>
                                                                        </button>
                                                                    </li>
                                                                @endif
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <x-custom.table.empty-state
                                                colspan="7"
                                                icon="ni-shield"
                                                title="Tidak ada data role ditemukan"
                                                description="Belum ada peran yang cocok dengan kata kunci pencarian atau filter yang dipilih." />
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <x-custom.table.pagination :paginator="$data" />
                        </x-custom.table.card>
                    </div>
                    @endif

                    @if (method_exists($this, 'alertEvent'))
                        <x-custom.job-progress-overlay />
                    @endif

                    @if ($showCreateRoleModal)
                        <div class="modal fade show d-block" id="modalCreateRole" tabindex="-1" role="dialog" style="background: rgba(15, 23, 42, 0.65); z-index: 1055;">
                            <div class="modal-dialog modal-dialog-centered" role="document">
                                <div class="modal-content border-0 shadow-lg rounded-4">
                                    <div class="modal-header border-bottom">
                                        <h5 class="modal-title fw-bold">
                                            <em class="icon ni ni-shield-star text-primary me-2"></em>Buat Role Kustom Baru
                                        </h5>
                                        <button type="button" class="btn-close" wire:click="closeCreateRoleModal" aria-label="Tutup"></button>
                                    </div>
                                    <form wire:submit.prevent="createRole">
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Nama Role <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control @error('newRoleName') is-invalid @enderror"
                                                    wire:model.defer="newRoleName" placeholder="Contoh: AUDITOR-INTERNAL" maxlength="60" required>
                                                <div class="form-text">Akan dinormalisasi ke huruf besar (A–Z, 0–9, tanda hubung/garis bawah).</div>
                                                @error('newRoleName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Level Hirarki (1 – {{ auth()->user()?->hasRole('SUPER-ADMIN') ? 99 : max(1, (auth()->user()?->highestRoleLevel() ?? 10) - 1) }}) <span class="text-danger">*</span></label>
                                                <input type="number" class="form-control @error('newRoleLevel') is-invalid @enderror"
                                                    wire:model.defer="newRoleLevel" min="1" max="{{ auth()->user()?->hasRole('SUPER-ADMIN') ? 99 : max(1, (auth()->user()?->highestRoleLevel() ?? 10) - 1) }}" required>
                                                <div class="form-text">Skala referensi: USER=10, MANAGER=50, ADMIN=80, SUPER-ADMIN=100.</div>
                                                @error('newRoleLevel') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Salin Izin Dari Role (Opsional)</label>
                                                <div wire:ignore wire:key="create-role-clone-select-{{ $this->getId() }}">
                                                    <select id="cloneFromRoleSelect_{{ $this->getId() }}"
                                                        class="form-select js-select2"
                                                        data-search="on"
                                                        data-dropdown-parent="#modalCreateRole"
                                                        data-placeholder="Kosongkan untuk role tanpa izin awal"
                                                        wire:model="cloneFromRoleId"
                                                        data-csp-selectbox-id="cloneFromRoleSelect_{{ $this->getId() }}"
                                                        data-csp-selectbox-model="cloneFromRoleId">
                                                        <option value="">— Tanpa salin izin —</option>
                                                        @foreach ($this->templateRoleOptions as $roleId => $roleLabel)
                                                            <option value="{{ $roleId }}">{{ $roleLabel }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                @error('cloneFromRoleId') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                            </div>
                                            <div class="mb-0">
                                                <label class="form-label fw-semibold">Deskripsi Role</label>
                                                <textarea class="form-control @error('newRoleDescription') is-invalid @enderror"
                                                    wire:model.defer="newRoleDescription" rows="2" maxlength="255"
                                                    placeholder="Jelaskan ruang lingkup wewenang role ini..."></textarea>
                                                @error('newRoleDescription') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-light" wire:click="closeCreateRoleModal">Batal</button>
                                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="createRole">
                                                <span wire:loading.remove wire:target="createRole">
                                                    <em class="icon ni ni-check me-1"></em>Simpan Role
                                                </span>
                                                <span wire:loading wire:target="createRole" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...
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
        </div>
    </div>
</div>
