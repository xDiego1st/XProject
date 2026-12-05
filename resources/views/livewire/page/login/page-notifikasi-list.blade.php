<div class="container-fluid" wire:init="loadDataInit">
    <div class="nk-content-inner">
        <div class="nk-content-body">

            <!-- ═══════════════════════════════════════════════════════════════ -->
            <!-- 1. PAGE HEADER                                                  -->
            <!-- ═══════════════════════════════════════════════════════════════ -->
            <x-custom.table.executive-header
                theme="amber"
                title="Daftar Notifikasi Sistem"
                statusLabel="Pusat Pemberitahuan"
                :badge="$unreadCount > 0 ? $unreadCount . ' Belum Dibaca' : 'Semua Terbaca'"
                icon="ni-bell"
                tooltip="Halaman ini menampilkan seluruh pemberitahuan penting, pembaruan tahapan permohonan layanan, dan pengumuman sistem untuk Anda."
                description="Pantau pesan masuk terbaru, tindak lanjuti pembaruan tiket alur kerja layanan, serta kelola arsip pemberitahuan secara terpusat.">
                <x-slot:actions>
                    <x-custom.table.header-action-button
                        icon="ni-check-circle-cut"
                        label="Tandai Semua Dibaca"
                        tooltip="Ubah status seluruh notifikasi yang belum dibaca menjadi sudah dibaca sekaligus"
                        variant="ghost"
                        wireClick="markAllAsRead"
                        wireTarget="markAllAsRead"
                        loadingLabel="Memproses..." />

                    @if ($canManage)
                        <x-custom.table.header-action-button
                            icon="ni-plus-circle"
                            label="Tambah Notifikasi"
                            tooltip="Buat dan kirimkan pemberitahuan baru kepada pengguna tertentu, peran, atau seluruh sistem"
                            variant="primary"
                            wireClick="showCreateModal"
                            wireTarget="showCreateModal"
                            loadingLabel="Membuka..." />
                    @endif
                </x-slot:actions>

                <x-slot:moreActions>
                    <x-custom.table.header-more-item
                        icon="ni-reload"
                        iconClass="text-info"
                        label="Segarkan"
                        wireClick="$refresh"
                        wireTarget="$refresh"
                        loadingLabel="Menyegarkan..."
                        data-bs-toggle="tooltip"
                        data-bs-placement="left"
                        data-bs-title="Muat ulang daftar notifikasi terbaru dari server" />

                    @if ($canManage)
                        <li><hr class="dropdown-divider my-1"></li>
                        <x-custom.table.header-more-item
                            icon="ni-trash"
                            label="Bersihkan Semua"
                            danger
                            wire:confirm="Yakin ingin menghapus semua data notifikasi secara permanen?"
                            wireClick="clearAll"
                            wireTarget="clearAll"
                            loadingLabel="Menghapus..."
                            data-bs-toggle="tooltip"
                            data-bs-placement="left"
                            data-bs-title="Hapus permanen seluruh riwayat notifikasi sesuai cakupan aktif" />
                    @endif
                </x-slot:moreActions>
            </x-custom.table.executive-header>

            <!-- ═══════════════════════════════════════════════════════════════ -->
            <!-- 2. METRIC STAT CARDS DECK                                       -->
            <!-- ═══════════════════════════════════════════════════════════════ -->
            @if (! $readyToLoad)
                <x-custom.shimmer.metric-cards :count="4" class="mb-3" />
                <x-custom.shimmer.table :rows="6" :cols="6" />
            @else
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="user-stat-card stat-primary cursor-pointer transition-all {{ $quickFilter === 'all' ? 'is-active' : '' }}"
                        wire:click="setQuickFilter('all')"
                        data-bs-toggle="tooltip"
                        data-bs-title="Klik untuk menampilkan gabungan seluruh notifikasi baru maupun lama">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="d-inline-flex align-items-center gap-1 text-muted text-uppercase fs-11px fw-bold tracking-wider">
                                    <span>Total Notifikasi</span>
                                    <x-custom.tooltip-hint text="Jumlah seluruh pesan pemberitahuan yang tercatat sesuai mode cakupan saat ini." />
                                </span>
                                <h4 class="mb-0 text-dark fw-bold fs-24px mt-1">{{ number_format($totalCount) }}</h4>
                                <span class="text-primary fs-11px fw-semibold mt-1 d-inline-block">
                                    <em class="icon ni ni-arrow-right me-0.5"></em> Semua catatan sistem
                                </span>
                            </div>
                            <div class="stat-icon-wrap bg-grad-primary">
                                <em class="icon ni ni-bell-fill"></em>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="user-stat-card stat-danger cursor-pointer transition-all {{ $quickFilter === 'unread' ? 'is-active' : '' }}"
                        wire:click="setQuickFilter('unread')"
                        data-bs-toggle="tooltip"
                        data-bs-title="Klik untuk menyaring hanya pesan baru yang belum pernah Anda buka">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="d-inline-flex align-items-center gap-1 text-muted text-uppercase fs-11px fw-bold tracking-wider">
                                    <span>Belum Dibaca</span>
                                    <x-custom.tooltip-hint text="Pemberitahuan baru yang memerlukan perhatian atau tindak lanjut Anda." />
                                </span>
                                <h4 class="mb-0 text-danger fw-bold fs-24px mt-1">{{ number_format($unreadCount) }}</h4>
                                <span class="text-danger fs-11px fw-semibold mt-1 d-inline-block">
                                    <em class="icon ni ni-alert-circle me-0.5"></em> Perlu ditindaklanjuti
                                </span>
                            </div>
                            <div class="stat-icon-wrap bg-grad-danger">
                                <em class="icon ni ni-bell fs-20px"></em>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="user-stat-card stat-info cursor-pointer transition-all {{ $quickFilter === 'pengajuan' ? 'is-active' : '' }}"
                        wire:click="setQuickFilter('pengajuan')"
                        data-bs-toggle="tooltip"
                        data-bs-title="Klik untuk melihat khusus pemberitahuan terkait proses permohonan dan persetujuan layanan">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="d-inline-flex align-items-center gap-1 text-muted text-uppercase fs-11px fw-bold tracking-wider">
                                    <span>Alur Kerja & Layanan</span>
                                    <x-custom.tooltip-hint text="Pemberitahuan otomatis saat ada pengajuan baru, perubahan status verifikasi, atau penyelesaian tiket layanan." />
                                </span>
                                <h4 class="mb-0 text-info fw-bold fs-24px mt-1">{{ number_format($pengajuanCount) }}</h4>
                                <span class="text-info fs-11px fw-semibold mt-1 d-inline-block">
                                    <em class="icon ni ni-ticket me-0.5"></em> Tiket & Persetujuan
                                </span>
                            </div>
                            <div class="stat-icon-wrap bg-grad-info">
                                <em class="icon ni ni-tranx"></em>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="user-stat-card stat-success cursor-pointer transition-all {{ $quickFilter === 'read' ? 'is-active' : '' }}"
                        wire:click="setQuickFilter('read')"
                        data-bs-toggle="tooltip"
                        data-bs-title="Klik untuk melihat riwayat pemberitahuan yang sudah pernah dibaca">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="d-inline-flex align-items-center gap-1 text-muted text-uppercase fs-11px fw-bold tracking-wider">
                                    <span>Sudah Dibaca</span>
                                    <x-custom.tooltip-hint text="Arsip pemberitahuan yang sudah pernah dibuka atau ditandai selesai dibaca." />
                                </span>
                                <h4 class="mb-0 text-dark fw-bold fs-24px mt-1">{{ number_format($readCount) }}</h4>
                                <span class="text-success fs-11px fw-semibold mt-1 d-inline-block">
                                    <em class="icon ni ni-check-circle me-0.5"></em> Riwayat tersimpan
                                </span>
                            </div>
                            <div class="stat-icon-wrap bg-grad-success">
                                <em class="icon ni ni-check-circle-fill"></em>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Cakupan SUPER-ADMIN & Scrollable Quick Filter Tabs -->
            @if (! empty($isSuperAdmin))
                <div class="card card-bordered user-mgmt-card border-0 shadow-xs mb-3 notif-scope-bar">
                    <div class="card-inner py-2 px-3">
                        <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="small fw-bold text-muted text-uppercase tracking-wider me-1 d-inline-flex align-items-center gap-1">
                                    <em class="icon ni ni-shield-star text-primary"></em>
                                    <span>Cakupan SUPER-ADMIN:</span>
                                    <x-custom.tooltip-hint text="Sebagai Super Admin, Anda dapat memantau seluruh notifikasi lintas pengguna atau menyaring hanya notifikasi milik akun Anda sendiri." />
                                </span>
                                <button type="button"
                                    wire:click="setScopeMode('all')"
                                    wire:loading.attr="disabled"
                                    wire:target="setScopeMode('all')"
                                    data-bs-toggle="tooltip"
                                    data-bs-title="Tampilkan seluruh pemberitahuan yang dikirim ke semua akun pengguna di sistem"
                                    class="btn btn-xs rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center gap-1 {{ $scopeMode === 'all' ? 'btn-primary shadow-xs text-white' : 'btn-outline-light notif-filter-pill-btn text-muted' }}">
                                    <span wire:loading.remove wire:target="setScopeMode('all')"><em class="icon ni ni-globe"></em></span>
                                    <span wire:loading wire:target="setScopeMode('all')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                    <span>Semua Sistem</span>
                                </button>
                                <button type="button"
                                    wire:click="setScopeMode('personal')"
                                    wire:loading.attr="disabled"
                                    wire:target="setScopeMode('personal')"
                                    data-bs-toggle="tooltip"
                                    data-bs-title="Saring hanya pemberitahuan yang ditujukan untuk akun Anda pribadi"
                                    class="btn btn-xs rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center gap-1 {{ $scopeMode === 'personal' ? 'btn-primary shadow-xs text-white' : 'btn-outline-light notif-filter-pill-btn text-muted' }}">
                                    <span wire:loading.remove wire:target="setScopeMode('personal')"><em class="icon ni ni-user"></em></span>
                                    <span wire:loading wire:target="setScopeMode('personal')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                    <span>Khusus Saya</span>
                                    <span class="badge rounded-pill ms-1 {{ $scopeMode === 'personal' ? 'bg-white text-primary' : 'badge-soft-primary' }}">{{ number_format($personalCount ?? 0) }}</span>
                                </button>
                            </div>
                            <span class="fs-12px text-muted">
                                @if ($scopeMode === 'all')
                                    Menampilkan seluruh notifikasi sistem
                                @else
                                    Menampilkan notifikasi khusus untuk akun Anda
                                @endif
                            </span>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Scrollable Quick Filter Tabs -->
            <x-custom.tabs.scrollable-nav id="notifQuickFilterTabs" card-class="mb-3">
                <x-custom.tabs.tab-pill
                    :active="$quickFilter === 'all'"
                    icon="ni-bell"
                    title="Semua Notifikasi"
                    :count="$totalCount"
                    theme="amber"
                    wire:click="setQuickFilter('all')"
                    wireTarget="setQuickFilter('all')"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Tampilkan seluruh pesan notifikasi tanpa penyaringan status baca" />
                <x-custom.tabs.tab-pill
                    :active="$quickFilter === 'unread'"
                    icon="ni-alert-circle"
                    icon-color="text-danger"
                    title="Belum Dibaca"
                    :count="$unreadCount"
                    theme="rose"
                    wire:click="setQuickFilter('unread')"
                    wireTarget="setQuickFilter('unread')"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Tampilkan hanya notifikasi baru yang belum dibaca" />
                <x-custom.tabs.tab-pill
                    :active="$quickFilter === 'pengajuan'"
                    icon="ni-ticket"
                    icon-color="text-info"
                    title="Alur Kerja & Layanan"
                    :count="$pengajuanCount"
                    theme="cyan"
                    wire:click="setQuickFilter('pengajuan')"
                    wireTarget="setQuickFilter('pengajuan')"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Tampilkan pemberitahuan terkait proses tiket dan tahapan pengajuan layanan" />
                <x-custom.tabs.tab-pill
                    :active="$quickFilter === 'read'"
                    icon="ni-check-circle"
                    icon-color="text-success"
                    title="Sudah Dibaca"
                    :count="$readCount"
                    theme="emerald"
                    wire:click="setQuickFilter('read')"
                    wireTarget="setQuickFilter('read')"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Tampilkan riwayat notifikasi yang sudah pernah Anda baca" />
            </x-custom.tabs.scrollable-nav>

            <x-custom.table.filter-panel-styles />

            <!-- ═══════════════════════════════════════════════════════════════ -->
            <!-- 3. TABLE CARD                                                   -->
            <!-- ═══════════════════════════════════════════════════════════════ -->
            <div class="nk-block" x-data="{ showFilters: @entangle('showFilters'), showSearch: false }">
                <div class="card card-bordered user-mgmt-card shadow-sm border-0 position-relative">
                    <div wire:loading.delay.shortest wire:target="setScopeMode,setQuickFilter,textSearch,perPage,sortBy,filter_type,filter_date,bulkButton,markAllAsRead" style="display: none;" class="table-micro-progress"></div>
                    <div class="card-inner-group">

                        <!-- Toolbar -->
                        <div class="card-inner position-relative py-3 border-bottom">
                            <div class="card-title-group flex-wrap gap-3 align-items-center justify-content-between">
                                <div class="card-tools">
                                    <div class="d-flex align-items-center gap-3 flex-wrap">
                                        <div class="bulk-select-wrap" style="min-width: 220px;" wire:ignore>
                                            <select id="selectBulkAction_{{ $this->getId() }}"
                                                class="form-select js-select2" data-search="on"
                                                data-placeholder="Pilih Aksi Massal..." wire:model="bulkAction"
                                                data-csp-selectbox-id="selectBulkAction_{{ $this->getId() }}" data-csp-selectbox-model="bulkAction" data-csp-selectbox-defer="false">
                                                <option value="">Pilih Aksi Massal...</option>
                                                <option value="mark_read">✓ Tandai Sudah Dibaca</option>
                                                <option value="mark_unread">✗ Tandai Belum Dibaca</option>
                                                @if ($canManage)
                                                    <option value="delete">🗑️ Hapus Notifikasi Terpilih</option>
                                                @endif
                                            </select>
                                        </div>

                                        <button type="button"
                                            class="btn btn-sm btn-primary rounded-3 d-inline-flex align-items-center gap-1 {{ $this->hasBulkSelection($notifications->total()) && !empty($bulkAction) ? '' : 'disabled' }}"
                                            wire:click.prevent="bulkButton"
                                            wire:loading.attr="disabled"
                                            wire:target="bulkButton"
                                            {{ ! $this->hasBulkSelection($notifications->total()) ? 'disabled' : '' }}
                                            style="background: linear-gradient(135deg, #4f46e5, #4338ca); border-color: #4338ca;">
                                            <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
                                            <span wire:loading wire:target="bulkButton" style="display: none;">
                                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                            </span>
                                        </button>
                                    </div>
                                </div>

                                <div class="card-tools">
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button"
                                            class="btn btn-icon btn-trigger {{ !empty($textSearch) ? 'text-primary bg-primary-dim' : 'text-secondary' }}"
                                            @click.prevent="toggleSearchAndFocus($data, $refs.notifSearchInput)"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="Cari notifikasi berdasarkan judul pesan, isi keterangan, atau kode referensi">
                                            <em class="icon ni ni-search fs-16px"></em>
                                        </button>

                                        <button type="button"
                                            @click.prevent="showFilters = !showFilters"
                                            class="btn btn-icon btn-trigger {{ $showFilters ? 'text-primary bg-primary-dim' : 'text-secondary' }}"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="Saring daftar notifikasi berdasarkan jenis pengiriman atau rentang tanggal">
                                            <em class="icon ni ni-filter fs-16px"></em>
                                        </button>

                                        <div class="dropdown">
                                            <a href="#"
                                                class="btn btn-icon btn-trigger text-secondary"
                                                data-bs-toggle="dropdown"
                                                data-tooltip="Atur jumlah baris per halaman dan urutan waktu terbaru atau terlama"
                                                data-bs-placement="top"
                                                aria-label="Pengaturan Tampilan">
                                                <em class="icon ni ni-setting fs-16px"></em>
                                            </a>
                                            <div class="dropdown-menu dropdown-menu-xs dropdown-menu-end shadow-sm" style="border-radius: 12px;">
                                                <ul class="link-check border-bottom pb-1 mb-1">
                                                    <li><span class="text-muted fs-11px fw-bold text-uppercase px-3">Tampilkan Baris</span></li>
                                                    @foreach ($show as $s)
                                                        <li class="{{ $perPage == $s ? 'active' : '' }}">
                                                            <a href="#" wire:click.prevent="$set('perPage', {{ $s }})">{{ $s }} Baris</a>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                                <ul class="link-check">
                                                    <li><span class="text-muted fs-11px fw-bold text-uppercase px-3">Urutan Waktu</span></li>
                                                    <li class="{{ $sortDirection == 'desc' ? 'active' : '' }}">
                                                        <a href="#" wire:click.prevent="sortBy('created_at')">Terbaru (DESC)</a>
                                                    </li>
                                                    <li class="{{ $sortDirection == 'asc' ? 'active' : '' }}">
                                                        <a href="#" wire:click.prevent="sortBy('created_at')">Terlama (ASC)</a>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Expandable Full-Width Search Input -->
                            <div class="w-100 mt-2 pt-2 border-top" x-show="showSearch" x-transition x-cloak>
                                <div class="form-control-wrap position-relative w-100">
                                    <div class="form-icon form-icon-left text-primary ps-2">
                                        <em class="icon ni ni-search fs-18px"></em>
                                    </div>
                                    <input type="text"
                                        x-ref="notifSearchInput"
                                        wire:model.live.debounce.350ms="textSearch"
                                        class="form-control form-control-md rounded-pill ps-5 pe-5 border-primary shadow-sm notif-search-input w-100"
                                        placeholder="Ketik judul notifikasi, isi pesan, atau kode referensi untuk mencari..."
                                        @keydown.escape="clearSearchAndClose($data, $wire, 'textSearch')">
                                    <button type="button"
                                        @click.prevent="clearSearchAndClose($data, $wire, 'textSearch')"
                                        class="btn btn-icon btn-sm text-muted position-absolute end-0 top-50 translate-middle-y me-2 rounded-circle hover-text-danger"
                                        style="width: 28px; height: 28px; z-index: 5;"
                                        title="Tutup Pencarian">
                                        <em class="icon ni ni-cross fs-16px"></em>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Filter Panel -->
                        <div x-show="showFilters" style="display: none;" x-transition>
                            <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Data Notifikasi" icon="ni-filter" />
                        </div>

                        <!-- Gmail Cross-Page Selection Alert Banner -->
                        <x-custom.table.selection-banner
                            :selected="$selected"
                            :select-all-matching="$selectAllMatching"
                            :excluded-ids="$excludedIds"
                            :total="$notifications->total()"
                            label="notifikasi" />

                        <!-- Table List (Compact & Icon-Only Actions) -->
                        <div class="p-0 card-inner table-responsive nk-tb-scrollable">
                            <table class="table table-sm table-hover align-middle mb-0 nk-tb-list nk-tb-ulist" style="min-width: 680px;"
                                x-data="tableSelectionComponent()">
                                <thead class="user-table-head notif-table-head table-light text-muted fs-11px text-uppercase" style="letter-spacing: 0.4px;">
                                    <tr>
                                        <th width="36" class="text-center ps-3 py-2">
                                            <input type="checkbox" class="form-check-input" id="uid-all"
                                                wire:model.live="selectAll"
                                                @change="checkAll($event)"
                                                {{ $selectAll || $selectAllMatching ? 'checked' : '' }}>
                                        </th>
                                        <th width="42" class="text-center py-2">#</th>
                                        <th class="py-2">
                                            <a href="#" wire:click.prevent="sortBy('title')" class="text-muted d-inline-flex align-items-center gap-1 text-decoration-none">
                                                <em class="icon ni ni-bell text-primary"></em>
                                                <span>Notifikasi</span>
                                                @if ($sortColumn === 'title')
                                                    <em class="icon ni ni-sort-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-primary"></em>
                                                @endif
                                            </a>
                                        </th>
                                        <th width="150" class="text-center py-2">
                                            <span class="d-inline-flex align-items-center justify-content-center gap-1">
                                                <span>Kategori</span>
                                                <x-custom.tooltip-hint text="Jenis pengelompokan pesan beserta jangkauan penerimanya (pengumuman umum, sistem, peran, atau pribadi)." />
                                            </span>
                                        </th>
                                        <th width="110" class="text-center py-2">
                                            <span class="d-inline-flex align-items-center justify-content-center gap-1">
                                                <span>Status</span>
                                                <x-custom.tooltip-hint text="Menandakan apakah pemberitahuan ini sudah dibuka (Dibaca) atau masih baru (Belum)." />
                                            </span>
                                        </th>
                                        <th width="128" class="py-2">
                                            <a href="#" wire:click.prevent="sortBy('created_at')" class="text-muted d-inline-flex align-items-center gap-1 text-decoration-none">
                                                <em class="icon ni ni-clock text-info"></em>
                                                <span>Waktu</span>
                                                @if ($sortColumn === 'created_at')
                                                    <em class="icon ni ni-sort-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-primary"></em>
                                                @endif
                                            </a>
                                        </th>
                                        <th width="116" class="text-end pe-3 py-2">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($notifications as $notif)
                                        @php
                                            $meta = $this->getNotificationMeta($notif);
                                            $isUnread = !$notif->is_read;
                                            $isSelected = ($selectAllMatching && ! in_array((string) $notif->id, array_map('strval', $excludedIds), true))
                                                || in_array((string) $notif->id, array_map('strval', $selected), true);
                                            $bodyText = $notif->body ?? $notif->keterangan;
                                        @endphp

                                        <tr class="user-row-item transition-all {{ $isUnread ? 'bg-light-soft' : '' }} {{ $isSelected ? 'is-selected' : '' }}"
                                            style="{{ $isUnread ? 'border-left: 3px solid #4f46e5;' : '' }}"
                                            wire:key="notif-row-{{ $notif->id }}">

                                            <td class="text-center ps-3 py-2">
                                                <input type="checkbox" class="form-check-input" id="uid{{ $notif->id }}"
                                                    wire:model.live="selected" value="{{ (string) $notif->id }}"
                                                    {{ $isSelected ? 'checked' : '' }}>
                                            </td>

                                            <td class="text-center text-muted fs-12px fw-semibold py-2">
                                                {{ ($notifications->currentPage() - 1) * $notifications->perPage() + $loop->iteration }}
                                            </td>

                                            <td class="py-2">
                                                <div class="d-flex align-items-center gap-2.5">
                                                    <div class="avatar-circle rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 {{ $meta['icon_bg'] }}"
                                                        style="width: 32px; height: 32px;">
                                                        <em class="icon ni {{ $meta['icon'] }} fs-15px"></em>
                                                    </div>

                                                    <div class="flex-grow-1 min-w-0">
                                                        <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                                            @if (!empty($meta['detail_url']))
                                                                <a href="{{ $meta['detail_url'] }}" wire:click.prevent="openNotification({{ $notif->id }})"
                                                                    class="fw-bold text-dark fs-13px text-decoration-none hover-primary text-truncate"
                                                                    style="max-width: 360px;"
                                                                    title="{{ $notif->title ?? 'Notifikasi' }}">
                                                                    {{ $notif->title ?? 'Notifikasi' }}
                                                                </a>
                                                            @else
                                                                <span class="fw-bold text-dark fs-13px text-truncate"
                                                                    style="max-width: 360px;"
                                                                    title="{{ $notif->title ?? 'Notifikasi' }}">
                                                                    {{ $notif->title ?? 'Notifikasi' }}
                                                                </span>
                                                            @endif

                                                            @if ($isUnread)
                                                                <span class="badge bg-danger rounded-pill px-1.5 py-0" style="font-size: 9.5px; line-height: 1.5;">
                                                                    Baru
                                                                </span>
                                                            @endif

                                                            @if ($meta['is_pengajuan'] && !empty($meta['ticket_code']))
                                                                <span class="badge bg-primary-dim text-primary border border-primary-subtle rounded-pill px-1.5 py-0 font-monospace" style="font-size: 10px; line-height: 1.5;">
                                                                    {{ $meta['ticket_code'] }}
                                                                </span>
                                                            @endif
                                                        </div>

                                                        <div class="text-muted fs-12px text-truncate" style="max-width: 480px;" title="{{ $bodyText }}">
                                                            {{ $bodyText }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>

                                            <td class="text-center py-2">
                                                <div class="d-inline-flex flex-column align-items-center gap-1">
                                                    <span class="badge notif-category-badge border rounded-pill px-2 py-0.5" style="font-size: 10.5px;">
                                                        {{ $meta['category'] }}
                                                    </span>

                                                    @if ($notif->type === 'all')
                                                        <span class="badge bg-primary-dim text-primary rounded-pill px-1.5 py-0" style="font-size: 9.5px;">
                                                            <em class="icon ni ni-globe me-0.5"></em>Broadcast
                                                        </span>
                                                    @elseif ($notif->type === 'system')
                                                        <span class="badge bg-warning-dim text-warning rounded-pill px-1.5 py-0" style="font-size: 9.5px;">
                                                            <em class="icon ni ni-server me-0.5"></em>Sistem
                                                        </span>
                                                    @elseif ($notif->type === 'role')
                                                        <span class="badge bg-info-dim text-info rounded-pill px-1.5 py-0" style="font-size: 9.5px;">
                                                            <em class="icon ni ni-users me-0.5"></em>Peran
                                                        </span>
                                                    @else
                                                        <span class="badge bg-success-dim text-success rounded-pill px-1.5 py-0" style="font-size: 9.5px;">
                                                            <em class="icon ni ni-user me-0.5"></em>Personal
                                                        </span>
                                                    @endif
                                                </div>
                                            </td>

                                            <td class="text-center py-2">
                                                @if ($notif->is_read)
                                                    <x-custom.badge.live-status status="success" theme="light" label="Dibaca" :pulse="false" size="xs" />
                                                @else
                                                    <x-custom.badge.live-status status="danger" theme="light" label="Belum" :pulse="true" size="xs" />
                                                @endif
                                            </td>

                                            <td class="py-2" title="{{ $notif->created_at ? $notif->created_at->diffForHumans() : '' }}">
                                                <div class="fs-12px fw-semibold text-dark lh-sm">{{ $notif->created_at ? $notif->created_at->format('d M Y') : '-' }}</div>
                                                <div class="text-muted" style="font-size: 11px;">
                                                    {{ $notif->created_at ? $notif->created_at->format('H:i') : '-' }}
                                                </div>
                                            </td>

                                            <td class="text-end pe-3 py-2">
                                                <div class="d-inline-flex align-items-center justify-content-end gap-1 flex-nowrap">
                                                    @if (!empty($meta['detail_url']))
                                                        <a href="{{ $meta['detail_url'] }}"
                                                            wire:click.prevent="openNotification({{ $notif->id }})"
                                                            class="btn btn-xs btn-icon rounded-circle {{ $meta['is_pengajuan'] ? 'btn-primary shadow-xs' : 'btn-outline-primary' }}"
                                                            @if ($meta['is_pengajuan'])
                                                                style="background: linear-gradient(135deg, #4f46e5, #4338ca); border-color: #4338ca;"
                                                            @endif
                                                            data-bs-toggle="tooltip"
                                                            title="{{ $meta['is_pengajuan'] ? 'Buka Detail ' . ($meta['ticket_code'] ?? '') : 'Buka Halaman Terkait' }}"
                                                            aria-label="Buka Detail">
                                                            <em class="icon ni ni-eye"></em>
                                                        </a>
                                                    @endif

                                                    @if ($isUnread)
                                                        <button type="button"
                                                            class="btn btn-xs btn-icon btn-outline-success rounded-circle flex-shrink-0"
                                                            wire:click="markSingleAsRead({{ $notif->id }})"
                                                            wire:loading.attr="disabled"
                                                            wire:target="markSingleAsRead({{ $notif->id }})"
                                                            data-bs-toggle="tooltip"
                                                            title="Tandai Sudah Dibaca"
                                                            aria-label="Tandai Sudah Dibaca">
                                                            <span wire:loading.remove wire:target="markSingleAsRead({{ $notif->id }})"><em class="icon ni ni-check"></em></span>
                                                            <span wire:loading wire:target="markSingleAsRead({{ $notif->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                        </button>
                                                    @endif

                                                    @if ($canManage || !empty($meta['detail_url']) || $isUnread)
                                                        <div class="dropdown">
                                                            <button type="button"
                                                                class="btn btn-xs btn-icon btn-trigger text-muted rounded-circle"
                                                                data-bs-toggle="dropdown"
                                                                data-tooltip="Menu aksi tambahan (Buka Detail, Tandai Dibaca, Edit, atau Hapus)"
                                                                data-bs-placement="top"
                                                                aria-label="Aksi Lainnya">
                                                                <em class="icon ni ni-more-v"></em>
                                                            </button>
                                                            <div class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3">
                                                                <ul class="link-list-opt no-bdr">
                                                                    @if (!empty($meta['detail_url']))
                                                                        <li>
                                                                            <a href="{{ $meta['detail_url'] }}" wire:click.prevent="openNotification({{ $notif->id }})">
                                                                                <em class="icon ni ni-eye text-primary"></em><span>Buka Detail</span>
                                                                            </a>
                                                                        </li>
                                                                    @endif
                                                                    @if ($isUnread)
                                                                        <li>
                                                                            <a href="#" wire:click.prevent="markSingleAsRead({{ $notif->id }})">
                                                                                <em class="icon ni ni-check-circle text-success"></em><span>Tandai Dibaca</span>
                                                                            </a>
                                                                        </li>
                                                                    @endif
                                                                    @if ($canManage)
                                                                        <li>
                                                                            <a href="#" wire:click.prevent="showEditModal({{ $notif->id }})">
                                                                                <em class="icon ni ni-edit"></em><span>Edit Notifikasi</span>
                                                                            </a>
                                                                        </li>
                                                                        <li>
                                                                            <a href="#" class="text-danger"
                                                                                wire:confirm="Hapus notifikasi ini?"
                                                                                wire:click.prevent="delete({{ $notif->id }})">
                                                                                <em class="icon ni ni-trash"></em><span>Hapus</span>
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
                                            colspan="7"
                                            icon="ni-bell-off"
                                            title="Tidak Ada Notifikasi Ditemukan"
                                            description="Belum ada data notifikasi yang sesuai dengan pencarian atau filter aktif." />
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- Canonical Custom Table Pagination -->
                        <x-custom.table.pagination :paginator="$notifications" />

                    </div>
                </div>
            </div>
            @endif

        </div>
    </div>

    {{-- Modal Form (Create / Edit) --}}
    @if ($canManage && $modalFormVisible)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5); z-index: 1070; backdrop-filter: blur(3px);" wire:ignore.self>
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content shadow-lg border-0 rounded-4 overflow-hidden">
                    <div class="modal-header notif-modal-header border-bottom px-4 py-3">
                        <h5 class="modal-title fw-bold text-dark">{{ $notificationId ? 'Edit' : 'Tambah' }} Notifikasi</h5>
                        <button type="button" class="btn-close" wire:click="$set('modalFormVisible', false)"></button>
                    </div>
                    <div class="modal-body p-4 notif-modal-body">
                        <x-custom.forms.dinamis-form :fields="$fields" :field-details="$field_details" :formdata="$formdata"
                            :ids="$notificationId" />
                    </div>
                </div>
            </div>
        </div>
    @endif

    <style>
        .bg-light-soft {
            background-color: #f8fafc !important;
        }
        .notif-filter-pill-btn {
            background-color: #ffffff;
            border: 1px solid #e2e8f0 !important;
            color: #475569 !important;
            transition: all 0.18s ease;
        }
        .notif-filter-pill-btn:hover {
            background-color: #f8fafc !important;
            border-color: #cbd5e1 !important;
            color: #0f172a !important;
        }
        .badge.notif-category-badge {
            --bs-badge-color: #334155;
            background-color: #f8fafc !important;
            color: #334155 !important;
            border-color: #e2e8f0 !important;
            font-weight: 600;
        }
        .user-stat-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 16px;
            transition: all 0.2s ease-in-out;
        }
        .user-stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }
        .user-stat-card.is-active {
            border-width: 2px !important;
            box-shadow: 0 4px 14px rgba(79, 70, 229, 0.15) !important;
        }
        .user-stat-card.stat-primary.is-active,
        .user-stat-card.stat-primary:hover { border-color: #4f46e5; }
        .user-stat-card.stat-danger.is-active,
        .user-stat-card.stat-danger:hover { border-color: #ef4444; }
        .user-stat-card.stat-info.is-active,
        .user-stat-card.stat-info:hover { border-color: #0284c7; }
        .user-stat-card.stat-success.is-active,
        .user-stat-card.stat-success:hover { border-color: #10b981; }
        .stat-icon-wrap {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 18px;
        }
        .bg-grad-primary { background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%); }
        .bg-grad-danger { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); }
        .bg-grad-info { background: linear-gradient(135deg, #0284c7 0%, #2563eb 100%); }
        .bg-grad-success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
        .user-mgmt-card {
            border-radius: 16px !important;
            border: 1px solid #e2e8f0 !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04) !important;
        }
        .user-row-item { transition: all 0.15s ease-in-out; }
        .user-row-item:hover { background-color: #f8fafc; }
        .user-row-item.is-selected { background-color: #eef2ff !important; }
        .notif-header-btn { background-color: #ffffff; }
        .notif-filter-pill-btn { background-color: #ffffff; }
        .notif-category-badge {
            background-color: #f8fafc;
            color: #334155;
            border-color: #e2e8f0;
        }

        /* 5 Quad-Ancestor Dark Mode Overrides */
        .dark-mode .user-stat-card,
        [data-theme="dark"] .user-stat-card,
        [data-bs-theme="dark"] .user-stat-card,
        html.dark-mode .user-stat-card,
        body.dark-mode .user-stat-card {
            background: #141c26 !important;
            border-color: #203247 !important;
        }
        .dark-mode .user-stat-card .text-dark,
        [data-theme="dark"] .user-stat-card .text-dark,
        [data-bs-theme="dark"] .user-stat-card .text-dark,
        html.dark-mode .user-stat-card .text-dark,
        body.dark-mode .user-stat-card .text-dark {
            color: #f1f5f9 !important;
        }
        .dark-mode .notif-header-btn,
        [data-theme="dark"] .notif-header-btn,
        [data-bs-theme="dark"] .notif-header-btn,
        html.dark-mode .notif-header-btn,
        body.dark-mode .notif-header-btn {
            background-color: #192534 !important;
            border-color: #2b3d52 !important;
            color: #cbd5e1 !important;
        }
        .dark-mode .notif-filter-pill-btn,
        [data-theme="dark"] .notif-filter-pill-btn,
        [data-bs-theme="dark"] .notif-filter-pill-btn,
        html.dark-mode .notif-filter-pill-btn,
        body.dark-mode .notif-filter-pill-btn {
            background-color: #192534 !important;
            border-color: #2b3d52 !important;
            color: #94a3b8 !important;
        }
        .dark-mode .notif-search-input,
        [data-theme="dark"] .notif-search-input,
        [data-bs-theme="dark"] .notif-search-input,
        html.dark-mode .notif-search-input,
        body.dark-mode .notif-search-input {
            background-color: #101721 !important;
            border-color: #203247 !important;
            color: #f1f5f9 !important;
        }
        .dark-mode .notif-table-head,
        [data-theme="dark"] .notif-table-head,
        [data-bs-theme="dark"] .notif-table-head,
        html.dark-mode .notif-table-head,
        body.dark-mode .notif-table-head {
            background-color: #16202c !important;
            border-color: #203247 !important;
            color: #94a3b8 !important;
        }
        .dark-mode .bg-light-soft,
        [data-theme="dark"] .bg-light-soft,
        [data-bs-theme="dark"] .bg-light-soft,
        html.dark-mode .bg-light-soft,
        body.dark-mode .bg-light-soft {
            background-color: #182230 !important;
        }
        .dark-mode .user-row-item:hover,
        [data-theme="dark"] .user-row-item:hover,
        [data-bs-theme="dark"] .user-row-item:hover,
        html.dark-mode .user-row-item:hover,
        body.dark-mode .user-row-item:hover {
            background-color: #192534 !important;
        }
        .dark-mode .user-row-item.is-selected,
        [data-theme="dark"] .user-row-item.is-selected,
        [data-bs-theme="dark"] .user-row-item.is-selected,
        html.dark-mode .user-row-item.is-selected,
        body.dark-mode .user-row-item.is-selected {
            background-color: rgba(79, 70, 229, 0.2) !important;
        }
        .dark-mode .notif-category-badge,
        [data-theme="dark"] .notif-category-badge,
        [data-bs-theme="dark"] .notif-category-badge,
        html.dark-mode .notif-category-badge,
        body.dark-mode .notif-category-badge {
            background-color: #192534 !important;
            color: #cbd5e1 !important;
            border-color: #2b3d52 !important;
        }
        .dark-mode .notif-modal-header,
        [data-theme="dark"] .notif-modal-header,
        [data-bs-theme="dark"] .notif-modal-header,
        html.dark-mode .notif-modal-header,
        body.dark-mode .notif-modal-header {
            background-color: #141c26 !important;
            border-color: #203247 !important;
        }
        .dark-mode .notif-modal-body,
        [data-theme="dark"] .notif-modal-body,
        [data-bs-theme="dark"] .notif-modal-body,
        html.dark-mode .notif-modal-body,
        body.dark-mode .notif-modal-body {
            background-color: #101721 !important;
            color: #cbd5e1 !important;
        }
        .dark-mode .user-mgmt-card,
        [data-theme="dark"] .user-mgmt-card,
        [data-bs-theme="dark"] .user-mgmt-card,
        html.dark-mode .user-mgmt-card,
        body.dark-mode .user-mgmt-card {
            background-color: #141c26 !important;
            border-color: #203247 !important;
        }
    </style>

    <script @nonce>
        document.addEventListener('livewire:init', () => {
            const resetSelect2 = () => {
                let el = $('#selectBulkAction_{{ $this->getId() }}');
                if (el.length && el.data('select2')) {
                    el.val('').trigger('change.select2');
                }
            };
            Livewire.on('update-notif-count', resetSelect2);
            Livewire.on('reset-notif-bulk-select', resetSelect2);
            Livewire.on('reset-select2', resetSelect2);
        });
    </script>
</div>
