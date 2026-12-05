<div class="nk-content-body" wire:init="loadDataInit">

    <!-- ═══════════════════════════════════════════════════════════════════ -->
    <!-- HEADER: PUSAT MANAJEMEN FORMAT PESAN WHATSAPP                       -->
    <!-- ═══════════════════════════════════════════════════════════════════ -->
    <x-custom.table.executive-header
        theme="teal"
        title="Manajemen Format & Template Pesan WhatsApp"
        badge="WHATSAPP NOTIFICATION ENGINE"
        icon="ni-chat-circle"
        tooltip="Atur susunan teks pesan WhatsApp otomatis beserta variabel dinamis tanpa perlu mengubah kode program."
        description="Kelola format template pesan WhatsApp, parameter dinamis, pratinjau pesan langsung, dan konfigurasi gateway notifikasi.">
        <x-slot:badges>
            <span class="badge exec-hero-pill"
                data-bs-toggle="tooltip"
                data-bs-placement="bottom"
                data-bs-title="Hanya akun dengan peran SUPER-ADMIN dan ADMIN yang dapat mengubah template pesan.">
                <em class="icon ni ni-shield-check"></em>
                <span>Otoritas: SUPER-ADMIN & ADMIN</span>
            </span>
            @if ($settingIsGloballyEnabled)
                <x-custom.badge.live-status
                    theme="light"
                    status="emerald"
                    label="Gateway Aktif"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Pengiriman pesan WhatsApp otomatis dari sistem saat ini sedang menyala." />
            @else
                <x-custom.badge.live-status
                    theme="light"
                    status="rose"
                    :pulse="false"
                    label="Gateway Dimatikan"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Seluruh pengiriman pesan WhatsApp otomatis sedang dinonaktifkan sementara." />
            @endif
        </x-slot:badges>

        <x-slot:actions>
            <!-- Mode Tampilan Switcher (Tabel vs Kartu) -->
            @if ($activeTab !== 'settings')
                <div class="btn-group p-1 rounded-pill" role="group"
                    style="background: rgba(255, 255, 255, 0.12); border: 1px solid rgba(255, 255, 255, 0.22);">
                    <button type="button" wire:click="setViewMode('list')"
                        wire:loading.attr="disabled" wire:target="setViewMode('list')"
                        data-bs-toggle="tooltip" data-bs-placement="bottom"
                        data-bs-title="Tampilkan daftar template dalam bentuk baris tabel ringkas"
                        class="btn btn-sm rounded-pill px-2.5 py-1 fw-bold d-inline-flex align-items-center gap-1 border-0 {{ $viewMode === 'list' ? 'bg-white text-dark shadow-xs' : 'text-white bg-transparent' }}">
                        <span wire:loading.remove wire:target="setViewMode('list')"><em class="icon ni ni-list"></em></span>
                        <span wire:loading wire:target="setViewMode('list')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                        <span class="d-none d-sm-inline">Tabel</span>
                    </button>
                    <button type="button" wire:click="setViewMode('grid')"
                        wire:loading.attr="disabled" wire:target="setViewMode('grid')"
                        data-bs-toggle="tooltip" data-bs-placement="bottom"
                        data-bs-title="Tampilkan daftar template dalam bentuk kartu pratinjau visual"
                        class="btn btn-sm rounded-pill px-2.5 py-1 fw-bold d-inline-flex align-items-center gap-1 border-0 {{ $viewMode === 'grid' ? 'bg-white text-dark shadow-xs' : 'text-white bg-transparent' }}">
                        <span wire:loading.remove wire:target="setViewMode('grid')"><em class="icon ni ni-grid-alt"></em></span>
                        <span wire:loading wire:target="setViewMode('grid')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                        <span class="d-none d-sm-inline">Kartu</span>
                    </button>
                </div>
            @endif

            <x-custom.table.header-action-button
                icon="ni-setting-alt"
                label="Header & Footer"
                tooltip="Atur teks pembuka (kop) dan catatan penutup otomatis untuk semua pesan WhatsApp"
                loading-label="Membuka..."
                :variant="$activeTab === 'settings' ? 'primary' : 'ghost'"
                wire-click="setTab('settings')" />

            <x-custom.table.header-action-button
                icon="ni-plus-circle"
                label="Tambah Template"
                tooltip="Buat format template pesan WhatsApp baru"
                loading-label="Membuka..."
                variant="primary"
                wire-click="openCreateModal" />
        </x-slot:actions>
    </x-custom.table.executive-header>

    @if (! $readyToLoad)
        <x-custom.shimmer.metric-cards :count="4" class="mb-4" />
        <x-custom.shimmer.table :rows="6" :cols="5" />
    @else
    <!-- ═══════════════════════════════════════════════════════════════════ -->
    <!-- 4 RINGKASAN METRIK BERWARNA                                         -->
    <!-- ═══════════════════════════════════════════════════════════════════ -->
    <div class="row g-3 mb-4">
        <!-- 1. Total Template -->
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 rounded-4 shadow-sm overflow-hidden h-100 wa-metric-card wa-metric-card-blue">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted fw-bold small text-uppercase" style="font-size: 11px;">Total Template</span>
                        <span class="badge bg-primary text-white rounded-pill px-2 py-0.5 fw-bold" style="font-size: 10px;">
                            Sistem
                        </span>
                    </div>
                    <div class="d-flex align-items-baseline justify-content-between">
                        <h4 class="fw-bold text-primary mb-0 fs-3">{{ $totalCount }}</h4>
                        <span class="text-muted small" style="font-size: 11px;">Semua Format</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Template Pengguna -->
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 rounded-4 shadow-sm overflow-hidden h-100 wa-metric-card wa-metric-card-green">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted fw-bold small text-uppercase" style="font-size: 11px;">Untuk Pengguna</span>
                        <span class="badge bg-success text-white rounded-pill px-2 py-0.5 fw-bold" style="font-size: 10px;">
                            Publik
                        </span>
                    </div>
                    <div class="d-flex align-items-baseline justify-content-between">
                        <h4 class="fw-bold text-success mb-0 fs-3">{{ $customerCount }}</h4>
                        <span class="text-muted small" style="font-size: 11px;">Pesan Pemohon</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Template Petugas Internal -->
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 rounded-4 shadow-sm overflow-hidden h-100 wa-metric-card wa-metric-card-yellow">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted fw-bold small text-uppercase" style="font-size: 11px;">Petugas Internal</span>
                        <span class="badge bg-warning text-dark rounded-pill px-2 py-0.5 fw-bold" style="font-size: 10px;">
                            Staf & Admin
                        </span>
                    </div>
                    <div class="d-flex align-items-baseline justify-content-between">
                        <h4 class="fw-bold text-warning mb-0 fs-3">{{ $internalCount }}</h4>
                        <span class="text-muted small" style="font-size: 11px;">Disposisi & Operasional</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Template Aktif -->
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 rounded-4 shadow-sm overflow-hidden h-100 wa-metric-card wa-metric-card-purple">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted fw-bold small text-uppercase" style="font-size: 11px;">Status Aktif</span>
                        <span class="badge bg-purple text-white rounded-pill px-2 py-0.5 fw-bold" style="font-size: 10px; background-color: #8b5cf6;">
                            Siap Kirim
                        </span>
                    </div>
                    <div class="d-flex align-items-baseline justify-content-between">
                        <h4 class="fw-bold text-purple mb-0 fs-3" style="color: #7c3aed;">{{ $activeCount }}</h4>
                        <span class="text-muted small" style="font-size: 11px;">{{ $inactiveCount }} Nonaktif</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════════ -->
    <!-- TAB NAVIGASI KATEGORI                                               -->
    <!-- ═══════════════════════════════════════════════════════════════════ -->
    <x-custom.tabs.scrollable-nav id="waTemplateTabs" card-class="mb-3">
        <x-custom.tabs.tab-pill
            :active="$activeTab === 'all'"
            icon="ni-layers"
            title="Semua Template"
            :count="$totalCount"
            theme="primary"
            data-bs-toggle="tooltip"
            data-bs-placement="bottom"
            data-bs-title="Tampilkan seluruh template pesan WhatsApp untuk semua kategori penerima"
            wire:click="setTab('all')"
            wireTarget="setTab('all')" />
        <x-custom.tabs.tab-pill
            :active="$activeTab === 'customer'"
            icon="ni-user-circle"
            icon-color="text-success"
            title="Pengguna Publik"
            :count="$customerCount"
            theme="emerald"
            data-bs-toggle="tooltip"
            data-bs-placement="bottom"
            data-bs-title="Filter template pesan yang dikirim kepada pengguna atau pemohon layanan"
            wire:click="setTab('customer')"
            wireTarget="setTab('customer')" />
        <x-custom.tabs.tab-pill
            :active="$activeTab === 'internal'"
            icon="ni-users"
            icon-color="text-warning"
            title="Petugas Internal"
            :count="$internalCount"
            theme="amber"
            data-bs-toggle="tooltip"
            data-bs-placement="bottom"
            data-bs-title="Filter template pemberitahuan internal untuk staf dan administrator"
            wire:click="setTab('internal')"
            wireTarget="setTab('internal')" />
        <x-custom.tabs.tab-pill
            :active="$activeTab === 'settings'"
            icon="ni-setting-alt"
            icon-color="text-info"
            title="Pengaturan Global"
            theme="cyan"
            data-bs-toggle="tooltip"
            data-bs-placement="bottom"
            data-bs-title="Atur kop pembuka, catatan penutup, dan saklar utama pengiriman WhatsApp"
            wire:click="setTab('settings')"
            wireTarget="setTab('settings')" />
    </x-custom.tabs.scrollable-nav>

    <!-- ═══════════════════════════════════════════════════════════════════ -->
    <!-- TAB CONTENT: PENGATURAN GLOBAL HEADER & FOOTER                      -->
    <!-- ═══════════════════════════════════════════════════════════════════ -->
    @if ($activeTab === 'settings')
        <div class="card border-0 rounded-4 shadow-sm mb-4 wa-surface-card">
            <div class="card-header border-bottom p-4 wa-card-header">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1">
                            <em class="icon ni ni-setting-alt text-primary me-2"></em>Konfigurasi Global Notifikasi WhatsApp
                        </h5>
                        <p class="text-muted small mb-0">
                            Pengaturan kop header, penutup resmi, dan master switch gateway yang berlaku untuk seluruh pesan otomatis.
                        </p>
                    </div>
                    <button type="button" wire:click="saveGlobalSettings"
                        wire:loading.attr="disabled" wire:target="saveGlobalSettings"
                        class="btn btn-primary rounded-pill px-4 shadow-sm d-inline-flex align-items-center gap-1">
                        <span wire:loading.remove wire:target="saveGlobalSettings">
                            <em class="icon ni ni-save me-1"></em> Simpan Pengaturan
                        </span>
                        <span wire:loading wire:target="saveGlobalSettings" style="display: none;">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menyimpan...
                        </span>
                    </button>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="row g-3">
                            <!-- Master Switch -->
                            <div class="col-12">
                                <div class="card wa-master-switch-card border-0 rounded-3 p-3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <h6 class="fw-bold mb-1 d-flex align-items-center gap-1">
                                                <span>Master Gateway Switch</span>
                                                <x-custom.tooltip-hint text="Saklar utama untuk menyalakan atau menghentikan sementara seluruh pengiriman pesan WhatsApp dari sistem tanpa perlu menghapus daftar template." />
                                            </h6>
                                            <p class="text-muted small mb-0">Aktifkan atau matikan seluruh pengiriman pesan WhatsApp secara instan.</p>
                                        </div>
                                        <div class="form-check form-switch cursor-pointer"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="Geser ke kanan untuk mengaktifkan pengiriman WhatsApp, atau ke kiri untuk mematikan sementara">
                                            <input class="form-check-input fs-5" type="checkbox" role="switch"
                                                id="masterSwitch" wire:model.live="settingIsGloballyEnabled">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark small">Nama Aplikasi / Instansi</label>
                                <input type="text" class="form-control rounded-3" wire:model.live="settingAppName" placeholder="Portal Layanan">
                                @error('settingAppName') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark small">Nomor WhatsApp Bantuan Resmi</label>
                                <input type="text" class="form-control rounded-3" wire:model.live="settingContactPhone" placeholder="6281234567890">
                                @error('settingContactPhone') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-bold text-dark small">Tautan Utama Website (Base URL)</label>
                                <input type="text" class="form-control rounded-3" wire:model.live="settingAppUrl" placeholder="https://portal.domain.go.id">
                                @error('settingAppUrl') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-bold text-dark small d-flex align-items-center gap-1">
                                    <span>Kop Header Global</span>
                                    <x-custom.tooltip-hint text="Teks pembuka standar yang otomatis muncul di bagian paling atas setiap pesan WhatsApp. Mendukung variabel {app_name}, {contact_phone}, dan {app_url}." />
                                </label>
                                <textarea class="form-control rounded-3 font-monospace small" rows="3" wire:model.live="settingHeader"
                                    placeholder="Format kop pembuka..."></textarea>
                                @error('settingHeader') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-bold text-dark small d-flex align-items-center gap-1">
                                    <span>Catatan Penutup / Footer Global</span>
                                    <x-custom.tooltip-hint text="Teks penutup atau informasi kontak bantuan yang otomatis ditambahkan di bagian bawah setiap pesan WhatsApp." />
                                </label>
                                <textarea class="form-control rounded-3 font-monospace small" rows="3" wire:model.live="settingFooter"
                                    placeholder="Format footer penutup..."></textarea>
                                @error('settingFooter') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Simulator Pratinjau Global -->
                    <div class="col-lg-5">
                        <div class="wa-phone-simulator rounded-4 overflow-hidden shadow-sm border mx-auto" style="max-width: 360px;">
                            <div class="wa-chat-header p-3 text-white d-flex align-items-center gap-2" style="background-color: #075e54;">
                                <div class="user-avatar xs rounded-circle bg-white text-success fw-bold">
                                    <em class="icon ni ni-chat-circle"></em>
                                </div>
                                <div class="flex-grow-1 overflow-hidden">
                                    <h6 class="text-white mb-0 text-truncate fw-bold" style="font-size: 13px;">{{ $settingAppName ?: 'Project Starter' }}</h6>
                                    <small class="text-white-50 d-block" style="font-size: 10px;">online • akun resmi sistem</small>
                                </div>
                            </div>
                            <div class="wa-chat-body p-3" style="background-color: #efeae2; min-height: 280px; background-image: radial-gradient(#d5ceb8 1px, transparent 1px); background-size: 16px 16px;">
                                <div class="wa-bubble bg-white rounded-3 p-3 shadow-sm position-relative" style="max-width: 95%; border-top-left-radius: 2px !important; font-size: 12.5px; line-height: 1.45; color: #111b21;">
                                    <div class="text-success fw-bold border-bottom pb-1 mb-2" style="font-size: 11.5px;">
                                        {!! nl2br(e(str_replace(['{app_name}', '{contact_phone}', '{app_url}'], [$settingAppName, $settingContactPhone, $settingAppUrl], $settingHeader))) !!}
                                    </div>
                                    <div class="text-muted fst-italic py-2" style="font-size: 11.5px;">
                                        [ Isi konten pesan dari masing-masing event notifikasi akan tersaji di sini secara dinamis... ]
                                    </div>
                                    <div class="text-secondary border-top pt-1 mt-2" style="font-size: 11px;">
                                        {!! nl2br(e(str_replace(['{app_name}', '{contact_phone}', '{app_url}'], [$settingAppName, $settingContactPhone, $settingAppUrl], $settingFooter))) !!}
                                    </div>
                                    <div class="text-end text-muted mt-1" style="font-size: 9.5px;">
                                        {{ now()->format('H:i') }} <span style="color: #53bdeb;">✓✓</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <!-- FILTER BAR & PENCARIAN                                              -->
        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <div class="card border-0 rounded-4 shadow-sm mb-4 wa-surface-card">
            <div class="card-body p-3">
                <div class="row g-2 align-items-center">
                    <div class="col-md-7">
                        <div class="form-control-wrap">
                            <div class="form-icon form-icon-left">
                                <em class="icon ni ni-search text-muted"></em>
                            </div>
                            <input type="text" wire:model.live.debounce.300ms="search"
                                class="form-control rounded-pill ps-5"
                                placeholder="Cari nama template, event key, atau kata kunci...">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <x-custom.forms.select2
                            model="statusFilter"
                            label="Status"
                            :data="$statusFilterOptions"
                            :allow-clear="false"
                            :is-live="true" />
                    </div>
                    <div class="col-md-2 text-md-end text-center">
                        <button type="button" wire:click="openCreateModal"
                            wire:loading.attr="disabled" wire:target="openCreateModal"
                            class="btn btn-outline-primary rounded-pill px-3 py-1.5 w-100 fw-bold">
                            <span wire:loading.remove wire:target="openCreateModal">
                                <em class="icon ni ni-plus me-1"></em> Tambah
                            </span>
                            <span wire:loading wire:target="openCreateModal" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1"></span> Membuka...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════════════════════════════ -->
        <!-- DAFTAR TEMPLATE (LIST / GRID VIEW ATAU EMPTY STATE)                 -->
        <!-- ═══════════════════════════════════════════════════════════════════ -->
        @if ($viewMode === 'list')
            <!-- TABEL VIEW -->
            <div class="card border-0 rounded-4 shadow-sm overflow-hidden mb-4 wa-table-card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="wa-table-head">
                            <tr>
                                <th class="ps-4" style="width: 26%;">
                                    <span class="d-inline-flex align-items-center gap-1">
                                        <span>Template & Event</span>
                                        <x-custom.tooltip-hint text="Nama template beserta kode pemicu otomatis di dalam sistem." />
                                    </span>
                                </th>
                                <th style="width: 15%;">Kategori</th>
                                <th style="width: 37%;">Pratinjau Pesan</th>
                                <th class="text-center" style="width: 10%;">Status</th>
                                <th class="text-end pe-4" style="width: 12%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($templates as $tpl)
                                <tr wire:key="tpl-row-{{ $tpl->id }}">
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark fs-14px">{{ $tpl->name }}</div>
                                        <code class="wa-code-pill text-muted small px-1.5 py-0.5 border rounded"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="Kode event pemicu sistem: {{ $tpl->event_key }}">
                                            {{ $tpl->event_key }}
                                        </code>
                                        @if ($tpl->description)
                                            <div class="text-muted small mt-1" style="font-size: 11px;">
                                                {{ Str::limit($tpl->description, 60) }}
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($tpl->category === 'customer')
                                            <span class="badge bg-success-dim text-success rounded-pill px-2.5 py-1 fw-semibold">
                                                <em class="icon ni ni-user-circle me-1"></em> Pengguna Publik
                                            </span>
                                        @else
                                            <span class="badge bg-warning-dim text-warning rounded-pill px-2.5 py-1 fw-semibold">
                                                <em class="icon ni ni-users me-1"></em> Petugas Internal
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="p-2 rounded wa-message-snippet border small font-monospace text-secondary" style="font-size: 11.5px; line-height: 1.45; max-height: 60px; overflow: hidden;">
                                            {{ Str::limit($tpl->message, 120) }}
                                        </div>
                                        <div class="d-flex align-items-center gap-2 mt-1">
                                            @if ($tpl->use_global_header)
                                                <span class="badge badge-dot bg-success" style="font-size: 10px;">Header Aktif</span>
                                            @endif
                                            @if ($tpl->use_global_footer)
                                                <span class="badge badge-dot bg-info" style="font-size: 10px;">Footer Aktif</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="form-check form-switch d-inline-block cursor-pointer"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="{{ $tpl->is_enabled ? 'Template aktif — klik untuk menonaktifkan pengiriman pesan ini' : 'Template nonaktif — klik untuk mengaktifkan pengiriman pesan ini' }}">
                                            <input class="form-check-input" type="checkbox" role="switch"
                                                id="switch-row-{{ $tpl->id }}"
                                                {{ $tpl->is_enabled ? 'checked' : '' }}
                                                wire:click="toggleStatus({{ $tpl->id }})"
                                                wire:loading.attr="disabled"
                                                wire:target="toggleStatus({{ $tpl->id }})">
                                        </div>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <button type="button" wire:click="openTestModal({{ $tpl->id }})"
                                                wire:loading.attr="disabled" wire:target="openTestModal({{ $tpl->id }})"
                                                data-bs-toggle="tooltip" data-bs-title="Kirim pesan uji coba ke nomor WhatsApp Anda"
                                                aria-label="Kirim pesan uji coba"
                                                class="btn btn-icon btn-xs btn-outline-success rounded-circle">
                                                <span wire:loading.remove wire:target="openTestModal({{ $tpl->id }})"><em class="icon ni ni-send-alt"></em></span>
                                                <span wire:loading wire:target="openTestModal({{ $tpl->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                            </button>
                                            <button type="button" wire:click="openEditModal({{ $tpl->id }})"
                                                wire:loading.attr="disabled" wire:target="openEditModal({{ $tpl->id }})"
                                                data-bs-toggle="tooltip" data-bs-title="Ubah isi teks dan variabel template ini"
                                                aria-label="Ubah format template"
                                                class="btn btn-icon btn-xs btn-outline-primary rounded-circle">
                                                <span wire:loading.remove wire:target="openEditModal({{ $tpl->id }})"><em class="icon ni ni-edit-alt"></em></span>
                                                <span wire:loading wire:target="openEditModal({{ $tpl->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                            </button>
                                            <div class="dropdown d-inline-block">
                                                <button type="button"
                                                    class="btn btn-icon btn-xs btn-outline-secondary rounded-circle"
                                                    data-bs-toggle="dropdown"
                                                    data-tooltip="Opsi lanjutan untuk template ini"
                                                    data-bs-placement="top"
                                                    aria-expanded="false"
                                                    aria-label="Opsi lanjutan">
                                                    <em class="icon ni ni-more-v"></em>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                    <li>
                                                        <button type="button" class="dropdown-item"
                                                            wire:click="toggleStatus({{ $tpl->id }})"
                                                            wire:loading.attr="disabled" wire:target="toggleStatus({{ $tpl->id }})">
                                                            <span wire:loading.remove wire:target="toggleStatus({{ $tpl->id }})">
                                                                <em class="icon ni {{ $tpl->is_enabled ? 'ni-pause-circle text-warning' : 'ni-play-circle text-success' }} me-1"></em>
                                                                <span>{{ $tpl->is_enabled ? 'Nonaktifkan Template' : 'Aktifkan Template' }}</span>
                                                            </span>
                                                            <span wire:loading wire:target="toggleStatus({{ $tpl->id }})" style="display: none;">
                                                                <span class="spinner-border spinner-border-sm me-1"></span>Memproses...
                                                            </span>
                                                        </button>
                                                    </li>
                                                    <li><hr class="dropdown-divider my-1"></li>
                                                    <li>
                                                        <button type="button" class="dropdown-item text-danger"
                                                            wire:click="deleteTemplate({{ $tpl->id }})"
                                                            wire:confirm="Yakin ingin menghapus template pesan '{{ $tpl->name }}'?"
                                                            wire:loading.attr="disabled" wire:target="deleteTemplate({{ $tpl->id }})">
                                                            <span wire:loading.remove wire:target="deleteTemplate({{ $tpl->id }})">
                                                                <em class="icon ni ni-trash me-1"></em>
                                                                <span>Hapus Template</span>
                                                            </span>
                                                            <span wire:loading wire:target="deleteTemplate({{ $tpl->id }})" style="display: none;">
                                                                <span class="spinner-border spinner-border-sm me-1"></span>Menghapus...
                                                            </span>
                                                        </button>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <x-custom.table.empty-state
                                    colspan="5"
                                    icon="ni-chat-circle"
                                    title="Belum Ada Format & Template Pesan WhatsApp"
                                    description="Daftar template pesan WhatsApp saat ini masih kosong. Anda dapat menambahkan dan menyesuaikan format pesan baru sesuai kebutuhan modul aplikasi Anda.">
                                    <button type="button" wire:click="openCreateModal"
                                        wire:loading.attr="disabled" wire:target="openCreateModal"
                                        data-bs-toggle="tooltip" data-bs-title="Buat format pesan WhatsApp pertama Anda"
                                        class="btn btn-primary rounded-pill px-4 py-2 shadow-sm">
                                        <span wire:loading.remove wire:target="openCreateModal">
                                            <em class="icon ni ni-plus me-1"></em>
                                            <span>Tambah Template Baru</span>
                                        </span>
                                        <span wire:loading wire:target="openCreateModal" style="display: none;">
                                            <span class="spinner-border spinner-border-sm me-1"></span>Membuka...
                                        </span>
                                    </button>
                                </x-custom.table.empty-state>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <!-- GRID KARTU VIEW -->
            @if ($templates->isEmpty())
                <div class="card border-0 rounded-4 shadow-sm overflow-hidden mb-4 wa-table-card">
                    <table class="table mb-0">
                        <tbody>
                            <x-custom.table.empty-state
                                colspan="1"
                                icon="ni-chat-circle"
                                title="Belum Ada Format & Template Pesan WhatsApp"
                                description="Daftar template pesan WhatsApp saat ini masih kosong. Anda dapat menambahkan dan menyesuaikan format pesan baru sesuai kebutuhan modul aplikasi Anda.">
                                <button type="button" wire:click="openCreateModal"
                                    wire:loading.attr="disabled" wire:target="openCreateModal"
                                    data-bs-toggle="tooltip" data-bs-title="Buat format pesan WhatsApp pertama Anda"
                                    class="btn btn-primary rounded-pill px-4 py-2 shadow-sm">
                                    <span wire:loading.remove wire:target="openCreateModal">
                                        <em class="icon ni ni-plus me-1"></em>
                                        <span>Tambah Template Baru</span>
                                    </span>
                                    <span wire:loading wire:target="openCreateModal" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-1"></span>Membuka...
                                    </span>
                                </button>
                            </x-custom.table.empty-state>
                        </tbody>
                    </table>
                </div>
            @else
                <div class="row g-3 mb-4">
                    @foreach ($templates as $tpl)
                        <div class="col-md-6 col-xl-4" wire:key="tpl-card-{{ $tpl->id }}">
                            <div class="card border-0 rounded-4 shadow-sm h-100 hover-shadow transition-all wa-grid-card {{ $tpl->is_enabled ? '' : 'is-disabled' }}"
                                style="border-left: 5px solid {{ $tpl->category === 'customer' ? '#22c55e' : '#eab308' }} !important;">
                                <div class="card-body p-4 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                                            <div>
                                                <span class="badge {{ $tpl->category === 'customer' ? 'bg-success-dim text-success' : 'bg-warning-dim text-warning' }} rounded-pill px-2.5 py-0.5 fw-semibold mb-1" style="font-size: 10.5px;">
                                                    {{ $tpl->category === 'customer' ? 'Pengguna Publik' : 'Petugas Internal' }}
                                                </span>
                                                <h5 class="fw-bold text-dark mb-0 fs-6">{{ $tpl->name }}</h5>
                                            </div>
                                            <div class="form-check form-switch cursor-pointer"
                                                data-bs-toggle="tooltip"
                                                data-bs-title="{{ $tpl->is_enabled ? 'Template aktif — klik untuk menonaktifkan' : 'Template nonaktif — klik untuk mengaktifkan' }}">
                                                <input class="form-check-input" type="checkbox" role="switch"
                                                    id="switch-card-{{ $tpl->id }}"
                                                    {{ $tpl->is_enabled ? 'checked' : '' }}
                                                    wire:click="toggleStatus({{ $tpl->id }})">
                                            </div>
                                        </div>
                                        <code class="wa-code-pill text-muted small px-2 py-0.5 border rounded d-inline-block mb-2">
                                            {{ $tpl->event_key }}
                                        </code>
                                        @if ($tpl->description)
                                            <p class="text-muted small mb-2" style="font-size: 11.5px;">{{ $tpl->description }}</p>
                                        @endif
                                        <div class="p-2.5 rounded-3 wa-message-snippet border border-light-subtle my-2 font-monospace text-secondary" style="font-size: 12px; line-height: 1.45; white-space: pre-line; max-height: 90px; overflow-y: auto;">
                                            {{ Str::limit($tpl->message, 180) }}
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between pt-3 border-top mt-3">
                                        <button type="button" wire:click="openTestModal({{ $tpl->id }})"
                                            wire:loading.attr="disabled" wire:target="openTestModal({{ $tpl->id }})"
                                            data-bs-toggle="tooltip" data-bs-title="Kirim pesan simulasi ke nomor uji coba"
                                            class="btn btn-xs btn-outline-success rounded-pill px-3 py-1 fw-bold shadow-xs">
                                            <span wire:loading.remove wire:target="openTestModal({{ $tpl->id }})"><em class="icon ni ni-send-alt me-1"></em> Uji Coba</span>
                                            <span wire:loading wire:target="openTestModal({{ $tpl->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                        </button>
                                        <div class="d-flex align-items-center gap-1">
                                            <button type="button" wire:click="openEditModal({{ $tpl->id }})"
                                                wire:loading.attr="disabled" wire:target="openEditModal({{ $tpl->id }})"
                                                data-bs-toggle="tooltip" data-bs-title="Ubah format dan isi pesan"
                                                class="btn btn-xs btn-primary rounded-pill px-3 py-1 fw-bold shadow-xs">
                                                <span wire:loading.remove wire:target="openEditModal({{ $tpl->id }})"><em class="icon ni ni-edit-alt me-1"></em> Edit</span>
                                                <span wire:loading wire:target="openEditModal({{ $tpl->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                            </button>
                                            <button type="button"
                                                wire:click="deleteTemplate({{ $tpl->id }})"
                                                wire:confirm="Yakin ingin menghapus template pesan '{{ $tpl->name }}'?"
                                                wire:loading.attr="disabled" wire:target="deleteTemplate({{ $tpl->id }})"
                                                data-bs-toggle="tooltip" data-bs-title="Hapus template ini secara permanen"
                                                class="btn btn-icon btn-xs btn-outline-danger rounded-circle">
                                                <span wire:loading.remove wire:target="deleteTemplate({{ $tpl->id }})"><em class="icon ni ni-trash"></em></span>
                                                <span wire:loading wire:target="deleteTemplate({{ $tpl->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
    @endif
    @endif

    <!-- ═══════════════════════════════════════════════════════════════════ -->
    <!-- MODAL DUAL-PANE: TAMBAH / UBAH FORMAT PESAN & LIVE CHAT SIMULATOR   -->
    <!-- ═══════════════════════════════════════════════════════════════════ -->
    @if ($showEditModal)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" style="background-color: rgba(15, 23, 42, 0.65); z-index: 1055; backdrop-filter: blur(4px);">
            <div class="modal-dialog modal-xl modal-dialog-centered" role="document" style="max-width: 1150px;">
                <div class="modal-content wa-modal-content rounded-4 border-0 shadow-lg overflow-hidden">
                    <div class="modal-header wa-card-header border-bottom px-4 py-3 align-items-center">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge bg-success text-white rounded-pill px-3 py-1 fw-bold">
                                <em class="icon ni ni-chat-circle me-1"></em> {{ $editingTemplateId ? 'Editor Format WA' : 'Tambah Template Baru' }}
                            </span>
                            <h5 class="modal-title fw-bold mb-0 fs-5 text-dark">{{ $editingTemplateId ? $editName : 'Format Template Pesan Baru' }}</h5>
                            @if ($editEventKey)
                                <code class="text-muted small px-2 py-0.5 wa-code-pill border rounded">
                                    {{ $editEventKey }}
                                </code>
                            @endif
                        </div>
                        <button type="button" class="btn-close" wire:click="closeEditModal" wire:loading.attr="disabled" wire:target="closeEditModal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body p-4">
                        <div class="row g-4 align-items-stretch">
                            <!-- Left Pane: Editor Form & Placeholder Inserter -->
                            <div class="col-lg-7 d-flex flex-column">
                                <div class="card border-0 rounded-4 shadow-sm h-100 p-3 wa-modal-editor-card">
                                    <div class="row g-3 mb-3">
                                        <div class="col-md-7">
                                            <label class="form-label fw-bold text-dark small mb-1">Nama Template</label>
                                            <input type="text" wire:model="editName" class="form-control rounded-3" placeholder="Contoh: Pemberitahuan Pengajuan Diterima">
                                            @error('editName') <span class="text-danger small">{{ $message }}</span> @enderror
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label fw-bold text-dark small mb-1">Kategori Pesan</label>
                                            <x-custom.forms.select2
                                                model="editCategory"
                                                label="Kategori Pesan"
                                                :data="$categoryOptions"
                                                :allow-clear="false"
                                                :required="true"
                                                :is-live="false" />
                                            @error('editCategory') <span class="text-danger small">{{ $message }}</span> @enderror
                                        </div>
                                        <div class="col-md-7">
                                            <label class="form-label fw-bold text-dark small mb-1 d-flex align-items-center gap-1">
                                                <span>Kunci Event (Event Key)</span>
                                                <x-custom.tooltip-hint text="Kode penanda unik yang dipakai aplikasi untuk memanggil template ini saat kejadian tertentu terjadi (misal: pendaftaran akun baru)." />
                                            </label>
                                            <input type="text" wire:model="editEventKey" class="form-control rounded-3 font-monospace" placeholder="contoh: user_verification">
                                            @error('editEventKey') <span class="text-danger small">{{ $message }}</span> @enderror
                                            <small class="text-muted" style="font-size: 11px;">Format unik, gunakan huruf kecil dan garis bawah.</small>
                                        </div>
                                        <div class="col-md-5 d-flex align-items-center pt-3">
                                            <div class="form-check form-switch cursor-pointer">
                                                <input class="form-check-input" type="checkbox" id="modalStatus" wire:model.live="editIsEnabled">
                                                <label class="form-check-label small fw-bold text-success" for="modalStatus">Template Aktif</label>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label fw-bold text-dark small mb-1">Deskripsi Singkat</label>
                                            <input type="text" wire:model="editDescription" class="form-control rounded-3" placeholder="Deskripsi kapan pesan ini dikirim...">
                                            @error('editDescription') <span class="text-danger small">{{ $message }}</span> @enderror
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center gap-3 mb-2 p-2 wa-modal-subbox rounded-3">
                                        <div class="form-check form-check-inline cursor-pointer mb-0">
                                            <input class="form-check-input" type="checkbox" id="modalUseHeader" wire:model.live="editUseGlobalHeader">
                                            <label class="form-check-label small fw-semibold" for="modalUseHeader">Sematkan Kop Header Global</label>
                                        </div>
                                        <div class="form-check form-check-inline cursor-pointer mb-0">
                                            <input class="form-check-input" type="checkbox" id="modalUseFooter" wire:model.live="editUseGlobalFooter">
                                            <label class="form-check-label small fw-semibold" for="modalUseFooter">Sematkan Footer Bantuan Global</label>
                                        </div>
                                    </div>

                                    <!-- Textarea Pesan Format WhatsApp -->
                                    <div class="mb-3 flex-grow-1">
                                        <div class="d-flex align-items-center justify-content-between mb-1">
                                            <label class="form-label fw-bold text-dark small mb-0">
                                                Redaksi / Isi Pesan Template
                                            </label>
                                            <span class="text-muted small" style="font-size: 11px;">
                                                Mendukung: <code>*tebal*</code>, <code>_miring_</code>, <code>~coret~</code>
                                            </span>
                                        </div>
                                        <textarea id="waMessageTextarea" wire:model.live.debounce.250ms="editMessage" rows="7"
                                            class="form-control rounded-3 font-monospace small"
                                            placeholder="Tuliskan format pesan WhatsApp di sini... Gunakan placeholder di bawah untuk menyisipkan variabel dinamis."
                                            style="line-height: 1.55; resize: vertical;"></textarea>
                                        @error('editMessage') <span class="text-danger small">{{ $message }}</span> @enderror
                                    </div>

                                    <!-- 1-Click Interactive Placeholder Inserter -->
                                    <div class="p-3 rounded-3 wa-modal-subbox border border-light-subtle">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="fw-bold text-dark small d-inline-flex align-items-center gap-1" style="font-size: 11.5px;">
                                                <em class="icon ni ni-tags text-primary me-1"></em>
                                                <span>Variabel Dinamis (Klik untuk Sisipkan):</span>
                                                <x-custom.tooltip-hint text="Placeholder seperti {nama} adalah kode variabel yang akan diganti otomatis dengan data asli penerima (misal nama lengkap atau nomor referensi) saat pesan dikirim." />
                                            </span>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1.5" style="max-height: 110px; overflow-y: auto;">
                                            @foreach ($editAvailablePlaceholders as $ph)
                                                <button type="button" wire:click="insertPlaceholder('{{ $ph['placeholder'] }}')"
                                                    wire:loading.attr="disabled" wire:target="insertPlaceholder('{{ $ph['placeholder'] }}')"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-title="Klik untuk menyisipkan {{ $ph['placeholder'] }} — otomatis terisi {{ strtolower($ph['label']) }} (contoh: {{ $ph['example'] }})"
                                                    class="btn btn-xs wa-btn-placeholder border rounded-pill px-2.5 py-1 shadow-xs d-inline-flex align-items-center gap-1 hover-primary"
                                                    style="font-size: 11px;">
                                                    <span wire:loading.remove wire:target="insertPlaceholder('{{ $ph['placeholder'] }}')">
                                                        <code class="text-primary fw-bold">{{ $ph['placeholder'] }}</code>
                                                        <span class="text-muted d-none d-sm-inline" style="font-size: 10px;">{{ $ph['label'] }}</span>
                                                    </span>
                                                    <span wire:loading wire:target="insertPlaceholder('{{ $ph['placeholder'] }}')" style="display: none;">
                                                        <span class="spinner-border spinner-border-sm"></span>
                                                    </span>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Pane: Real-Time Phone Chat Simulator -->
                            <div class="col-lg-5 d-flex flex-column">
                                <div class="card border-0 rounded-4 shadow-sm h-100 p-3 wa-modal-simulator-card d-flex flex-column">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="fw-bold text-dark small">
                                            <em class="icon ni ni-mobile text-success me-1"></em> Pratinjau Tampilan WhatsApp
                                        </span>
                                        <span class="badge bg-success-dim text-success rounded-pill px-2 py-0.5 fw-semibold" style="font-size: 10px;">
                                            Live Render
                                        </span>
                                    </div>

                                    <div class="wa-phone-simulator rounded-4 overflow-hidden shadow border flex-grow-1 d-flex flex-column" style="background-color: #efeae2;">
                                        <!-- Phone Bar Header -->
                                        <div class="wa-chat-header p-2.5 text-white d-flex align-items-center gap-2" style="background-color: #075e54;">
                                            <div class="user-avatar xs rounded-circle bg-white text-success fw-bold">
                                                <em class="icon ni ni-chat-circle"></em>
                                            </div>
                                            <div class="flex-grow-1 overflow-hidden">
                                                <h6 class="text-white mb-0 text-truncate fw-bold" style="font-size: 12.5px;">{{ $settingAppName ?: 'Project Starter' }}</h6>
                                                <small class="text-white-50 d-block" style="font-size: 9.5px;">online • akun resmi sistem</small>
                                            </div>
                                        </div>

                                        <!-- Phone Bubble Body -->
                                        <div class="wa-chat-body p-3 flex-grow-1" style="background-color: #efeae2; background-image: radial-gradient(#d5ceb8 1px, transparent 1px); background-size: 16px 16px; overflow-y: auto;">
                                            <div class="wa-bubble bg-white rounded-3 p-3 shadow-sm position-relative" style="max-width: 95%; border-top-left-radius: 2px !important; font-size: 12.5px; line-height: 1.45; color: #111b21;">
                                                @if (empty($livePreview))
                                                    <div class="text-muted fst-italic py-3 text-center" style="font-size: 12px;">
                                                        Ketikkan redaksi pesan di samping untuk melihat pratinjau pesan di sini...
                                                    </div>
                                                @else
                                                    <div style="white-space: pre-line;">{!! nl2br(e($livePreview)) !!}</div>
                                                @endif
                                                <div class="text-end text-muted mt-1" style="font-size: 9.5px;">
                                                    {{ now()->format('H:i') }} <span style="color: #53bdeb;">✓✓</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer border-top px-4 py-3 wa-modal-footer">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4"
                            wire:click="closeEditModal"
                            wire:loading.attr="disabled" wire:target="closeEditModal">
                            <span wire:loading.remove wire:target="closeEditModal">Batal</span>
                            <span wire:loading wire:target="closeEditModal" style="display: none;">
                                <span class="spinner-border spinner-border-sm"></span>
                            </span>
                        </button>
                        <button type="button" class="btn btn-primary rounded-pill px-4 shadow-sm d-inline-flex align-items-center gap-1"
                            wire:click="saveTemplate"
                            wire:loading.attr="disabled" wire:target="saveTemplate">
                            <span wire:loading.remove wire:target="saveTemplate">
                                <em class="icon ni ni-check me-1"></em> Simpan Format Template
                            </span>
                            <span wire:loading wire:target="saveTemplate" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menyimpan...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- ═══════════════════════════════════════════════════════════════════ -->
    <!-- MODAL TEST / UJI COBA PENGIRIMAN PESAN                              -->
    <!-- ═══════════════════════════════════════════════════════════════════ -->
    @if ($showTestModal)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" style="background-color: rgba(15, 23, 42, 0.65); z-index: 1055; backdrop-filter: blur(4px);">
            <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 580px;">
                <div class="modal-content wa-modal-content rounded-4 border-0 shadow-lg overflow-hidden">
                    <div class="modal-header wa-card-header border-bottom px-4 py-3 align-items-center">
                        <h5 class="modal-title fw-bold mb-0 fs-5 text-dark">
                            <em class="icon ni ni-send-alt text-success me-2"></em>Uji Coba Pengiriman WhatsApp
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeTestModal" wire:loading.attr="disabled" wire:target="closeTestModal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="alert alert-info border-0 rounded-3 mb-3 small">
                            <em class="icon ni ni-info-fill me-1"></em>
                            Simulasi pesan akan dikompilasi bersama kop header, footer bantuan, dan data dummy pengujian.
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark small">Template Yang Diuji</label>
                            <input type="text" class="form-control rounded-3 wa-readonly-input" value="{{ $testTemplateName }}" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark small">Nomor WhatsApp Tujuan (Format: 628...)</label>
                            <input type="text" class="form-control rounded-3" wire:model="testTargetPhone" placeholder="Contoh: 6281234567890">
                            @error('testTargetPhone') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-bold text-dark small">Pratinjau Pesan yang Akan Dikirim:</label>
                            <div class="p-3 rounded-3 wa-message-snippet border font-monospace small" style="white-space: pre-line; max-height: 180px; overflow-y: auto; font-size: 11.5px; line-height: 1.5;">
                                {{ $testCompiledPreview }}
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top px-4 py-3 wa-modal-footer">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4"
                            wire:click="closeTestModal"
                            wire:loading.attr="disabled" wire:target="closeTestModal">
                            <span wire:loading.remove wire:target="closeTestModal">Batal</span>
                            <span wire:loading wire:target="closeTestModal" style="display: none;">
                                <span class="spinner-border spinner-border-sm"></span>
                            </span>
                        </button>
                        <button type="button" class="btn btn-success rounded-pill px-4 shadow-sm d-inline-flex align-items-center gap-1"
                            wire:click="sendTestMessage"
                            wire:loading.attr="disabled" wire:target="sendTestMessage">
                            <span wire:loading.remove wire:target="sendTestMessage">
                                <em class="icon ni ni-send me-1"></em> Kirim Pesan Uji Coba
                            </span>
                            <span wire:loading wire:target="sendTestMessage" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Mengirim...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <style>
        .wa-metric-card,
        .wa-surface-card,
        .wa-table-card,
        .wa-grid-card,
        .wa-modal-content,
        .wa-modal-editor-card,
        .wa-modal-simulator-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
        }
        .wa-card-header,
        .wa-view-switcher,
        .wa-modal-footer,
        .wa-modal-subbox,
        .wa-message-snippet,
        .wa-code-pill,
        .wa-readonly-input,
        .wa-master-switch-card,
        .wa-btn-placeholder,
        .wa-table-head,
        .wa-table-head th {
            background: #f8fafc;
            border-color: #e2e8f0;
        }
        .wa-view-btn {
            background: transparent;
            border-color: transparent;
        }
        .badge.wa-count-badge {
            --bs-badge-color: #334155;
            background-color: #f1f5f9 !important;
            color: #334155 !important;
        }
        .dark-mode .wa-metric-card,
        [data-theme="dark"] .wa-metric-card,
        [data-bs-theme="dark"] .wa-metric-card,
        html.dark-mode .wa-metric-card,
        body.dark-mode .wa-metric-card,
        .dark-mode .wa-surface-card,
        [data-theme="dark"] .wa-surface-card,
        [data-bs-theme="dark"] .wa-surface-card,
        html.dark-mode .wa-surface-card,
        body.dark-mode .wa-surface-card,
        .dark-mode .wa-table-card,
        [data-theme="dark"] .wa-table-card,
        [data-bs-theme="dark"] .wa-table-card,
        html.dark-mode .wa-table-card,
        body.dark-mode .wa-table-card,
        .dark-mode .wa-grid-card,
        [data-theme="dark"] .wa-grid-card,
        [data-bs-theme="dark"] .wa-grid-card,
        html.dark-mode .wa-grid-card,
        body.dark-mode .wa-grid-card,
        .dark-mode .wa-modal-content,
        [data-theme="dark"] .wa-modal-content,
        [data-bs-theme="dark"] .wa-modal-content,
        html.dark-mode .wa-modal-content,
        body.dark-mode .wa-modal-content,
        .dark-mode .wa-modal-editor-card,
        [data-theme="dark"] .wa-modal-editor-card,
        [data-bs-theme="dark"] .wa-modal-editor-card,
        html.dark-mode .wa-modal-editor-card,
        body.dark-mode .wa-modal-editor-card,
        .dark-mode .wa-modal-simulator-card,
        [data-theme="dark"] .wa-modal-simulator-card,
        [data-bs-theme="dark"] .wa-modal-simulator-card,
        html.dark-mode .wa-modal-simulator-card,
        body.dark-mode .wa-modal-simulator-card {
            background: #141c26 !important;
            border-color: #203247 !important;
            color: #cbd5e1 !important;
        }
        .dark-mode .wa-table-head,
        [data-theme="dark"] .wa-table-head,
        [data-bs-theme="dark"] .wa-table-head,
        html.dark-mode .wa-table-head,
        body.dark-mode .wa-table-head,
        .dark-mode .wa-table-head th,
        [data-theme="dark"] .wa-table-head th,
        [data-bs-theme="dark"] .wa-table-head th,
        html.dark-mode .wa-table-head th,
        body.dark-mode .wa-table-head th,
        .dark-mode .wa-view-switcher,
        [data-theme="dark"] .wa-view-switcher,
        [data-bs-theme="dark"] .wa-view-switcher,
        html.dark-mode .wa-view-switcher,
        body.dark-mode .wa-view-switcher,
        .dark-mode .wa-card-header,
        [data-theme="dark"] .wa-card-header,
        [data-bs-theme="dark"] .wa-card-header,
        html.dark-mode .wa-card-header,
        body.dark-mode .wa-card-header,
        .dark-mode .wa-modal-footer,
        [data-theme="dark"] .wa-modal-footer,
        [data-bs-theme="dark"] .wa-modal-footer,
        html.dark-mode .wa-modal-footer,
        body.dark-mode .wa-modal-footer,
        .dark-mode .wa-modal-subbox,
        [data-theme="dark"] .wa-modal-subbox,
        [data-bs-theme="dark"] .wa-modal-subbox,
        html.dark-mode .wa-modal-subbox,
        body.dark-mode .wa-modal-subbox,
        .dark-mode .wa-message-snippet,
        [data-theme="dark"] .wa-message-snippet,
        [data-bs-theme="dark"] .wa-message-snippet,
        html.dark-mode .wa-message-snippet,
        body.dark-mode .wa-message-snippet,
        .dark-mode .wa-code-pill,
        [data-theme="dark"] .wa-code-pill,
        [data-bs-theme="dark"] .wa-code-pill,
        html.dark-mode .wa-code-pill,
        body.dark-mode .wa-code-pill,
        .dark-mode .wa-readonly-input,
        [data-theme="dark"] .wa-readonly-input,
        [data-bs-theme="dark"] .wa-readonly-input,
        html.dark-mode .wa-readonly-input,
        body.dark-mode .wa-readonly-input,
        .dark-mode .wa-master-switch-card,
        [data-theme="dark"] .wa-master-switch-card,
        [data-bs-theme="dark"] .wa-master-switch-card,
        html.dark-mode .wa-master-switch-card,
        body.dark-mode .wa-master-switch-card,
        .dark-mode .wa-btn-placeholder,
        [data-theme="dark"] .wa-btn-placeholder,
        [data-bs-theme="dark"] .wa-btn-placeholder,
        html.dark-mode .wa-btn-placeholder,
        body.dark-mode .wa-btn-placeholder {
            background: #192534 !important;
            border-color: #2b3d52 !important;
            color: #e2e8f0 !important;
        }
        .dark-mode .badge.wa-count-badge,
        [data-theme="dark"] .badge.wa-count-badge,
        [data-bs-theme="dark"] .badge.wa-count-badge,
        html.dark-mode .badge.wa-count-badge,
        body.dark-mode .badge.wa-count-badge {
            --bs-badge-color: #cbd5e1;
            background-color: #1e293b !important;
            color: #cbd5e1 !important;
        }
        .dark-mode .wa-metric-card .text-dark,
        [data-theme="dark"] .wa-metric-card .text-dark,
        [data-bs-theme="dark"] .wa-metric-card .text-dark,
        html.dark-mode .wa-metric-card .text-dark,
        body.dark-mode .wa-metric-card .text-dark,
        .dark-mode .wa-surface-card .text-dark,
        [data-theme="dark"] .wa-surface-card .text-dark,
        [data-bs-theme="dark"] .wa-surface-card .text-dark,
        html.dark-mode .wa-surface-card .text-dark,
        body.dark-mode .wa-surface-card .text-dark,
        .dark-mode .wa-table-card .text-dark,
        [data-theme="dark"] .wa-table-card .text-dark,
        [data-bs-theme="dark"] .wa-table-card .text-dark,
        html.dark-mode .wa-table-card .text-dark,
        body.dark-mode .wa-table-card .text-dark,
        .dark-mode .wa-grid-card .text-dark,
        [data-theme="dark"] .wa-grid-card .text-dark,
        [data-bs-theme="dark"] .wa-grid-card .text-dark,
        html.dark-mode .wa-grid-card .text-dark,
        body.dark-mode .wa-grid-card .text-dark,
        .dark-mode .wa-modal-content .text-dark,
        [data-theme="dark"] .wa-modal-content .text-dark,
        [data-bs-theme="dark"] .wa-modal-content .text-dark,
        html.dark-mode .wa-modal-content .text-dark,
        body.dark-mode .wa-modal-content .text-dark,
        .dark-mode .nk-block-head .text-dark,
        [data-theme="dark"] .nk-block-head .text-dark,
        [data-bs-theme="dark"] .nk-block-head .text-dark,
        html.dark-mode .nk-block-head .text-dark,
        body.dark-mode .nk-block-head .text-dark {
            color: #f1f5f9 !important;
        }
    </style>

</div>
