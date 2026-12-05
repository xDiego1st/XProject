<div class="container-fluid" wire:init="loadDataInit">


    <div class="nk-content-inner">
        <div class="nk-content-body">

            <!-- Executive Header Block -->
            <x-custom.table.executive-header
                theme="indigo"
                title="Manajemen Pengguna"
                :statusLabel="$withTrash ? 'Mode Tong Sampah' : 'Direktori Akun Aktif'"
                :badge="'Role: ' . ($f_role ?? 'SEMUA')"
                icon="ni-users"
                tooltip="Halaman ini digunakan untuk mendaftarkan pengguna baru, mengatur jabatan dan hak akses (RBAC), memantau siapa yang sedang online, serta mengelola pengaman login 2 langkah (2FA)."
                description="Pusat kendali hak akses akun, otorisasi peran (RBAC), otentikasi dua faktor (2FA), dan monitoring keaktifan sesi pengguna.">
                <x-slot:actions>
                    <!-- View Mode Pill Switch -->
                    <div class="p-1 rounded-pill d-inline-flex align-items-center gap-1 flex-shrink-0"
                        style="background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.22); backdrop-filter: blur(6px);">
                        <button type="button"
                            wire:click="setViewMode('grid')"
                            wire:loading.attr="disabled"
                            wire:target="setViewMode('grid')"
                            class="btn btn-xs rounded-pill px-2.5 px-sm-3 d-inline-flex align-items-center gap-1 {{ $viewMode === 'grid' ? 'btn-primary shadow-sm text-white' : 'text-white opacity-75' }}"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="Tampilkan daftar pengguna dalam bentuk kartu profil visual (Grid)"
                            aria-label="Tampilan Kartu Grid">
                            <span wire:loading.remove wire:target="setViewMode('grid')"><em class="icon ni ni-grid-alt fs-13px"></em></span>
                            <span wire:loading wire:target="setViewMode('grid')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                            <span class="d-none d-md-inline fw-semibold">Grid</span>
                        </button>
                        <button type="button"
                            wire:click="setViewMode('table')"
                            wire:loading.attr="disabled"
                            wire:target="setViewMode('table')"
                            class="btn btn-xs rounded-pill px-2.5 px-sm-3 d-inline-flex align-items-center gap-1 {{ $viewMode === 'table' ? 'btn-primary shadow-sm text-white' : 'text-white opacity-75' }}"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="Tampilkan daftar pengguna dalam bentuk baris tabel yang ringkas"
                            aria-label="Tampilan Tabel Baris">
                            <span wire:loading.remove wire:target="setViewMode('table')"><em class="icon ni ni-list fs-13px"></em></span>
                            <span wire:loading wire:target="setViewMode('table')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                            <span class="d-none d-md-inline fw-semibold">Tabel</span>
                        </button>
                    </div>

                    <x-custom.table.header-action-button
                        icon="ni-plus-circle"
                        label="Tambah Pengguna"
                        tooltip="Daftarkan akun pengguna baru dan atur peran aksesnya"
                        variant="primary"
                        wireClick="openUserModal()"
                        wireTarget="openUserModal"
                        loadingLabel="Membuka..." />
                </x-slot:actions>

                <x-slot:moreActions>
                    <li class="exec-more-section">Ekspor &amp; Impor Data</li>
                    <x-custom.table.header-more-item
                        icon="ni-file-xls"
                        icon-class="text-success"
                        label="Export Excel"
                        wireClick="exportExcel"
                        wireTarget="exportExcel"
                        loadingLabel="Mengekspor..." />

                    @if ($f_role == 'USER' && config('platform.extensions.import_export.enabled', true))
                        <x-custom.table.header-more-item
                            icon="ni-upload-cloud"
                            icon-class="text-info"
                            label="Import Excel"
                            wireClick="showImport"
                            wireTarget="showImport"
                            loadingLabel="Membuka..." />
                    @endif
                </x-slot:moreActions>
            </x-custom.table.executive-header>

            <!-- Colorful Modern Stat Cards Deck -->
            @if (! $readyToLoad)
                <x-custom.shimmer.metric-cards :count="4" class="mb-4" />
                <x-custom.shimmer.table :rows="7" :cols="6" />
            @else
            <div class="row g-3 mb-4">
                <!-- Card 1: Total Pengguna -->
                <div class="col-6 col-md-3">
                    <div class="user-stat-card stat-primary">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="d-inline-flex align-items-center gap-1 text-muted text-uppercase fs-11px fw-bold tracking-wider">
                                    <span>Total Pengguna</span>
                                    <x-custom.tooltip-hint text="Jumlah seluruh akun pengguna yang terdaftar sesuai kategori peran yang sedang dipilih." />
                                </span>
                                <h4 class="mb-0 text-dark fw-bold fs-24px mt-1">
                                    {{ number_format($userStats['total'] ?? $totalData) }}</h4>
                                <span class="text-primary fs-11px fw-semibold mt-1 d-inline-block">Semua akun
                                    terdaftar</span>
                            </div>
                            <div class="stat-icon-wrap bg-grad-primary">
                                <em class="icon ni ni-users-fill"></em>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: 2FA Protected -->
                <div class="col-6 col-md-3">
                    <div class="user-stat-card stat-success">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="d-inline-flex align-items-center gap-1 text-muted text-uppercase fs-11px fw-bold tracking-wider">
                                    <span>Keamanan 2FA</span>
                                    <x-custom.tooltip-hint text="Jumlah akun yang mengaktifkan kunci pengaman ganda (kode OTP dari ponsel) saat login agar akun lebih aman." />
                                </span>
                                <h4 class="mb-0 text-dark fw-bold fs-24px mt-1">
                                    {{ number_format($userStats['two_fa'] ?? 0) }}</h4>
                                <span class="text-success fs-11px fw-semibold mt-1 d-inline-block">
                                    <em class="icon ni ni-shield-check me-1"></em>Proteksi OTP Aktif
                                </span>
                            </div>
                            <div class="stat-icon-wrap bg-grad-success">
                                <em class="icon ni ni-shield-check-fill"></em>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Verified Email -->
                <div class="col-6 col-md-3">
                    <div class="user-stat-card stat-info">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="d-inline-flex align-items-center gap-1 text-muted text-uppercase fs-11px fw-bold tracking-wider">
                                    <span>Email Terverifikasi</span>
                                    <x-custom.tooltip-hint text="Jumlah akun yang alamat emailnya sudah dikonfirmasi aktif oleh pemilik akun." />
                                </span>
                                <h4 class="mb-0 text-dark fw-bold fs-24px mt-1">
                                    {{ number_format($userStats['verified'] ?? 0) }}</h4>
                                <span class="text-info fs-11px fw-semibold mt-1 d-inline-block">
                                    <em class="icon ni ni-check-circle me-1"></em>Kredensial Sah
                                </span>
                            </div>
                            <div class="stat-icon-wrap bg-grad-info">
                                <em class="icon ni ni-check-circle-fill"></em>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 4: Filter / Trash Status -->
                <div class="col-6 col-md-3">
                    <div class="user-stat-card {{ ($userStats['trashed'] ?? 0) > 0 ? 'stat-danger' : 'stat-warning' }}">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="d-inline-flex align-items-center gap-1 text-muted text-uppercase fs-11px fw-bold tracking-wider">
                                    <span>{{ ($userStats['trashed'] ?? 0) > 0 ? 'Akun Dihapus (Trash)' : 'Filter Aktif' }}</span>
                                    <x-custom.tooltip-hint text="Menampilkan jumlah akun di tong sampah yang masih bisa dipulihkan kembali, atau kategori jabatan yang sedang ditampilkan." />
                                </span>
                                <h4 class="mb-0 text-dark fw-bold fs-24px mt-1">
                                    {{ ($userStats['trashed'] ?? 0) > 0 ? number_format($userStats['trashed']) : $f_role ?? 'ALL' }}
                                </h4>
                                <span
                                    class="{{ ($userStats['trashed'] ?? 0) > 0 ? 'text-danger' : 'text-warning' }} fs-11px fw-semibold mt-1 d-inline-block">
                                    {{ ($userStats['trashed'] ?? 0) > 0 ? 'Dapat dipulihkan' : 'Kategori peran saat ini' }}
                                </span>
                            </div>
                            <div
                                class="stat-icon-wrap {{ ($userStats['trashed'] ?? 0) > 0 ? 'bg-grad-danger' : 'bg-grad-warning' }}">
                                <em
                                    class="icon ni {{ ($userStats['trashed'] ?? 0) > 0 ? 'ni-trash-fill' : 'ni-filter-fill' }}"></em>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @if (config('platform.extensions.import_export.enabled', true))
                <livewire:extensions.import.universal-import-wizard adapter="users" />
            @endif

            <!-- Main Table Block -->
            <div class="nk-block" x-data="{ showFilters: @entangle('showFilters'), showSearch: false }">
                <div class="card user-mgmt-card shadow-sm border-0 position-relative">
                    <!-- Micro Loading Indicator saat Livewire pagination atau filter berganti -->
                    <div wire:loading.delay.shortest wire:target="gotoPage, previousPage, nextPage, perPage, order, sortByRole, toggleRoleOrder, textSearch, columnSearch, toggleSwitchTrash, setViewMode" style="display: none;" class="table-micro-progress"></div>
                    <div class="card-inner-group">

                        <!-- Toolbar: Bulk Actions, Search, Filter Toggle, Sort & Trash -->
                        <div class="card-inner position-relative py-3 border-bottom">
                            <div class="card-title-group flex-wrap gap-2 align-items-center justify-content-between">

                                <!-- Left: Bulk Action Selector -->
                                <div class="card-tools">
                                    <div class="d-flex align-items-center gap-2 flex-wrap"
                                        x-data="userBulkSelect('selectBulkAction_{{ $this->getId() }}')">
                                        <div class="bulk-select-wrap" style="min-width: 220px;"
                                            wire:ignore
                                            wire:key="bulk-select-wrap-{{ $withTrash ? 'trash' : 'active' }}">
                                            <select id="selectBulkAction_{{ $this->getId() }}"
                                                class="form-select js-select2" data-search="off"
                                                data-placeholder="Pilih Aksi Massal..." wire:model="bulkAction"
                                                data-csp-selectbox-id="selectBulkAction_{{ $this->getId() }}" data-csp-selectbox-model="bulkAction" data-csp-selectbox-defer="false">
                                                <option value="">Pilih Aksi Massal...</option>
                                                @if ($withTrash)
                                                    <option value="restore">♻️ Pulihkan Akun Terpilih</option>
                                                    <option value="force_delete">💥 Hapus Data Permanen</option>
                                                @else
                                                    @role(['SUPER-ADMIN'])
                                                        <option value="reset_password">🔑 Reset Password Aman</option>
                                                        <option value="reset_2fa">🛡️ Reset Autentikasi 2FA</option>
                                                        <option value="force_logout">⚡ Force Logout Semua Sesi</option>
                                                    @endrole
                                                    <option value="delete">🗑️ Hapus Akun Terpilih</option>
                                                @endif
                                            </select>
                                        </div>

                                        <button type="button"
                                            class="btn btn-sm btn-primary rounded-3"
                                            @click.prevent="$confirmBulkAction($wire, 'Yakin ingin memproses akun pengguna yang dipilih?')"
                                            wire:loading.attr="disabled"
                                            wire:target="bulkButton"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="Jalankan aksi massal yang dipilih untuk seluruh akun yang dicentang"
                                            :disabled="!bulkActionVal || ({{ (empty($selected) && !$selectAllMatching) ? 'true' : 'false' }})"
                                            :class="{ 'disabled': !bulkActionVal || ({{ (empty($selected) && !$selectAllMatching) ? 'true' : 'false' }}) }">
                                            <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
                                            <span wire:loading wire:target="bulkButton" style="display: none;">
                                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                            </span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Right: Search, Filter, Sort, Display Settings -->
                                <div class="card-tools">
                                    <div class="d-flex align-items-center gap-1">
                                        <!-- View Mode Switcher (Grid vs Table) -->
                                        <button type="button"
                                            wire:click.prevent="setViewMode('{{ $viewMode === 'grid' ? 'table' : 'grid' }}')"
                                            class="btn btn-icon btn-trigger {{ $viewMode === 'grid' ? 'text-primary bg-primary-dim' : 'text-secondary' }}"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="{{ $viewMode === 'grid' ? 'Ubah tampilan ke bentuk tabel baris' : 'Ubah tampilan ke bentuk kartu profil (Grid)' }}">
                                            <em
                                                class="icon ni {{ $viewMode === 'grid' ? 'ni-list' : 'ni-grid-alt' }} fs-16px"></em>
                                        </button>

                                        <!-- Search Toggle -->
                                        <button type="button"
                                            class="btn btn-icon btn-trigger {{ !empty($textSearch) ? 'text-primary' : 'text-secondary' }}"
                                            @click.prevent="toggleSearchAndFocus($data, $refs.userSearchInput)"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="Buka kotak pencarian cepat berdasarkan nama, username, email, atau nomor HP">
                                            <em class="icon ni ni-search fs-16px"></em>
                                        </button>

                                        <!-- Filter Panel Toggle -->
                                        <button type="button" @click.prevent="showFilters = !showFilters"
                                            class="btn btn-icon btn-trigger {{ $showFilters ? 'text-primary bg-primary-dim' : 'text-secondary' }}"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="Saring daftar pengguna secara spesifik berdasarkan peran atau status keamanan 2FA">
                                            <em class="icon ni ni-filter fs-16px"></em>
                                        </button>

                                        <!-- Display Settings Dropdown (Show & Order) -->
                                        <div class="dropdown">
                                            <a href="#"
                                                class="btn btn-icon btn-trigger text-secondary"
                                                data-bs-toggle="dropdown"
                                                data-tooltip="Atur jumlah baris per halaman, urutan tingkat peran, dan urutan waktu daftar"
                                                data-bs-placement="top"
                                                aria-label="Pengaturan Tampilan">
                                                <em class="icon ni ni-setting fs-16px"></em>
                                            </a>
                                            <div class="dropdown-menu dropdown-menu-xs dropdown-menu-end shadow-sm"
                                                style="border-radius: 12px;">
                                                <ul class="link-check border-bottom pb-1 mb-1">
                                                    <li><span
                                                            class="text-muted fs-11px fw-bold text-uppercase px-3">Tampilkan
                                                            Baris</span></li>
                                                    @foreach ($show as $s)
                                                        <li class="{{ $perPage == $s ? 'active' : '' }}">
                                                            <a href="#"
                                                                wire:click.prevent="$set('perPage', {{ $s }})">{{ $s }}
                                                                Baris</a>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                                <ul class="link-check border-bottom pb-1 mb-1">
                                                    <li><span
                                                            class="text-muted fs-11px fw-bold text-uppercase px-3">Urutan
                                                            Role</span></li>
                                                    <li class="{{ $sortByRole === 'desc' ? 'active' : '' }}">
                                                        <a href="#"
                                                            wire:click.prevent="$set('sortByRole', 'desc')">
                                                            Tertinggi &rarr; Terendah
                                                        </a>
                                                    </li>
                                                    <li class="{{ $sortByRole === 'asc' ? 'active' : '' }}">
                                                        <a href="#"
                                                            wire:click.prevent="$set('sortByRole', 'asc')">
                                                            Terendah &rarr; Tertinggi
                                                        </a>
                                                    </li>
                                                </ul>
                                                <ul class="link-check">
                                                    <li><span
                                                            class="text-muted fs-11px fw-bold text-uppercase px-3">Urutan
                                                            Waktu</span></li>
                                                    <li class="{{ $order == 'desc' ? 'active' : '' }}">
                                                        <a href="#"
                                                            wire:click.prevent="$set('order', 'desc')">Terbaru
                                                            (DESC)</a>
                                                    </li>
                                                    <li class="{{ $order == 'asc' ? 'active' : '' }}">
                                                        <a href="#"
                                                            wire:click.prevent="$set('order', 'asc')">Terlama (ASC)</a>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>

                                        <!-- Trash Switcher -->
                                        @hasanyrole(['SUPER-ADMIN', 'ADMIN'])
                                            <button type="button" wire:click.prevent="toggleSwitchTrash"
                                                class="btn btn-icon btn-trigger {{ $withTrash ? 'text-white bg-danger' : 'text-danger bg-danger-dim' }}"
                                                data-bs-toggle="tooltip"
                                                data-bs-title="{{ $withTrash ? 'Keluar dari tong sampah dan kembali ke daftar akun aktif' : 'Lihat daftar akun yang telah dihapus (Tong Sampah) untuk dipulihkan' }}">
                                                <em class="icon ni {{ $withTrash ? 'ni-cross' : 'ni-trash' }}"></em>
                                            </button>
                                        @endhasanyrole
                                    </div>
                                </div>
                            </div>

                            <!-- Expandable Full-Width Search Input -->
                            <div class="w-100 mt-2 pt-2 border-top" x-show="showSearch" x-transition x-cloak>
                                <div class="form-control-wrap position-relative w-100">
                                    <div class="form-icon form-icon-left text-primary ps-2">
                                        <em class="icon ni ni-search fs-18px"></em>
                                    </div>
                                    <input type="text" x-ref="userSearchInput"
                                        wire:model.live.debounce.350ms="textSearch"
                                        class="form-control form-control-md rounded-pill ps-5 pe-5 border-primary shadow-sm w-100"
                                        placeholder="Ketik nama, username, email, atau nomor telepon untuk mencari pengguna..."
                                        @keydown.escape="clearSearchAndClose($data, $wire, 'textSearch')">
                                    <!-- Simple Close Icon Overlay inside input on the right -->
                                    <button type="button"
                                        @click.prevent="clearSearchAndClose($data, $wire, 'textSearch')"
                                        class="btn btn-icon btn-sm text-muted position-absolute end-0 top-50 translate-middle-y me-2 rounded-circle hover-text-danger"
                                        style="width: 28px; height: 28px; z-index: 5;" title="Tutup Pencarian">
                                        <em class="icon ni ni-cross fs-16px"></em>
                                    </button>
                                </div>
                            </div>
                        </div><!-- .card-inner -->

                        <!-- Filter Panel Component -->
                        <div x-show="showFilters" style="display: none;" x-transition>
                            <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Lanjutan Pengguna"
                                icon="ni-filter-fill" />
                        </div>

                        <!-- Trash Alert Banner (Shown when $withTrash is active) -->
                        <x-custom.table.trash-banner :withTrash="$withTrash" label="akun pengguna" />

                        <!-- Selection Alert Banner (Shown when items are selected, Gmail-style) -->
                        <x-custom.table.selection-banner :selected="$selected" :select-all-matching="$selectAllMatching" :excluded-ids="$excludedIds" :total="$data->total()" label="pengguna" />

                        @if ($viewMode === 'grid')
                            <!-- User Grid / Card Mode -->
                            <div class="card-inner p-3 p-md-4 table-min-height-card"
                                wire:loading.class="table-loading-state"
                                wire:target="gotoPage, previousPage, nextPage, perPage, order, sortByRole, toggleRoleOrder, textSearch, columnSearch, toggleSwitchTrash, setViewMode">
                                <!-- Top Selection Bar in Grid Mode -->
                                <div
                                    class="d-flex align-items-center justify-content-between px-3 py-2 rounded-3 border mb-3 shadow-xs flex-wrap gap-2">
                                    <div class="form-check form-check-sm d-flex align-items-center mb-0">
                                        <input type="checkbox" class="form-check-input me-2" id="uid-all-grid"
                                            wire:model.live="selectAll">
                                        <label class="form-check-label fs-12px fw-semibold text-secondary"
                                            for="uid-all-grid">
                                            Pilih Semua di Halaman Ini
                                        </label>
                                    </div>
                                    <span class="fs-12px text-muted">
                                        Menampilkan <strong>{{ $data->count() }}</strong> dari
                                        <strong>{{ $data->total() }}</strong> pengguna
                                    </span>
                                </div>

                                <div class="row g-3">
                                    @php
                                        $avatarGradients = [
                                            'background: linear-gradient(135deg, #6366f1, #4f46e5);',
                                            'background: linear-gradient(135deg, #0ea5e9, #2563eb);',
                                            'background: linear-gradient(135deg, #10b981, #0d9488);',
                                            'background: linear-gradient(135deg, #f59e0b, #ea580c);',
                                            'background: linear-gradient(135deg, #ec4899, #e11d48);',
                                            'background: linear-gradient(135deg, #8b5cf6, #7c3aed);',
                                        ];
                                    @endphp

                                    @forelse ($data as $i)
                                        @php
                                            $isMe = $i->id === auth()->id();
                                            $isSelected = $selectAllMatching || in_array((string) $i->id, array_map('strval', $selected));
                                            $isOnline = Cache::has('user-is-online-' . $i->id);
                                            $userGrad = $avatarGradients[abs(crc32((string) $i->id)) % count($avatarGradients)];
                                            $roleMeta = $i->role_meta;
                                        @endphp

                                        <div class="col-sm-6 col-lg-4 col-xxl-3"
                                            wire:key="user-card-{{ $i->id }}">
                                            <div
                                                class="card card-bordered user-grid-card h-100 shadow-none position-relative overflow-hidden transition-all {{ $isSelected ? 'is-selected' : '' }}">
                                                <!-- Card Top Accent Strip -->
                                                <div class="user-card-accent"
                                                    style="{{ $roleMeta['gradient'] ?? 'background: #64748b;' }}">
                                                </div>

                                                <div
                                                    class="card-inner p-3 d-flex flex-column justify-content-between h-100 position-relative">
                                                    <!-- Top Left: Checkbox / "Anda" Badge -->
                                                    <div class="position-absolute top-0 start-0 m-3"
                                                        style="z-index: 5;">
                                                        @if (!$isMe)
                                                            <div class="form-check form-check-sm">
                                                                <input type="checkbox" class="form-check-input"
                                                                    id="uid-card-{{ $i->id }}"
                                                                    wire:model.live="selected"
                                                                    value="{{ $i->id }}">
                                                            </div>
                                                        @else
                                                            <span
                                                                class="badge rounded-pill px-2 py-0.5 fs-10px fw-bold"
                                                                style="background: linear-gradient(135deg, #6366f1, #4f46e5); color: #fff;">
                                                                Anda
                                                            </span>
                                                        @endif
                                                    </div>

                                                    <!-- Top Right: Dropdown More Actions -->
                                                    @if (!$isMe)
                                                        <div class="position-absolute top-0 end-0 m-3"
                                                            style="z-index: 5;">
                                                            <div class="dropdown">
                                                                <button type="button"
                                                                    class="btn btn-xs btn-icon btn-trigger text-muted rounded-circle shadow-xs border"
                                                                    data-bs-toggle="dropdown"
                                                                    data-tooltip="Menu tindakan lanjutan (Ubah Role, Reset Sandi, Reset 2FA, atau Hapus Akun)"
                                                                    data-bs-placement="top"
                                                                    aria-expanded="false"
                                                                    aria-label="Menu Opsi">
                                                                    <em class="icon ni ni-more-v"></em>
                                                                </button>
                                                                <div class="dropdown-menu dropdown-menu-end shadow-sm"
                                                                    style="border-radius: 12px;">
                                                                    <ul class="link-list-opt no-bdr">
                                                                        @if ($withTrash)
                                                                            <li>
                                                                                <a href="#"
                                                                                    wire:click.prevent="openModalAsk('Pulihkan Akun', '{{ encrypt($i->id) }}')"
                                                                                    class="text-success fw-medium">
                                                                                    <em class="icon ni ni-undo text-success me-2"></em><span>Pulihkan Akun</span>
                                                                                </a>
                                                                            </li>
                                                                            <li class="divider"></li>
                                                                            <li>
                                                                                <a href="#"
                                                                                    wire:click.prevent="openModalAsk('Hapus Permanen', '{{ encrypt($i->id) }}')"
                                                                                    class="text-danger">
                                                                                    <em class="icon ni ni-trash text-danger me-2"></em><span>Hapus Permanen</span>
                                                                                </a>
                                                                            </li>
                                                                        @else
                                                                            @if (auth()->user()?->hasRole('SUPER-ADMIN'))
                                                                                <li>
                                                                                    <a href="#"
                                                                                        wire:click.prevent="openChangeRoleModal('{{ encrypt($i->id) }}')"
                                                                                        class="text-primary fw-medium">
                                                                                        <em
                                                                                            class="icon ni ni-shield-check text-primary me-2"></em><span>Berikan / Ubah Role</span>
                                                                                    </a>
                                                                                </li>
                                                                                <li class="divider"></li>
                                                                            @endif
                                                                            <li>
                                                                                <a href="#"
                                                                                    wire:click.prevent="openModalAsk('Reset Password', '{{ encrypt($i->id) }}')">
                                                                                    <em
                                                                                        class="icon ni ni-shield-star text-warning me-2"></em><span>Reset
                                                                                        Password</span>
                                                                                </a>
                                                                            </li>
                                                                            <li>
                                                                                <a href="#"
                                                                                    wire:click.prevent="openModalAsk('Reset 2FA', '{{ encrypt($i->id) }}')">
                                                                                    <em
                                                                                        class="icon ni ni-shield-off text-info me-2"></em><span>Reset
                                                                                        2FA</span>
                                                                                </a>
                                                                            </li>
                                                                            @php
                                                                                $isUserActive = (int) ($i->status_account ?? 1) === 1;
                                                                            @endphp
                                                                            <li>
                                                                                <a href="#"
                                                                                    wire:click.prevent="openModalAsk('{{ $isUserActive ? 'Tangguhkan Akun' : 'Aktifkan Akun' }}', '{{ encrypt($i->id) }}')"
                                                                                    class="{{ $isUserActive ? 'text-warning' : 'text-success' }}">
                                                                                    <em class="icon ni {{ $isUserActive ? 'ni-na text-warning' : 'ni-check-circle text-success' }} me-2"></em><span>{{ $isUserActive ? 'Tangguhkan Akun' : 'Aktifkan Akun' }}</span>
                                                                                </a>
                                                                            </li>
                                                                            <li class="divider"></li>
                                                                            <li>
                                                                                <a href="#"
                                                                                    wire:click.prevent="openModalAsk('Remove Account', '{{ encrypt($i->id) }}')"
                                                                                    class="text-danger">
                                                                                    <em
                                                                                        class="icon ni ni-trash text-danger me-2"></em><span>Hapus
                                                                                        Pengguna</span>
                                                                                </a>
                                                                            </li>
                                                                        @endif
                                                                    </ul>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endif

                                                    <!-- Center Profile Block -->
                                                    <div>
                                                        <div class="text-center pt-2 mb-3">
                                                            <!-- Centered Avatar with Status Pulse Dot -->
                                                            <div class="user-grid-avatar-wrap mb-2">
                                                                @if ($i->profile_photo_path)
                                                                    <img class="user-grid-avatar"
                                                                        src="{{ $i->profile_photo_url }}"
                                                                        alt="{{ $i->name }}" loading="lazy">
                                                                @else
                                                                    <div class="user-grid-avatar"
                                                                        style="{{ $userGrad }}">
                                                                        {{ strtoupper(substr($i->name ?: $i->username, 0, 2)) }}
                                                                    </div>
                                                                @endif
                                                                <span
                                                                    class="status-dot-pulse {{ $isOnline ? 'online' : 'offline' }}"
                                                                    title="{{ $isOnline ? 'Pengguna sedang online' : 'Offline' }}"></span>
                                                            </div>

                                                            <!-- Centered User Name -->
                                                            <h6 class="mb-1 text-truncate px-3">
                                                                <a href="{{ route('admin.users.show', encrypt($i->id)) }}"
                                                                    class="fw-bold text-dark fs-15px text-decoration-none hover-primary"
                                                                    title="{{ $i->name }}">
                                                                    {{ $i->name }}
                                                                </a>
                                                            </h6>

                                                            <!-- Centered Username Tag -->
                                                            <div class="mb-2">
                                                                <span class="user-username-tag"
                                                                    title="Username: {{ $i->username }}">
                                                                    <span
                                                                        class="at-symbol">&#64;</span><span>{{ $i->username }}</span>
                                                                </span>
                                                            </div>

                                                            <!-- Centered Role Badge & Session Badge -->
                                                            <div
                                                                class="d-flex align-items-center justify-content-center gap-1.5 flex-wrap mb-1">
                                                                <span
                                                                    class="badge rounded-pill px-2.5 py-1 fs-11px fw-bold d-inline-flex align-items-center gap-1"
                                                                    style="{{ $roleMeta['gradient'] ?? 'background: #64748b; color: #fff;' }}">
                                                                    <em
                                                                        class="icon ni {{ $roleMeta['icon'] ?? 'ni-user' }}"></em>
                                                                    <span>{{ $roleMeta['label'] ?? ($i->role_name ?: 'USER') }}</span>
                                                                </span>

                                                                @if ($isOnline)
                                                                    <span class="status-session-badge is-online"
                                                                        style="padding: 2px 8px; font-size: 10px;"
                                                                        title="Pengguna sedang aktif (Online)">
                                                                        <span class="status-session-dot"
                                                                            style="width: 5px; height: 5px;"></span>
                                                                        <span>Online</span>
                                                                    </span>
                                                                @else
                                                                    <span class="status-session-badge is-offline"
                                                                        style="padding: 2px 8px; font-size: 10px;"
                                                                        title="Pengguna tidak aktif (Offline)">
                                                                        <span class="status-session-dot"
                                                                            style="width: 5px; height: 5px;"></span>
                                                                        <span>Offline</span>
                                                                    </span>
                                                                @endif
                                                                @if ((int) ($i->status_account ?? 1) === 0)
                                                                    <x-custom.badge.live-status status="rose" :pulse="false" size="xs" label="Ditangguhkan" />
                                                                @endif
                                                            </div>
                                                        </div>

                                                        <!-- Beautified Contact Cards (Email & Phone) -->
                                                        <div
                                                            class="user-card-contact-list mb-3 d-flex flex-column gap-2">
                                                            <!-- Email Pill -->
                                                            <a href="mailto:{{ $i->email }}"
                                                                class="user-card-contact-pill pill-email text-decoration-none"
                                                                title="Kirim Email ke {{ $i->email }}">
                                                                <div class="contact-pill-icon bg-info-dim text-info">
                                                                    <em class="icon ni ni-mail-fill"></em>
                                                                </div>
                                                                <div class="contact-pill-content text-truncate">
                                                                    <span class="contact-pill-label">Email
                                                                        Pengguna</span>
                                                                    <span
                                                                        class="contact-pill-val text-truncate">{{ $i->email }}</span>
                                                                </div>
                                                                <em
                                                                    class="icon ni ni-arrow-right fs-12px text-muted contact-pill-action opacity-60"></em>
                                                            </a>

                                                            <!-- Phone / WhatsApp Pill -->
                                                            @if (!empty($i->phone))
                                                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $i->phone) }}"
                                                                    target="_blank"
                                                                    class="user-card-contact-pill pill-whatsapp text-decoration-none"
                                                                    title="Hubungi {{ $i->phone }}">
                                                                    <div
                                                                        class="contact-pill-icon bg-success-dim text-success">
                                                                        <em class="icon ni ni-whatsapp"></em>
                                                                    </div>
                                                                    <div class="contact-pill-content text-truncate">
                                                                        <span
                                                                            class="contact-pill-label">Telepon / WA</span>
                                                                        <span
                                                                            class="contact-pill-val text-success fw-bold">{{ $i->phone }}</span>
                                                                    </div>
                                                                    <span
                                                                        class="badge bg-success text-white rounded-pill px-2 py-0.5 fs-10px fw-bold">Chat</span>
                                                                </a>
                                                            @else
                                                                <div class="user-card-contact-pill pill-whatsapp is-empty"
                                                                    title="Nomor telepon belum didaftarkan">
                                                                    <div class="contact-pill-icon bg-light text-muted">
                                                                        <em class="icon ni ni-whatsapp"></em>
                                                                    </div>
                                                                    <div class="contact-pill-content text-truncate">
                                                                        <span
                                                                            class="contact-pill-label">Telepon / WA</span>
                                                                        <span
                                                                            class="contact-pill-val text-muted fst-italic">Belum
                                                                            ditambahkan</span>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                        </div>

                                                        <!-- 2FA & Last Seen Micro-Tiles -->
                                                        <div class="row g-2 mb-3">
                                                            <div class="col-6">
                                                                <div class="user-meta-tile">
                                                                    <div class="d-flex align-items-center gap-1 mb-1">
                                                                        <em
                                                                            class="icon ni {{ $i->two_factor_secret ? 'ni-shield-check text-success' : 'ni-shield-off text-danger' }} fs-14px"></em>
                                                                        <span class="meta-tile-label">Keamanan 2FA</span>
                                                                        <x-custom.tooltip-hint text="Pengaman login berlapis menggunakan kode OTP sementara dari aplikasi ponsel pengguna." />
                                                                    </div>
                                                                    <span
                                                                        class="meta-tile-badge {{ $i->two_factor_secret ? 'badge-secure' : 'badge-insecure' }}">
                                                                        {{ $i->two_factor_secret ? 'Terproteksi' : 'Nonaktif' }}
                                                                    </span>
                                                                </div>
                                                            </div>
                                                            <div class="col-6">
                                                                <div class="user-meta-tile">
                                                                    <div class="d-flex align-items-center gap-1 mb-1">
                                                                        <em
                                                                            class="icon ni ni-clock text-primary fs-14px"></em>
                                                                        <span class="meta-tile-label">Waktu
                                                                            Aktif</span>
                                                                    </div>
                                                                    <span class="meta-tile-value text-truncate"
                                                                        title="{{ $i->last_seen ? Carbon\Carbon::parse($i->last_seen)->format('d M Y, H:i') : 'Belum pernah aktif' }}">
                                                                        {{ $i->last_seen ? Carbon\Carbon::parse($i->last_seen)->diffForHumans() : 'Belum pernah' }}
                                                                    </span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Card Actions Footer -->
                                                    <div class="pt-2.5 border-top d-flex align-items-center gap-2">
                                                        <a href="{{ route('admin.users.show', encrypt($i->id)) }}"
                                                            class="btn btn-sm btn-primary rounded-pill flex-grow-1 d-inline-flex align-items-center justify-content-center gap-1.5 fs-12px shadow-xs"
                                                            style="background: linear-gradient(135deg, #4f46e5, #4338ca); border-color: #4338ca;"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-title="Buka halaman profil lengkap, hak akses, dan riwayat aktivitas akun ini">
                                                            <em class="icon ni ni-eye"></em>
                                                            <span class="fw-semibold">Detail Akun</span>
                                                        </a>

                                                        @if (!$isMe)
                                                            <button type="button"
                                                                wire:click.prevent="openUserModal('{{ encrypt($i->id) }}')"
                                                                wire:loading.attr="disabled"
                                                                wire:target="openUserModal('{{ encrypt($i->id) }}')"
                                                                class="btn btn-sm btn-outline-light text-dark rounded-pill px-3 fs-12px border hover-bg-light"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Ubah nama, email, telepon, atau informasi dasar pengguna ini">
                                                                <span wire:loading.remove wire:target="openUserModal('{{ encrypt($i->id) }}')">
                                                                    <em class="icon ni ni-edit text-warning me-1"></em><span class="fw-semibold">Edit</span>
                                                                </span>
                                                                <span wire:loading wire:target="openUserModal('{{ encrypt($i->id) }}')" style="display: none;">
                                                                    <span class="spinner-border spinner-border-sm"></span>
                                                                </span>
                                                            </button>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="col-12 py-5 text-center">
                                            <div class="py-4">
                                                <div
                                                    class="d-inline-flex align-items-center justify-content-center p-3 rounded-circle text-muted mb-2 shadow-xs">
                                                    <em
                                                        class="icon ni ni-users fs-36px text-primary opacity-50"></em>
                                                </div>
                                                <h6 class="mt-2 text-dark fw-bold">Tidak Ada Pengguna Ditemukan</h6>
                                                <p class="text-muted fs-13px mb-3">
                                                    @if (!empty($textSearch) || !empty($filter_name) || !empty($filter_role) || !empty($filter_2fa))
                                                        Tidak ada data pengguna yang sesuai dengan kriteria filter atau
                                                        pencarian Anda.
                                                    @else
                                                        Belum ada data pengguna yang terdaftar pada sistem.
                                                    @endif
                                                </p>
                                                @if (!empty($textSearch) || !empty($filter_name) || !empty($filter_role) || !empty($filter_2fa))
                                                    <button type="button" wire:click="resetFilters"
                                                        wire:loading.attr="disabled"
                                                        wire:target="resetFilters"
                                                        class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                                        <span wire:loading.remove wire:target="resetFilters">
                                                            <em class="icon ni ni-reload me-1"></em> Reset Filter &amp; Pencarian
                                                        </span>
                                                        <span wire:loading wire:target="resetFilters" style="display: none;">
                                                            <span class="spinner-border spinner-border-sm me-1"></span>Mereset...
                                                        </span>
                                                    </button>
                                                @else
                                                    <button type="button" wire:click.prevent="openUserModal()"
                                                        wire:loading.attr="disabled"
                                                        wire:target="openUserModal"
                                                        class="btn btn-sm btn-primary rounded-pill px-3">
                                                        <span wire:loading.remove wire:target="openUserModal">
                                                            <em class="icon ni ni-plus-circle me-1"></em> Tambah Pengguna Baru
                                                        </span>
                                                        <span wire:loading wire:target="openUserModal" style="display: none;">
                                                            <span class="spinner-border spinner-border-sm me-1"></span>Membuka...
                                                        </span>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        @else
                            <!-- User List Table -->
                            <div class="p-0 card-inner table-responsive nk-tb-scrollable table-min-height-card"
                                wire:loading.class="table-loading-state"
                                wire:target="gotoPage, previousPage, nextPage, perPage, order, sortByRole, toggleRoleOrder, textSearch, columnSearch, toggleSwitchTrash, setViewMode">
                                <table class="table table-hover align-middle mb-0" style="min-width: 780px;">
                                    <thead class="user-table-head">
                                        <tr>
                                            <th width="40" class="text-center">
                                                <input type="checkbox" class="form-check-input" id="uid-all"
                                                    wire:model.live='selectAll'
                                                    data-bs-toggle="tooltip"
                                                    data-bs-title="Centang semua pengguna di halaman ini untuk aksi massal">
                                            </th>
                                            <th width="50" class="text-center">#</th>
                                            <th>
                                                <span class="d-inline-flex align-items-center gap-1">
                                                    <em class="icon ni ni-user-list text-primary"></em>
                                                    <span>Informasi Pengguna</span>
                                                    <x-custom.tooltip-hint text="Nama lengkap, username (@), alamat email, dan nomor telepon/WhatsApp milik pengguna." />
                                                </span>
                                            </th>
                                            <th width="190" wire:click="toggleRoleOrder" style="cursor: pointer; user-select: none;"
                                                data-bs-toggle="tooltip"
                                                data-bs-title="Klik judul kolom ini untuk mengurutkan pengguna berdasarkan tingkat jabatan (Tertinggi ↔ Terendah)">
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    <em class="icon ni ni-shield-check text-indigo"></em>
                                                    <span>Role &amp; Otoritas</span>
                                                    <x-custom.tooltip-hint text="Jabatan dalam sistem (RBAC) yang menentukan menu dan fitur apa saja yang diizinkan untuk diakses." />
                                                    @if ($sortByRole === 'desc')
                                                        <em class="icon ni ni-arrow-down fs-12px text-primary"></em>
                                                    @elseif ($sortByRole === 'asc')
                                                        <em class="icon ni ni-arrow-up fs-12px text-primary"></em>
                                                    @endif
                                                </div>
                                            </th>
                                            <th width="160">
                                                <span class="d-inline-flex align-items-center gap-1">
                                                    <em class="icon ni ni-clock text-info"></em>
                                                    <span>Aktivitas Terakhir</span>
                                                    <x-custom.tooltip-hint text="Kapan terakhir kali pengguna ini tercatat membuka atau menggunakan aplikasi." />
                                                </span>
                                            </th>
                                            <th width="140" class="text-center">
                                                <span class="d-inline-flex align-items-center gap-1">
                                                    <em class="icon ni ni-lock-alt text-success"></em>
                                                    <span>Keamanan 2FA</span>
                                                    <x-custom.tooltip-hint text="Verifikasi 2 Langkah: pengaman ekstra menggunakan kode angka OTP dari ponsel saat login." />
                                                </span>
                                            </th>
                                            <th width="130" class="text-center">
                                                <span class="d-inline-flex align-items-center gap-1">
                                                    <em class="icon ni ni-activity-round text-warning"></em>
                                                    <span>Status Sesi</span>
                                                    <x-custom.tooltip-hint text="Menunjukkan apakah pengguna sedang aktif membuka aplikasi saat ini (Online) atau tidak (Offline)." />
                                                </span>
                                            </th>
                                            <th width="120" class="text-end pe-4">
                                                <em class="icon ni ni-spark text-danger me-1"></em>Aksi
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php
                                            $avatarGradients = [
                                                'background: linear-gradient(135deg, #6366f1, #4f46e5);',
                                                'background: linear-gradient(135deg, #0ea5e9, #2563eb);',
                                                'background: linear-gradient(135deg, #10b981, #0d9488);',
                                                'background: linear-gradient(135deg, #f59e0b, #ea580c);',
                                                'background: linear-gradient(135deg, #ec4899, #e11d48);',
                                                'background: linear-gradient(135deg, #8b5cf6, #7c3aed);',
                                            ];
                                        @endphp

                                        @forelse ($data as $i)
                                            @php
                                                $isMe = $i->id === auth()->id();
                                                $isSelected = $selectAllMatching || in_array((string) $i->id, array_map('strval', $selected));
                                                $isOnline = Cache::has('user-is-online-' . $i->id);
                                                $userGrad = $avatarGradients[abs(crc32((string) $i->id)) % count($avatarGradients)];
                                                $roleMeta = $i->role_meta;
                                            @endphp
                                            <tr class="user-row-item {{ $isSelected ? 'is-selected' : '' }} {{ $isMe ? 'bg-light-dim' : '' }}"
                                                wire:key="user-row-{{ $i->id }}">

                                                <!-- Checkbox -->
                                                <td class="text-center">
                                                    @if (!$isMe)
                                                        <input type="checkbox" class="form-check-input"
                                                            id="uid{{ $i->id }}" wire:model.live="selected"
                                                            value="{{ $i->id }}">
                                                    @else
                                                        <span class="badge bg-light text-muted"
                                                            title="Akun Anda Sendiri">-</span>
                                                    @endif
                                                </td>

                                                <!-- Iteration Number -->
                                                <td class="text-center text-muted fs-12px">
                                                    {{ ($data->currentPage() - 1) * $data->perPage() + $loop->iteration }}
                                                </td>

                                                <!-- User Avatar & Identity -->
                                                <td>
                                                    <div class="d-flex align-items-center gap-3">
                                                        <div class="user-avatar-wrap">
                                                            @if ($i->profile_photo_path)
                                                                <img class="user-avatar-modern"
                                                                    src="{{ $i->profile_photo_url }}"
                                                                    alt="{{ $i->name }}" loading="lazy">
                                                            @else
                                                                <div class="user-avatar-modern"
                                                                    style="{{ $userGrad }}">
                                                                    {{ strtoupper(substr($i->name ?: $i->username, 0, 2)) }}
                                                                </div>
                                                            @endif
                                                            <span
                                                                class="status-dot-pulse {{ $isOnline ? 'online' : 'offline' }}"
                                                                title="{{ $isOnline ? 'Pengguna sedang online saat ini' : 'Offline' }}"></span>
                                                        </div>

                                                        <div>
                                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                                <a href="{{ route('admin.users.show', encrypt($i->id)) }}"
                                                                    class="fw-bold text-dark fs-14px text-decoration-none hover-primary">
                                                                    {{ $i->name }}
                                                                </a>
                                                                @if ($isMe)
                                                                    <span
                                                                        class="badge rounded-pill px-2 py-0 fs-10px fw-bold"
                                                                        style="background: linear-gradient(135deg, #6366f1, #4f46e5); color: #fff;">
                                                                        Anda
                                                                    </span>
                                                                @endif
                                                                @if ((int) ($i->status_account ?? 1) === 0)
                                                                    <x-custom.badge.live-status status="rose" :pulse="false" size="xs" label="Ditangguhkan" />
                                                                @endif
                                                            </div>

                                                            <div
                                                                class="d-flex align-items-center gap-2 text-soft fs-12px mt-1 flex-wrap">
                                                                <span class="user-username-tag"
                                                                    title="Username: {{ $i->username }}">
                                                                    <span
                                                                        class="at-symbol">&#64;</span><span>{{ $i->username }}</span>
                                                                </span>
                                                                <span class="text-muted"><em
                                                                        class="icon ni ni-mail text-info me-1"></em>{{ $i->email }}</span>
                                                                @if (!empty($i->phone))
                                                                    <span class="text-muted">•</span>
                                                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $i->phone) }}"
                                                                        target="_blank"
                                                                        class="text-success text-decoration-none"
                                                                        title="Hubungi via WhatsApp">
                                                                        <em
                                                                            class="icon ni ni-whatsapp me-1"></em>{{ $i->phone }}
                                                                    </a>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>

                                                <!-- Role & Authority (Vibrant Gradient Badge) -->
                                                <td>
                                                    <span
                                                        class="badge rounded-pill px-3 py-1 fs-11px fw-bold d-inline-flex align-items-center gap-1"
                                                        style="{{ $roleMeta['gradient'] ?? 'background: #64748b; color: #fff;' }}">
                                                        <em class="icon ni {{ $roleMeta['icon'] ?? 'ni-user' }}"></em>
                                                        <span>{{ $roleMeta['label'] ?? ($i->role_name ?: 'USER') }}</span>
                                                    </span>
                                                </td>

                                                <!-- Last Seen / Active Time -->
                                                <td>
                                                    @if ($i->last_seen)
                                                        <span class="fs-12px text-dark fw-semibold d-block">
                                                            <em
                                                                class="icon ni ni-clock text-primary me-1"></em>{{ Carbon\Carbon::parse($i->last_seen)->diffForHumans() }}
                                                        </span>
                                                        <span
                                                            class="fs-11px text-muted">{{ Carbon\Carbon::parse($i->last_seen)->format('d M Y, H:i') }}</span>
                                                    @else
                                                        <span class="text-muted fs-12px fst-italic">- Belum pernah
                                                            -</span>
                                                    @endif
                                                </td>

                                                <!-- 2FA Status -->
                                                <td class="text-center">
                                                    @if ($i->two_factor_secret != null)
                                                        <span class="badge rounded-pill px-2 py-1 fs-11px fw-bold"
                                                            style="background: rgba(16, 185, 129, 0.12); color: #059669; border: 1px solid rgba(16, 185, 129, 0.25);"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-title="Akun dilindungi kode OTP 2 langkah saat masuk">
                                                            <em class="icon ni ni-shield-check me-1"></em>Terproteksi
                                                        </span>
                                                    @else
                                                        <span class="badge rounded-pill px-2 py-1 fs-11px fw-semibold"
                                                            style="background: rgba(244, 63, 94, 0.08); color: #e11d48; border: 1px solid rgba(244, 63, 94, 0.2);"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-title="Pengaman 2 langkah belum diaktifkan oleh pengguna ini">
                                                            <em class="icon ni ni-shield-off me-1"></em>Nonaktif
                                                        </span>
                                                    @endif
                                                </td>

                                                <!-- Session Status (Online/Offline) -->
                                                <td class="text-center">
                                                    @if ($isOnline)
                                                        <span class="status-session-badge is-online"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-title="Pengguna sedang aktif menggunakan aplikasi saat ini">
                                                            <span class="status-session-dot"></span>
                                                            <span>Online</span>
                                                        </span>
                                                    @else
                                                        <span class="status-session-badge is-offline"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-title="Pengguna sedang tidak aktif di aplikasi">
                                                            <span class="status-session-dot"></span>
                                                            <span>Offline</span>
                                                        </span>
                                                    @endif
                                                </td>

                                                <!-- Actions -->
                                                <td class="text-end pe-4">
                                                    <div class="d-inline-flex align-items-center justify-content-end gap-1 flex-nowrap">
                                                        <!-- Detail Page Button -->
                                                        <a href="{{ route('admin.users.show', encrypt($i->id)) }}"
                                                            class="btn btn-xs btn-icon rounded-circle user-action-btn action-btn-view"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-title="Buka halaman detail profil, hak akses, dan riwayat login">
                                                            <em class="icon ni ni-eye"></em>
                                                        </a>

                                                        @if (!$isMe)
                                                            <!-- Quick Edit Modal -->
                                                            <button type="button"
                                                                wire:click.prevent="openUserModal('{{ encrypt($i->id) }}')"
                                                                wire:loading.attr="disabled"
                                                                wire:target="openUserModal('{{ encrypt($i->id) }}')"
                                                                class="btn btn-xs btn-icon rounded-circle user-action-btn action-btn-edit"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Ubah data profil dan informasi pengguna">
                                                                <span wire:loading.remove wire:target="openUserModal('{{ encrypt($i->id) }}')"><em class="icon ni ni-edit"></em></span>
                                                                <span wire:loading wire:target="openUserModal('{{ encrypt($i->id) }}')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                            </button>

                                                            <!-- More Actions Dropdown -->
                                                            <div class="dropdown d-inline-block">
                                                                <button type="button"
                                                                    class="btn btn-xs btn-icon rounded-circle user-action-btn action-btn-more"
                                                                    data-bs-toggle="dropdown"
                                                                    data-tooltip="Menu tindakan lanjutan (Ubah Role, Reset Sandi, Reset 2FA, atau Hapus Akun)"
                                                                    data-bs-placement="top"
                                                                    aria-expanded="false"
                                                                    aria-label="Menu Opsi">
                                                                    <em class="icon ni ni-more-v"></em>
                                                                </button>
                                                                <div class="dropdown-menu dropdown-menu-end shadow-sm"
                                                                    style="border-radius: 12px;">
                                                                    <ul class="link-list-opt no-bdr">
                                                                        @if ($withTrash)
                                                                            <li>
                                                                                <a href="#"
                                                                                    wire:click.prevent="openModalAsk('Pulihkan Akun', '{{ encrypt($i->id) }}')"
                                                                                    class="text-success fw-medium">
                                                                                    <em class="icon ni ni-undo text-success me-2"></em><span>Pulihkan Akun</span>
                                                                                </a>
                                                                            </li>
                                                                            <li class="divider"></li>
                                                                            <li>
                                                                                <a href="#"
                                                                                    wire:click.prevent="openModalAsk('Hapus Permanen', '{{ encrypt($i->id) }}')"
                                                                                    class="text-danger">
                                                                                    <em class="icon ni ni-trash text-danger me-2"></em><span>Hapus Permanen</span>
                                                                                </a>
                                                                            </li>
                                                                        @else
                                                                            @if (auth()->user()?->hasRole('SUPER-ADMIN'))
                                                                                <li>
                                                                                    <a href="#"
                                                                                        wire:click.prevent="openChangeRoleModal('{{ encrypt($i->id) }}')"
                                                                                        class="text-primary fw-medium">
                                                                                        <em
                                                                                            class="icon ni ni-shield-check text-primary me-2"></em><span>Berikan / Ubah Role</span>
                                                                                    </a>
                                                                                </li>
                                                                                <li class="divider"></li>
                                                                            @endif
                                                                            <li>
                                                                                <a href="#"
                                                                                    wire:click.prevent="openModalAsk('Reset Password', '{{ encrypt($i->id) }}')">
                                                                                    <em
                                                                                        class="icon ni ni-shield-star text-warning me-2"></em><span>Reset
                                                                                        Password</span>
                                                                                </a>
                                                                            </li>
                                                                            <li>
                                                                                <a href="#"
                                                                                    wire:click.prevent="openModalAsk('Reset 2FA', '{{ encrypt($i->id) }}')">
                                                                                    <em
                                                                                        class="icon ni ni-shield-off text-info me-2"></em><span>Reset
                                                                                        2FA</span>
                                                                                </a>
                                                                            </li>
                                                                            @php
                                                                                $isUserActive = (int) ($i->status_account ?? 1) === 1;
                                                                            @endphp
                                                                            <li>
                                                                                <a href="#"
                                                                                    wire:click.prevent="openModalAsk('{{ $isUserActive ? 'Tangguhkan Akun' : 'Aktifkan Akun' }}', '{{ encrypt($i->id) }}')"
                                                                                    class="{{ $isUserActive ? 'text-warning' : 'text-success' }}">
                                                                                    <em class="icon ni {{ $isUserActive ? 'ni-na text-warning' : 'ni-check-circle text-success' }} me-2"></em><span>{{ $isUserActive ? 'Tangguhkan Akun' : 'Aktifkan Akun' }}</span>
                                                                                </a>
                                                                            </li>
                                                                            <li class="divider"></li>
                                                                            <li>
                                                                                <a href="#"
                                                                                    wire:click.prevent="openModalAsk('Remove Account', '{{ encrypt($i->id) }}')"
                                                                                    class="text-danger">
                                                                                    <em
                                                                                        class="icon ni ni-trash text-danger me-2"></em><span>Hapus
                                                                                        Pengguna</span>
                                                                                </a>
                                                                            </li>
                                                                        @endif
                                                                    </ul>
                                                                </div>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <x-custom.table.empty-state
                                                colspan="8"
                                                icon="ni-users"
                                                title="Tidak Ada Pengguna Ditemukan"
                                                :description="(!empty($textSearch) || !empty($filter_name) || !empty($filter_role) || !empty($filter_2fa)) ? 'Tidak ada data pengguna yang sesuai dengan kriteria filter atau pencarian Anda.' : 'Belum ada data pengguna yang terdaftar pada sistem.'">
                                                @if (!empty($textSearch) || !empty($filter_name) || !empty($filter_role) || !empty($filter_2fa))
                                                    <button type="button" wire:click="resetFilters"
                                                        wire:loading.attr="disabled"
                                                        wire:target="resetFilters"
                                                        class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                                        <span wire:loading.remove wire:target="resetFilters">
                                                            <em class="icon ni ni-reload me-1"></em> Reset Filter &amp; Pencarian
                                                        </span>
                                                        <span wire:loading wire:target="resetFilters" style="display: none;">
                                                            <span class="spinner-border spinner-border-sm me-1"></span>Mereset...
                                                        </span>
                                                    </button>
                                                @else
                                                    <button type="button"
                                                        wire:click.prevent="openUserModal()"
                                                        wire:loading.attr="disabled"
                                                        wire:target="openUserModal"
                                                        class="btn btn-sm btn-primary rounded-pill px-3">
                                                        <span wire:loading.remove wire:target="openUserModal">
                                                            <em class="icon ni ni-plus-circle me-1"></em> Tambah Pengguna Baru
                                                        </span>
                                                        <span wire:loading wire:target="openUserModal" style="display: none;">
                                                            <span class="spinner-border spinner-border-sm me-1"></span>Membuka...
                                                        </span>
                                                    </button>
                                                @endif
                                            </x-custom.table.empty-state>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        <!-- Canonical Custom Table Pagination -->
                        <x-custom.table.pagination :paginator="$data" />

                    </div><!-- .card-inner-group -->
                </div><!-- .card-bordered -->
            </div><!-- .card -->
        </div><!-- .nk-block -->
        @endif
    </div>

    @if ($showUserModal)
        <livewire:modals.user-form-modal :ids="$editingUserId" wire:key="form-user-{{ $editingUserId ?? 'new' }}" />
    @endif

    {{-- MODAL UBAH / BERIKAN ROLE (KHUSUS SUPER-ADMIN) --}}
    @if ($showChangeRoleModal && auth()->user()?->hasRole('SUPER-ADMIN'))
        <div class="modal fade show d-block" id="modalChangeRole" tabindex="-1"
            style="background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); z-index: 1060;"
            aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content shadow-lg border-0" style="border-radius: 16px; overflow: hidden;">
                    <div class="modal-header border-bottom bg-light px-4 py-3">
                        <div class="d-flex align-items-center gap-2">
                            <div class="user-avatar bg-primary-dim text-primary rounded-circle" style="width: 38px; height: 38px;">
                                <em class="icon ni ni-shield-check fs-18px"></em>
                            </div>
                            <div>
                                <h5 class="modal-title fs-16px fw-bold text-dark mb-0">Ubah / Berikan Role Pengguna</h5>
                                <span class="fs-12px text-muted">Pengaturan wewenang & hak akses oleh SUPER-ADMIN</span>
                            </div>
                        </div>
                        <button type="button" class="btn-close" wire:click="closeChangeRoleModal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        @if ($targetUserId)
                            <!-- Ringkasan Info Pengguna -->
                            <div class="card bg-lighter border-0 mb-3" style="border-radius: 12px;">
                                <div class="card-inner p-3 d-flex align-items-center gap-3">
                                    <div class="user-avatar bg-primary text-white rounded-circle shadow-xs" style="width: 44px; height: 44px; font-weight: 700;">
                                        {{ strtoupper(substr($targetUserName ?: $targetUserUsername, 0, 2)) }}
                                    </div>
                                    <div class="overflow-hidden">
                                        <h6 class="mb-0 text-truncate fw-bold fs-14px">{{ $targetUserName }}</h6>
                                        <div class="fs-12px text-muted"><span>@</span>{{ $targetUserUsername }}</div>
                                        <div class="mt-1 d-flex align-items-center gap-2">
                                            <span class="fs-11px text-muted">Role Saat Ini:</span>
                                            <span class="badge bg-secondary rounded-pill px-2 py-0.5 fs-11px">{{ $targetUserCurrentRole }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Form Pemilihan Role Baru -->
                            <div class="form-group mb-2">
                                <label class="form-label fw-bold text-dark fs-13px d-inline-flex align-items-center gap-1" for="selectNewRole">
                                    <span>Pilih Role Baru <span class="text-danger">*</span></span>
                                    <x-custom.tooltip-hint text="Pilih jabatan baru. Hak akses menu dan fitur akun pengguna ini akan otomatis menyesuaikan jabatan yang dipilih." />
                                </label>
                                @php
                                    $userRoleChangeOptions = collect($this->allRoleOptions)->map(fn ($rLabel, $rKey) => [
                                        'value' => (string) $rKey,
                                        'label' => (string) $rLabel,
                                    ])->values()->all();
                                @endphp
                                <x-custom.forms.select2
                                    model="selectedNewRole"
                                    label="Pilih Role Baru"
                                    placeholder="Pilih Role Baru..."
                                    :required="true"
                                    :allow-clear="false"
                                    :is-live="true"
                                    :data="$userRoleChangeOptions" />
                                <span class="form-text text-muted fs-11px mt-1 d-block">
                                    <em class="icon ni ni-info me-1"></em>Sistem akan menyinkronkan (sync) role pengguna secara eksklusif ke role yang dipilih.
                                </span>
                                @error('selectedNewRole')
                                    <span class="text-danger fs-12px d-block mt-1">{{ $message }}</span>
                                @enderror
                            </div>

                            @if ((strtoupper((string) $selectedNewRole) === 'SUPER-ADMIN' || strtoupper((string) $targetUserCurrentRole) === 'SUPER-ADMIN') && ! app(\App\Platform\Iam\SudoModeService::class)->isActive())
                                <div class="alert alert-warning mt-3 mb-0">
                                    <div class="fw-bold fs-12px mb-1 d-flex align-items-center gap-1">
                                        <em class="icon ni ni-shield-alert"></em>
                                        <span>Konfirmasi Kata Sandi (Sudo Mode)</span>
                                        <x-custom.tooltip-hint text="Pengaman khusus: demi keamanan tertinggi, Anda perlu mengetikkan ulang kata sandi akun Anda sendiri sebelum mengubah jabatan Super Admin." />
                                    </div>
                                    <p class="fs-11px mb-2">Perubahan peran terkait SUPER-ADMIN memerlukan verifikasi kata sandi aktif Anda.</p>
                                    <input type="password" wire:model="sudoPassword" class="form-control form-control-sm" placeholder="Masukkan kata sandi Anda..." autocomplete="current-password">
                                    @error('sudoPassword')
                                        <span class="text-danger fs-12px d-block mt-1">{{ $message }}</span>
                                    @enderror
                                </div>
                            @endif
                        @endif
                    </div>
                    <div class="modal-footer bg-light px-4 py-3 border-top d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-light text-dark fs-13px" wire:click="closeChangeRoleModal">
                            Batal
                        </button>
                        <button type="button" class="btn btn-primary fs-13px px-4" wire:click="saveChangeRole" wire:loading.attr="disabled" wire:target="saveChangeRole">
                            <span wire:loading.remove wire:target="saveChangeRole">
                                <em class="icon ni ni-check me-1"></em>Terapkan Role
                            </span>
                            <span wire:loading wire:target="saveChangeRole" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1" role="status"></span>Menyimpan...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
    <x-custom.job-progress-overlay />
</div>
