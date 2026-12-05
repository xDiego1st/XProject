<div @if (! $readyToLoad) wire:init="loadDataInit" @endif>
    <div class="nk-content-body">
        <x-custom.table.executive-header
            theme="cyan"
            title="Visitor & Device Center"
            badge="ANALYTICS"
            icon="ni-activity-round"
            tooltip="Pusat pemantauan statistik kunjungan halaman serta inventaris perangkat pengguna yang sedang masuk (login) saat ini."
            description="Pemantauan trafik pengunjung asinkron & sesi perangkat aktif secara efisien">
            <x-slot:actions>
                <x-custom.table.header-action-button
                    icon="ni-reload"
                    label="Refresh Rekap"
                    loading-label="Memuat..."
                    tooltip="Hitung ulang angka ringkasan pengunjung dan sesi aktif terbaru"
                    variant="primary"
                    wire-click="refreshSummaryStats"
                    wire-target="refreshSummaryStats" />
            </x-slot:actions>

            @if ($canManageVisitors)
                <x-slot:moreActions>
                    <x-custom.table.header-more-item
                        icon="ni-trash"
                        label="Bersihkan Log Traffic"
                        loading-label="Membersihkan..."
                        wire-click="triggerClearLogs"
                        wire-target="triggerClearLogs"
                        :danger="true" />
                </x-slot:moreActions>
            @endif
        </x-custom.table.executive-header>

        @if (! $readyToLoad)
            <x-custom.shimmer.metric-cards :count="4" />
        @else
            <div class="mb-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 pb-1">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <x-custom.badge.live-status status="info" :dot="true" :pulse="false" label="Snapshot Non-Realtime" />
                        <x-custom.tooltip-hint text="Rekap kunjungan diproses di latar belakang secara berkala agar kecepatan buka halaman bagi pengunjung tetap ringan." />
                        <span class="fs-8 text-soft">
                            Kompilasi terakhir: <strong>{{ $summary['updated_at'] ?? '-' }}</strong>
                        </span>
                    </div>
                </div>

                <div class="row g-3">
                    <x-custom.cards.metric-card
                        title="Total Visitors"
                        :value="(int) ($summary['total_visits'] ?? 0)"
                        subtitle="Trafik tercatat asinkron"
                        theme="primary"
                        icon="ni-users" />

                    <x-custom.cards.metric-card
                        title="Unique Visitors"
                        :value="(int) ($summary['unique_visitors'] ?? 0)"
                        subtitle="Berdasarkan IP unik"
                        theme="info"
                        icon="ni-user-check" />

                    <x-custom.cards.metric-card
                        title="Traffic Hari Ini"
                        :value="(int) ($summary['today_visits'] ?? 0)"
                        subtitle="Kunjungan sejak 00:00"
                        theme="warning"
                        icon="ni-clock" />

                    <x-custom.cards.metric-card
                        title="Active Sessions"
                        :value="(int) ($summary['active_sessions'] ?? 0)"
                        subtitle="Sesi aktif 2 jam terakhir"
                        theme="success"
                        icon="ni-monitor" />
                </div>
            </div>
        @endif

        <div class="nk-block">
            <x-custom.tabs.scrollable-nav id="visitorDeviceTabs" card-class="mb-3">
                <x-custom.tabs.tab-pill
                    :active="$activeTab === 'traffic'"
                    icon="ni-activity-round"
                    title="Traffic Analytics"
                    :count="(int) ($summary['total_visits'] ?? 0)"
                    theme="cyan"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Daftar riwayat kunjungan halaman berdasarkan alamat IP, peramban, dan waktu akses"
                    wire:click="changeTab('traffic')"
                    wireTarget="changeTab('traffic')" />
                <x-custom.tabs.tab-pill
                    :active="$activeTab === 'devices'"
                    icon="ni-monitor"
                    icon-color="text-success"
                    title="Active Devices (Sessions)"
                    :count="(int) ($summary['active_sessions'] ?? 0)"
                    theme="emerald"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Daftar perangkat yang sedang login aktif beserta kendali pengeluaran paksa (Force Logout)"
                    wire:click="changeTab('devices')"
                    wireTarget="changeTab('devices')" />
            </x-custom.tabs.scrollable-nav>

            <div class="position-relative">
                <div wire:loading.delay.shortest wire:target="changeTab" style="display: none;" class="table-micro-progress"></div>

                @if ($activeTab === 'traffic')
                    <div wire:key="subcomp-traffic-block">
                        @livewire('system.visitor-management.visitor-list')
                    </div>
                @endif

                @if ($activeTab === 'devices')
                    <div wire:key="subcomp-devices-block">
                        @livewire('system.device-management.device-list')
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
