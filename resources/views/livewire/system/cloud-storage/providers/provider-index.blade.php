<div class="container-fluid" wire:init="loadDataInit">
    <div class="nk-content-inner">
        <div class="nk-content-body">
            <x-custom.table.executive-header
                theme="sky"
                status-label="Multi-Provider Vault"
                title="Cloud Storage Connections"
                badge="S3 · GDrive · Local"
                icon="ni-cloud"
                tooltip="Daftar akun penyedia penyimpanan awan yang dihubungkan ke aplikasi (mendukung S3/GCS Bucket kompatibel seperti AWS S3, MinIO, Cloudflare R2, Google Drive OAuth, hingga Disk Privat Lokal)."
                description="Kelola koneksi penyimpanan lokal privat, S3-Compatible (AWS/MinIO/R2), dan Google Drive.">
                <x-slot:actions>
                    <x-custom.table.header-action-button
                        wire-click="addProvider"
                        loading-label="Membuka..."
                        variant="primary"
                        icon="ni-plus"
                        label="Add Connection"
                        tooltip="Tambahkan koneksi penyimpanan awan baru"
                        data-bs-title="Tambahkan koneksi penyimpanan awan baru" />
                </x-slot:actions>
                <x-slot:moreActions>
                    <x-custom.table.header-more-item
                        href="{{ route('admin.system.storage.dashboard') }}"
                        wire:navigate
                        icon="ni-activity-round"
                        label="Cloud Health & Analytics" />
                    <x-custom.table.header-more-item
                        href="{{ route('admin.system.storage.queue.index') }}"
                        wire:navigate
                        icon="ni-layers"
                        label="Upload Queue Monitor" />
                </x-slot:moreActions>
            </x-custom.table.executive-header>

            @if (session('success'))
                <div class="alert alert-success alert-icon mb-3">
                    <em class="icon ni ni-check-circle"></em> {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-icon mb-3">
                    <em class="icon ni ni-cross-circle"></em> {{ session('error') }}
                </div>
            @endif

            @if (! $readyToLoad)
                <x-custom.shimmer.table :rows="5" :cols="6" />
            @else
                <div class="nk-block" x-data="{ showFilters: @entangle('showFilters'), showSearch: false }">
                    <div class="card card-bordered card-stretch">
                        <div class="card-inner-group">
                            <div class="card-inner position-relative card-tools-toggle">
                                <div class="card-title-group">
                                    <div class="card-tools">
                                        <div class="flex-nowrap form-inline gy-3 gx-3">
                                            <div class="form-wrap w-200px bulk-select-wrap" wire:ignore wire:key="bulk-select-{{ $this->getId() }}">
                                                <select id="selectBulkAction_{{ $this->getId() }}" class="form-select js-select2" data-search="off" data-placeholder="Bulk Action" wire:model="bulkAction" data-csp-selectbox-id="selectBulkAction_{{ $this->getId() }}" data-csp-selectbox-model="bulkAction" data-csp-selectbox-defer="false">
                                                    <option value="">Bulk Action</option>
                                                    <option value="delete">Hapus Koneksi Terpilih</option>
                                                </select>
                                            </div>
                                            <div class="btn-wrap">
                                                <button type="button" class="btn btn-dim btn-outline-light {{ isset($bulkAction) && $bulkAction ? '' : 'disabled' }}" @click.prevent="$confirmBulkAction($wire, 'Yakin ingin menghapus koneksi penyimpanan yang dipilih?')" wire:loading.attr="disabled" wire:target="bulkButton">
                                                    <span wire:loading.remove wire:target="bulkButton">Apply</span>
                                                    <span wire:loading wire:target="bulkButton" style="display: none;">Memproses...</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-tools me-n1">
                                        <ul class="btn-toolbar gx-1">
                                            <li>
                                                <a href="#" class="btn btn-icon text-warning" @click.prevent="showSearch = !showSearch"><em class="icon ni ni-search"></em></a>
                                            </li>
                                            <li class="btn-toolbar-sep"></li>
                                            <li>
                                                <div class="dropdown">
                                                    <a href="#" class="btn btn-trigger btn-icon dropdown-toggle" data-bs-toggle="dropdown">
                                                        <em class="icon ni ni-setting text-info"></em>
                                                    </a>
                                                    <div class="dropdown-menu dropdown-menu-xs dropdown-menu-end">
                                                        <ul class="link-check">
                                                            <li><span>Show</span></li>
                                                            @foreach ($show as $s)
                                                                <li class="{{ $perPage == $s ? 'active' : '' }}">
                                                                    <a href="#" wire:click.prevent="$set('perPage', {{ $s }})">{{ $s }}</a>
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    </div>
                                                </div>
                                            </li>
                                            <li>
                                                <a href="#" @click.prevent="showFilters = !showFilters" class="btn btn-trigger btn-icon {{ $showFilters ? 'text-primary bg-soft-primary' : 'text-secondary' }}" title="Show/Hide Filter">
                                                    <em class="icon ni ni-filter"></em>
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="card-search search-wrap" :class="{ 'active': showSearch }">
                                    <div class="card-body">
                                        <div class="search-content">
                                            <a href="#" class="search-back btn btn-icon" @click.prevent="showSearch = false"><em class="icon ni ni-arrow-left"></em></a>
                                            <input wire:model.live.debounce.300ms="textSearch" type="text" class="border-transparent form-control form-focus-none" placeholder="Cari nama atau driver...">
                                            <button type="button" class="search-submit btn btn-icon"><em class="icon ni ni-search text-success"></em></button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div x-show="showFilters" style="display: none;" x-transition>
                                <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Koneksi" icon="ni-filter-fill" />
                            </div>

                            <div class="p-0 card-inner table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="user-table-head text-muted small text-uppercase">
                                        <tr>
                                            <th class="ps-4" style="width: 44px;">
                                                <div class="custom-control custom-control-sm custom-checkbox notext">
                                                    <input type="checkbox" class="custom-control-input" id="uid-all" wire:model.live="selectAll">
                                                    <label class="custom-control-label" for="uid-all"></label>
                                                </div>
                                            </th>
                                            <th>Connection Name</th>
                                            <th>
                                                <span class="d-inline-flex align-items-center gap-1">
                                                    <span>Driver</span>
                                                    <x-custom.tooltip-hint text="Jenis layanan penyimpanan yang dipakai (S3/GCS Bucket kompatibel, Google Drive OAuth, atau Disk Lokal Privat)." />
                                                </span>
                                            </th>
                                            <th>
                                                <span class="d-inline-flex align-items-center gap-1">
                                                    <span>Root Folder</span>
                                                    <x-custom.tooltip-hint text="Batas folder utama tempat berkas disimpan agar terisolasi rapi dan tidak mencampuri folder lain di akun cloud." />
                                                </span>
                                            </th>
                                            <th>
                                                <span class="d-inline-flex align-items-center gap-1">
                                                    <span>Health</span>
                                                    <x-custom.tooltip-hint text="Kondisi sambungan terakhir ke penyedia layanan penyimpanan awan." />
                                                </span>
                                            </th>
                                            <th>Default</th>
                                            <th class="text-end pe-4">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($data as $conn)
                                            <tr wire:key="conn-{{ $conn->id }}">
                                                <td class="ps-4">
                                                    <div class="custom-control custom-control-sm custom-checkbox notext">
                                                        <input type="checkbox" class="custom-control-input" id="uid{{ $conn->id }}" wire:model.live="selected" value="{{ $conn->id }}">
                                                        <label class="custom-control-label" for="uid{{ $conn->id }}"></label>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="fw-bold">{{ $conn->name }}</span>
                                                    @if (! $conn->is_active)
                                                        <span class="badge badge-soft-slate rounded-pill ms-1">Inactive</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="badge badge-soft-primary rounded-pill">{{ $conn->driver_label }}</span>
                                                </td>
                                                <td>
                                                    <span class="font-monospace fs-12px">{{ $conn->root_folder ?: '/' }}</span>
                                                </td>
                                                <td>
                                                    <x-custom.badge.live-status
                                                        :status="$conn->health_status === 'healthy' ? 'success' : ($conn->health_status === 'unhealthy' ? 'danger' : 'warning')"
                                                        theme="light"
                                                        :label="ucfirst($conn->health_status ?: 'unknown')"
                                                        size="xs" />
                                                </td>
                                                <td>
                                                    @if ($conn->is_default)
                                                        <span class="badge badge-soft-info rounded-pill">Default</span>
                                                    @else
                                                        <span class="text-soft fs-12px">-</span>
                                                    @endif
                                                </td>
                                                <td class="text-end pe-4">
                                                    <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                                        <button type="button"
                                                            wire:click.prevent="checkHealth({{ $conn->id }})"
                                                            wire:loading.attr="disabled"
                                                            wire:target="checkHealth({{ $conn->id }})"
                                                            class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-title="Uji sambungan langsung ke penyedia penyimpanan ini"
                                                            title="Test Health">
                                                            <span wire:loading.remove wire:target="checkHealth({{ $conn->id }})">
                                                                <em class="icon ni ni-activity"></em>
                                                            </span>
                                                            <span wire:loading wire:target="checkHealth({{ $conn->id }})" style="display: none;">
                                                                <span class="spinner-border spinner-border-sm" style="width: 12px; height: 12px;" role="status" aria-hidden="true"></span>
                                                            </span>
                                                        </button>

                                                        <div class="dropdown">
                                                            <a href="#" class="dropdown-toggle btn btn-xs btn-icon btn-trigger rounded-circle"
                                                                data-bs-toggle="dropdown"
                                                                title="Opsi koneksi lainnya">
                                                                <em class="icon ni ni-more-v"></em>
                                                            </a>
                                                            <div class="dropdown-menu dropdown-menu-end shadow-sm">
                                                                <ul class="link-list-opt no-bdr">
                                                                    <li>
                                                                        <a href="#" wire:click.prevent="checkHealth({{ $conn->id }})">
                                                                            <em class="icon ni ni-activity text-primary"></em><span>Test Health</span>
                                                                        </a>
                                                                    </li>
                                                                    <li>
                                                                        <a href="{{ route('admin.system.storage.providers.settings', ['id' => encrypt($conn->id)]) }}">
                                                                            <em class="icon ni ni-setting text-info"></em><span>Settings</span>
                                                                        </a>
                                                                    </li>
                                                                    @if (! $conn->is_default)
                                                                        <li>
                                                                            <a href="#" wire:click.prevent="openModalAsk('Set Default', '{{ encrypt($conn->id) }}')">
                                                                                <em class="icon ni ni-star text-warning"></em><span>Set Default</span>
                                                                            </a>
                                                                        </li>
                                                                    @endif
                                                                    <li>
                                                                        <a href="#" wire:click.prevent="openModalAsk('Toggle Active', '{{ encrypt($conn->id) }}')">
                                                                            <em class="icon ni ni-power"></em><span>{{ $conn->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                                                        </a>
                                                                    </li>
                                                                    <li class="divider"></li>
                                                                    <li>
                                                                        <a href="#" wire:click.prevent="openModalAsk('Delete', '{{ encrypt($conn->id) }}')">
                                                                            <em class="icon ni ni-trash text-danger"></em><span class="text-danger">Delete</span>
                                                                        </a>
                                                                    </li>
                                                                </ul>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <x-custom.table.empty-state
                                                colspan="7"
                                                icon="ni-cloud"
                                                title="Belum ada koneksi cloud storage terdaftar."
                                                description="Klik tombol Add Connection di kanan atas untuk menambahkan koneksi penyimpanan baru." />
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <x-custom.table.pagination :paginator="$data" />
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
