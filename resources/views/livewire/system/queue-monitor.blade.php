<div class="container-fluid qm-scope" wire:init="loadDataInit" x-data="queueMonitorShell()">
    <div class="nk-content-inner">
        <div class="nk-content-body">

            <!-- Executive Header Block -->
            <x-custom.table.executive-header
                theme="cyan"
                title="Queue Monitor"
                :badge="'Driver: ' . strtoupper((string) ($metrics['driver'] ?? config('queue.default', 'sync')))"
                icon="ni-layers"
                tooltip="Pusat pemantauan antrean pekerjaan latar belakang (seperti kirim pesan, ekspor, atau sinkronisasi) dan pemulihan tugas yang gagal."
                description="Pemantauan beban antrean background jobs secara real-time, inspeksi payload teredaksi, dan pemulihan massal berbasis Scheduler Task V.1.0.">
                <x-slot:actions>
                    <x-custom.badge.live-status
                        :status="($metrics['has_high_backlog'] ?? false) ? 'danger' : (($metrics['failed_count'] ?? 0) > 0 ? 'warning' : 'success')"
                        :pulse="($metrics['failed_count'] ?? 0) > 0 || ($metrics['has_high_backlog'] ?? false)"
                        :label="($metrics['has_high_backlog'] ?? false) ? 'Backlog Tinggi' : (($metrics['failed_count'] ?? 0) > 0 ? number_format((int) $metrics['failed_count']) . ' Failed Jobs' : 'Antrean Sehat')" />

                    @if ($canManage)
                        <button type="button"
                            wire:click="triggerRetryAll"
                            wire:loading.attr="disabled"
                            wire:target="triggerRetryAll"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="Masukkan kembali seluruh tugas yang gagal ke antrean agar dicoba ulang oleh Queue Worker"
                            class="btn btn-sm btn-outline-light shadow-xs rounded-pill px-3 fw-semibold flex-shrink-0">
                            <span wire:loading.remove wire:target="triggerRetryAll">
                                <em class="icon ni ni-reload me-1"></em>Retry Semua
                            </span>
                            <span wire:loading wire:target="triggerRetryAll" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menyiapkan...
                            </span>
                        </button>
                    @endif
                </x-slot:actions>

                @if ($canManage)
                    <x-slot:moreActions>
                        <x-custom.table.header-more-item
                            icon="ni-trash"
                            label="Clear All Failed Jobs"
                            wire-click="triggerClearAll"
                            wire-target="triggerClearAll"
                            :danger="true" />
                    </x-slot:moreActions>
                @endif
            </x-custom.table.executive-header>

            @if (! $readyToLoad)
                <x-custom.shimmer.metric-cards :count="4" />
                <x-custom.shimmer.table :rows="6" :cols="5" :has-checkbox="$canManage" />
            @else
                <!-- Smart Live Control Bar -->
                <div class="qm-control-bar mb-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge qm-badge-soft rounded-pill px-2.5 py-1 fs-11px font-monospace d-inline-flex align-items-center gap-1">
                                <em class="icon ni ni-shield-check text-primary"></em>
                                <span>Failed Driver: {{ $metrics['failed_driver'] ?? 'database-uuids' }}</span>
                                <x-custom.tooltip-hint text="Tempat penyimpanan catatan tugas gagal (Failed Jobs) agar tidak hilang dan bisa dicoba ulang kapan saja." />
                            </span>

                            <span class="badge qm-badge-conn rounded-pill px-2.5 py-1 fs-11px d-inline-flex align-items-center gap-1">
                                <em class="icon ni ni-cpu"></em>
                                <span>Bulk Engine: Scheduler Task V.1.0</span>
                                <x-custom.tooltip-hint text="Aksi retry atau hapus massal dijalankan bertahap di latar belakang agar peramban Anda tidak macet." />
                            </span>

                            <span x-show="hasActiveSelection" x-cloak
                                class="badge bg-warning-dim text-warning rounded-pill px-2.5 py-1 fs-11px fw-semibold">
                                <em class="icon ni ni-pause-circle me-1"></em>
                                Auto-refresh dijeda saat seleksi aktif
                            </span>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="fs-11px text-muted font-monospace">
                                Diperbarui: <strong class="text-dark">{{ $lastRefreshedAt }}</strong>
                            </span>

                            <button type="button"
                                class="btn btn-xs rounded-pill px-2.5 fw-semibold"
                                :class="isPollingPaused ? 'btn-outline-warning' : 'btn-outline-success'"
                                @click="togglePause()"
                                title="Jeda atau lanjutkan pembaruan otomatis real-time">
                                <em class="icon ni me-1" :class="isPollingPaused ? 'ni-play-fill' : 'ni-pause-fill'"></em>
                                <span x-text="isPollingPaused ? 'Dijeda' : 'Live'"></span>
                            </button>

                            <div class="dropdown">
                                <button type="button"
                                    class="btn btn-xs btn-outline-secondary rounded-pill px-2.5 fw-semibold dropdown-toggle"
                                    data-bs-toggle="dropdown">
                                    <em class="icon ni ni-clock me-1"></em>
                                    <span x-text="pollIntervalSec === 0 ? 'Manual' : (pollIntervalSec >= 60 ? (pollIntervalSec / 60) + 'm' : pollIntervalSec + 's')"></span>
                                </button>
                                <div class="dropdown-menu dropdown-menu-end shadow-sm" style="border-radius: 12px;">
                                    <a href="#" class="dropdown-item" :class="pollIntervalSec === 0 ? 'active' : ''" @click.prevent="setPollInterval(0)">Mati (Manual)</a>
                                    <a href="#" class="dropdown-item" :class="pollIntervalSec === 10 ? 'active' : ''" @click.prevent="setPollInterval(10)">Setiap 10 Detik</a>
                                    <a href="#" class="dropdown-item" :class="pollIntervalSec === 30 ? 'active' : ''" @click.prevent="setPollInterval(30)">Setiap 30 Detik (Default)</a>
                                    <a href="#" class="dropdown-item" :class="pollIntervalSec === 60 ? 'active' : ''" @click.prevent="setPollInterval(60)">Setiap 60 Detik</a>
                                    <a href="#" class="dropdown-item" :class="pollIntervalSec === 300 ? 'active' : ''" @click.prevent="setPollInterval(300)">Setiap 5 Menit</a>
                                </div>
                            </div>

                            <button type="button"
                                wire:click="refreshNow"
                                wire:loading.attr="disabled"
                                wire:target="refreshNow"
                                class="btn btn-xs btn-primary rounded-pill px-3 fw-semibold">
                                <span wire:loading.remove wire:target="refreshNow">
                                    <em class="icon ni ni-reload me-1"></em>Refresh
                                </span>
                                <span wire:loading wire:target="refreshNow" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memuat...
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Backlog Alert if High -->
                @if ($metrics['has_high_backlog'])
                    <div class="qm-backlog-banner mb-4 d-flex align-items-start gap-3">
                        <em class="icon ni ni-alert-fill fs-22px flex-shrink-0 mt-0.5"></em>
                        <div>
                            <strong class="d-block fs-14px">Peringatan Backlog Antrean Tinggi!</strong>
                            <p class="mb-0 small opacity-90">
                                Terdapat penumpukan antrean (&gt; 1.000 jobs pending). Periksa status Queue Worker (Supervisor) atau kapasitas Redis agar pemrosesan tidak tertahan.
                            </p>
                        </div>
                    </div>
                @endif

                <!-- 4-Card Executive KPI Deck -->
                <div class="row g-3 mb-4">
                    <x-custom.cards.metric-card
                        title="Antrean Pending"
                        :value="(int) ($metrics['total_pending'] ?? 0)"
                        subtitle="Dalam antrean worker aktif"
                        theme="primary"
                        icon="ni-layers-fill" />

                    <x-custom.cards.metric-card
                        title="Failed Jobs"
                        :value="(int) ($metrics['failed_count'] ?? 0)"
                        :subtitle="($metrics['failed_count'] ?? 0) > 0 ? 'Memerlukan retry / pembersihan' : 'Semua antrean normal'"
                        :theme="($metrics['failed_count'] ?? 0) > 0 ? 'danger' : 'success'"
                        :icon="($metrics['failed_count'] ?? 0) > 0 ? 'ni-alert-circle' : 'ni-check-circle-fill'" />

                    <x-custom.cards.metric-card
                        title="Gagal 24 Jam"
                        :value="(int) ($metrics['failed_last_24h'] ?? 0)"
                        subtitle="Kegagalan terbaru hari ini"
                        :theme="($metrics['failed_last_24h'] ?? 0) > 0 ? 'warning' : 'info'"
                        icon="ni-clock-fill" />

                    <x-custom.cards.metric-card
                        title="Queue Terdampak"
                        :value="($metrics['affected_queues_count'] ?? 0) . ' / ' . count($metrics['queues'] ?? [])"
                        subtitle="Kanal dengan failed job aktif"
                        :theme="($metrics['affected_queues_count'] ?? 0) > 0 ? 'purple' : 'success'"
                        icon="ni-network" />
                </div>

                <!-- Scrollable Queue Channel Tabs Card -->
                <x-custom.tabs.scrollable-nav id="queueMonitorTabs" card-class="mb-4">
                    <x-custom.tabs.tab-pill
                        wire:key="qm-tab-all"
                        :active="$activeTab === 'all'"
                        icon="ni-grid-alt"
                        title="Semua Queue"
                        :count="(int) ($metrics['failed_count'] ?? 0)"
                        :theme="($metrics['failed_count'] ?? 0) > 0 ? 'rose' : 'cyan'"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Tampilkan seluruh tugas gagal dari semua jalur antrean"
                        wire:click="setQueueTab('all')"
                        wireTarget="setQueueTab('all')" />

                    @foreach ($metrics['queues'] as $qItem)
                        @php
                            $qName = (string) $qItem['name'];
                            $qFailed = (int) ($qItem['failed'] ?? 0);
                            $qPending = (int) ($qItem['size'] ?? 0);
                            $qTheme = $qFailed > 0 ? 'rose' : ($qPending > 0 ? 'amber' : 'emerald');
                            $qIconColor = $qFailed > 0 ? 'text-danger' : ($qPending > 0 ? 'text-warning' : 'text-success');
                        @endphp
                        <x-custom.tabs.tab-pill
                            wire:key="qm-tab-{{ $qName }}"
                            :active="$activeTab === $qName"
                            icon="ni-layers"
                            :icon-color="$qIconColor"
                            :title="$qName"
                            :chip="$qPending > 0 ? 'P:' . number_format($qPending) : null"
                            chip-theme="amber"
                            :count="$qFailed"
                            :theme="$qTheme"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="Saring tugas pada jalur antrean '{{ $qName }}' (Pending: {{ number_format($qPending) }}, Gagal: {{ number_format($qFailed) }})"
                            wire:click="setQueueTab('{{ $qName }}')"
                            wireTarget="setQueueTab('{{ $qName }}')" />
                    @endforeach
                </x-custom.tabs.scrollable-nav>

                <!-- Failed Jobs Table Workspace with Tab-Switch Loading Overlay -->
                <div class="position-relative" x-data="{ showFilters: @entangle('showFilters').live }">
                    <div wire:loading.delay.shortest wire:target="setQueueTab" class="table-micro-progress"></div>

                    <div wire:loading.block wire:target="setQueueTab" style="display: none;" class="qm-tab-loading-overlay">
                        <div class="qm-tab-loading-inner">
                            <div class="qm-tab-loading-card">
                                <span class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></span>
                                <span>Memuat daftar failed jobs...</span>
                            </div>
                        </div>
                    </div>

                    <div wire:loading.class="qm-tab-content-dimmed" wire:target="setQueueTab">
                        <x-custom.table.card loading-target="gotoPage, previousPage, nextPage, perPage, order, sortBy, textSearch, filter_queue, filter_connection, filter_period, setQueueTab, resetFilter, bulkButton, executeRetry, executeDelete, refreshNow">
                            <!-- Modular Toolbar -->
                            <x-custom.table.toolbar
                                :show-search="true"
                                search-model="textSearch"
                                search-placeholder="Cari pesan exception, class job, UUID, ID, atau queue..."
                                :show-filter="true"
                                filter-target="showFilters"
                                :filter-active-count="$this->getActiveFilterCount()"
                                :show-display="true"
                                :per-page="$perPage"
                                :show-options="$show"
                                :order="$order"
                                :show-order="true">
                                <x-slot:left>
                                    @if ($canManage)
                                        <div class="d-flex align-items-center gap-2 flex-wrap" x-data="userBulkSelect('selectBulkActionQueue')">
                                            <div class="bulk-select-wrap" style="min-width: 220px;" wire:ignore>
                                                <select id="selectBulkActionQueue" class="form-select js-select2"
                                                    data-search="off" data-placeholder="Pilih Aksi Massal..." wire:model="bulkAction"
                                                    data-csp-selectbox-id="selectBulkActionQueue" data-csp-selectbox-model="bulkAction" data-csp-selectbox-defer="false">
                                                    <option value="">Pilih Aksi Massal...</option>
                                                    @foreach ($this->bulkActionLabels() as $actKey => $actLabel)
                                                        <option value="{{ $actKey }}">{{ $actLabel }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <button type="button" class="btn btn-sm btn-primary rounded-3"
                                                @click.prevent="$confirmBulkAction($wire, 'Yakin ingin memproses failed job yang dipilih?')"
                                                wire:loading.attr="disabled"
                                                wire:target="bulkButton"
                                                :disabled="!bulkActionVal || {{ $this->hasBulkSelection($failedJobs->total()) ? 'false' : 'true' }}"
                                                :class="{ 'disabled': !bulkActionVal || {{ $this->hasBulkSelection($failedJobs->total()) ? 'false' : 'true' }} }">
                                                <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
                                                <span wire:loading wire:target="bulkButton" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                                </span>
                                            </button>

                                            @if ($selectAllMatching || ! empty($selected))
                                                <span class="badge qm-badge-selected rounded-pill px-3 py-1.5 fs-12px">
                                                    @if ($selectAllMatching)
                                                        {{ number_format(max(0, $failedJobs->total() - count($excludedIds ?? []))) }} Semua Cocok
                                                    @else
                                                        {{ number_format(count($selected)) }} Dipilih
                                                    @endif
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="badge qm-badge-soft rounded-pill px-3 py-1.5 fs-11px">
                                            <em class="icon ni ni-eye me-1"></em>Mode Pemantauan (Read-Only)
                                        </span>
                                    @endif
                                </x-slot:left>

                                <x-slot:right>
                                    @if ($hasAnyFilter)
                                        <button type="button"
                                            wire:click="resetFilter"
                                            wire:loading.attr="disabled"
                                            wire:target="resetFilter"
                                            class="btn btn-icon btn-trigger text-danger bg-danger-dim"
                                            title="Reset Semua Filter & Pencarian">
                                            <span wire:loading.remove wire:target="resetFilter">
                                                <em class="icon ni ni-reload fs-16px"></em>
                                            </span>
                                            <span wire:loading wire:target="resetFilter" style="display: none;">
                                                <span class="spinner-border spinner-border-sm text-danger" role="status" aria-hidden="true"></span>
                                            </span>
                                        </button>
                                    @endif
                                </x-slot:right>
                            </x-custom.table.toolbar>

                            <!-- Collapsible Modular Filter Panel (Select2 with Search) -->
                            @if ($showFilters)
                                <x-custom.table.filter-panel
                                    :filter-fields="$this->filterFields()"
                                    title="Filter Failed Jobs"
                                    icon="ni-filter-fill" />
                            @endif

                            <!-- Gmail-Style Selection Banner (Supports Select All Matching Across Pages) -->
                            <x-custom.table.selection-banner
                                :selected="$selected"
                                :select-all-matching="$selectAllMatching"
                                :excluded-ids="$excludedIds"
                                :total="$failedJobs->total()"
                                label="failed jobs" />

                            <!-- Responsive Failed Jobs Table -->
                            <div class="card-inner p-0 table-responsive nk-tb-scrollable table-min-height-card">
                                <table class="table table-hover align-middle mb-0" style="min-width: 900px;">
                                    <thead class="user-table-head">
                                        <tr>
                                            @if ($canManage)
                                                <th width="44" class="text-center ps-3">
                                                    <input type="checkbox"
                                                        wire:model.live="selectAll"
                                                        class="form-check-input"
                                                        id="checkAllQueue"
                                                        title="Pilih semua baris di halaman ini">
                                                </th>
                                            @endif
                                            <th width="260">
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    <a href="#" wire:click.prevent="sortBy('id')" class="d-inline-flex align-items-center gap-1 text-dark">
                                                        <em class="icon ni ni-code-working text-primary"></em>
                                                        <span>ID, UUID &amp; Job Class</span>
                                                        @if ($sortColumn === 'id')
                                                            <em class="icon ni ni-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} fs-12px text-primary"></em>
                                                        @endif
                                                    </a>
                                                    <x-custom.tooltip-hint text="Nomor urut, kode unik UUID, dan nama program latar belakang yang gagal diproses." />
                                                </div>
                                            </th>
                                            <th width="165">
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    <a href="#" wire:click.prevent="sortBy('queue')" class="d-inline-flex align-items-center gap-1 text-dark">
                                                        <em class="icon ni ni-layers text-info"></em>
                                                        <span>Queue &amp; Koneksi</span>
                                                        @if ($sortColumn === 'queue')
                                                            <em class="icon ni ni-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} fs-12px text-primary"></em>
                                                        @endif
                                                    </a>
                                                    <x-custom.tooltip-hint text="Nama jalur antrean prioritas dan driver penghubung (seperti Redis atau Database)." />
                                                </div>
                                            </th>
                                            <th width="175">
                                                <a href="#" wire:click.prevent="sortBy('failed_at')" class="d-inline-flex align-items-center gap-1 text-dark">
                                                    <em class="icon ni ni-clock text-warning"></em>
                                                    <span>Waktu Kegagalan</span>
                                                    @if ($sortColumn === 'failed_at')
                                                        <em class="icon ni ni-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} fs-12px text-primary"></em>
                                                    @endif
                                                </a>
                                            </th>
                                            <th>
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    <em class="icon ni ni-alert-circle text-danger"></em>
                                                    <span>Exception &amp; Stack Trace</span>
                                                    <x-custom.tooltip-hint text="Ringkasan pesan error teknis beserta jejak baris kode penyebab gagalnya tugas (data rahasia disamarkan otomatis)." />
                                                </div>
                                            </th>
                                            @if ($canManage)
                                                <th width="125" class="text-center pe-4">
                                                    <em class="icon ni ni-spark text-warning me-1"></em>Aksi
                                                </th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php
                                            $selectedMap = array_flip(array_map('strval', (array) $selected));
                                        @endphp

                                        @forelse ($failedJobs as $job)
                                            @php
                                                $jobIdStr = (string) $job->id;
                                                $isSelected = ($selectAllMatching && ! in_array($jobIdStr, $excludedIds ?? [], true)) || isset($selectedMap[$jobIdStr]);
                                                $meta = $jobMetaMap[$jobIdStr] ?? [
                                                    'job_class' => 'Unknown Job',
                                                    'job_short_name' => 'Unknown Job',
                                                    'exception_class' => 'Exception',
                                                    'exception_summary' => 'Unknown Error',
                                                ];
                                                $shortUuid = ! empty($job->uuid)
                                                    ? \Illuminate\Support\Str::limit((string) $job->uuid, 8, '…')
                                                    : null;
                                                $failedCarbon = \Carbon\Carbon::parse($job->failed_at);
                                            @endphp
                                            <tr class="user-row-item {{ $isSelected ? 'is-selected' : '' }}" wire:key="failed-job-{{ $jobIdStr }}">
                                                @if ($canManage)
                                                    <td class="text-center ps-3">
                                                        <input type="checkbox"
                                                            wire:model.live="selected"
                                                            value="{{ $jobIdStr }}"
                                                            id="chkQueueJob-{{ $jobIdStr }}"
                                                            class="form-check-input">
                                                    </td>
                                                @endif
                                                <td>
                                                    <div class="d-flex align-items-center gap-2.5">
                                                        <div class="qm-job-avatar">
                                                            <em class="icon ni ni-alert-fill"></em>
                                                        </div>
                                                        <div class="min-w-0">
                                                            <div class="fw-bold text-dark fs-13px text-truncate" style="max-width: 195px;" title="{{ $meta['job_class'] }}">
                                                                {{ $meta['job_short_name'] }}
                                                            </div>
                                                            <div class="d-flex align-items-center gap-1.5 flex-wrap mt-1">
                                                                <span class="badge qm-badge-soft rounded-pill px-2 py-0.5 font-monospace fs-10px">
                                                                    #{{ $jobIdStr }}
                                                                </span>
                                                                @if ($shortUuid)
                                                                    <span class="qm-uuid-chip" title="{{ $job->uuid }}">
                                                                        <span>{{ $shortUuid }}</span>
                                                                        <button type="button"
                                                                            class="qm-copy-btn"
                                                                            @click.prevent="qmCopyText($el, {{ json_encode((string) $job->uuid) }})"
                                                                            title="Salin UUID Job">
                                                                            <em class="icon ni ni-copy fs-11px"></em>
                                                                        </button>
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="d-flex flex-column align-items-start gap-1">
                                                        <span class="badge qm-badge-queue rounded-pill px-2.5 py-0.5 font-monospace fs-11px">
                                                            <em class="icon ni ni-layers me-1"></em>{{ $job->queue }}
                                                        </span>
                                                        <span class="badge qm-badge-conn rounded-pill px-2 py-0.5 font-monospace fs-10px">
                                                            {{ $job->connection }}
                                                        </span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="text-dark fw-semibold fs-12px">
                                                        {{ $failedCarbon->format('d M Y') }}
                                                    </div>
                                                    <div class="text-muted fs-11px font-monospace mt-0.5">
                                                        <em class="icon ni ni-clock me-1"></em>{{ $failedCarbon->format('H:i:s') }}
                                                    </div>
                                                    <div class="text-soft fs-10px mt-0.5">
                                                        {{ $failedCarbon->diffForHumans() }}
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="qm-exception-box">
                                                        <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-1">
                                                            <span class="badge qm-badge-exc rounded-pill px-2 py-0.5 font-monospace fs-10px">
                                                                {{ $meta['exception_class'] }}
                                                            </span>
                                                            <button type="button"
                                                                class="btn btn-xs btn-outline-primary rounded-pill px-2.5 fw-semibold"
                                                                wire:click="viewException('{{ $jobIdStr }}')"
                                                                wire:loading.attr="disabled"
                                                                wire:target="viewException('{{ $jobIdStr }}')"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Buka rincian lengkap penyebab error dan isi parameter tugas (sudah disensor dari data sensitif)">
                                                                <span wire:loading.remove wire:target="viewException('{{ $jobIdStr }}')">
                                                                    <em class="icon ni ni-eye me-1"></em>Inspeksi Trace &amp; Payload
                                                                </span>
                                                                <span wire:loading wire:target="viewException('{{ $jobIdStr }}')" style="display: none;">
                                                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Membuka...
                                                                </span>
                                                            </button>
                                                        </div>
                                                        <div class="text-danger fw-semibold fs-12px font-monospace text-break">
                                                            {{ $meta['exception_summary'] }}
                                                        </div>
                                                    </div>
                                                </td>
                                                @if ($canManage)
                                                    <td class="text-center pe-4">
                                                        <div class="d-inline-flex align-items-center justify-content-center gap-1.5">
                                                            <button type="button"
                                                                wire:click.prevent="triggerRetry('{{ $jobIdStr }}')"
                                                                wire:loading.attr="disabled"
                                                                wire:target="triggerRetry('{{ $jobIdStr }}')"
                                                                class="qm-action-btn is-retry"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Masukkan kembali tugas ini ke antrean untuk dicoba ulang"
                                                                title="Coba Ulang Job Ini">
                                                                <span wire:loading.remove wire:target="triggerRetry('{{ $jobIdStr }}')">
                                                                    <em class="icon ni ni-reload fs-14px"></em>
                                                                </span>
                                                                <span wire:loading wire:target="triggerRetry('{{ $jobIdStr }}')" style="display: none;">
                                                                    <span class="spinner-border spinner-border-sm" style="width: 13px; height: 13px;" role="status" aria-hidden="true"></span>
                                                                </span>
                                                            </button>

                                                            <button type="button"
                                                                wire:click.prevent="triggerDelete('{{ $jobIdStr }}')"
                                                                wire:loading.attr="disabled"
                                                                wire:target="triggerDelete('{{ $jobIdStr }}')"
                                                                class="qm-action-btn is-delete"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Hapus permanen catatan tugas gagal ini dari daftar"
                                                                title="Hapus Permanen Job Ini">
                                                                <span wire:loading.remove wire:target="triggerDelete('{{ $jobIdStr }}')">
                                                                    <em class="icon ni ni-trash fs-14px"></em>
                                                                </span>
                                                                <span wire:loading wire:target="triggerDelete('{{ $jobIdStr }}')" style="display: none;">
                                                                    <span class="spinner-border spinner-border-sm" style="width: 13px; height: 13px;" role="status" aria-hidden="true"></span>
                                                                </span>
                                                            </button>
                                                        </div>
                                                    </td>
                                                @endif
                                            </tr>
                                        @empty
                                            <x-custom.table.empty-state
                                                :colspan="$canManage ? 6 : 5"
                                                icon="ni-check-circle"
                                                title="Semua Antrean Berjalan Normal"
                                                :description="$hasAnyFilter ? 'Tidak ada failed job yang cocok dengan filter atau pencarian Anda saat ini.' : 'Tidak ada antrean background jobs yang berstatus gagal saat ini.'">
                                                @if ($hasAnyFilter)
                                                    <button type="button"
                                                        wire:click="resetFilter"
                                                        wire:loading.attr="disabled"
                                                        wire:target="resetFilter"
                                                        class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                                                        <span wire:loading.remove wire:target="resetFilter">
                                                            <em class="icon ni ni-reload me-1"></em>Reset Filter &amp; Pencarian
                                                        </span>
                                                        <span wire:loading wire:target="resetFilter" style="display: none;">
                                                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Mereset...
                                                        </span>
                                                    </button>
                                                @endif
                                            </x-custom.table.empty-state>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <!-- Canonical Custom Table Pagination -->
                            <x-custom.table.pagination :paginator="$failedJobs" />
                        </x-custom.table.card>
                    </div>
                </div>
            @endif

        </div>
    </div>

    <!-- Exception & Payload Inspector Modal -->
    <div class="modal fade" id="exceptionModal" tabindex="-1" aria-hidden="true" wire:ignore.self
        x-data="queueExceptionModal"
        @open-exception-modal-view.window="openExceptionModal"
        @close-exception-modal-view.window="closeExceptionModal">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
            <div class="modal-content shadow-lg border-0 rounded-4 overflow-hidden">
                <div class="modal-header bg-dark text-white py-3 border-0">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <em class="icon ni ni-terminal text-danger fs-18px flex-shrink-0"></em>
                        <h5 class="modal-title fs-15px fw-bold text-white mb-0 text-truncate">
                            Inspektor Failed Job
                            @if ($activeJobId)
                                <span class="font-monospace text-warning ms-1">#{{ $activeJobId }}</span>
                            @endif
                        </h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                @if ($activeJobDetail)
                    <div class="qm-modal-meta-strip">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="fw-bold text-dark fs-13px font-monospace">{{ $activeJobDetail['job_class'] }}</span>
                                <span class="badge qm-badge-queue rounded-pill px-2.5 py-0.5 font-monospace fs-11px">{{ $activeJobDetail['queue'] }}</span>
                                <span class="badge qm-badge-conn rounded-pill px-2.5 py-0.5 font-monospace fs-11px">{{ $activeJobDetail['connection'] }}</span>
                                @if (! empty($activeJobDetail['uuid']))
                                    <span class="qm-uuid-chip">
                                        <span>{{ $activeJobDetail['uuid'] }}</span>
                                        <button type="button" class="qm-copy-btn" @click.prevent="qmCopyText($el, {{ json_encode((string) $activeJobDetail['uuid']) }})" title="Salin UUID">
                                            <em class="icon ni ni-copy fs-11px"></em>
                                        </button>
                                    </span>
                                @endif
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2 fs-11px text-muted font-monospace">
                                @if ($activeJobDetail['attempts'] !== null)
                                    <span class="badge qm-badge-soft rounded-pill px-2 py-0.5">Attempts: {{ $activeJobDetail['attempts'] }}</span>
                                @endif
                                @if ($activeJobDetail['max_tries'] !== null)
                                    <span class="badge qm-badge-soft rounded-pill px-2 py-0.5">MaxTries: {{ $activeJobDetail['max_tries'] }}</span>
                                @endif
                                <span>Gagal: {{ $activeJobDetail['failed_at'] }}</span>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="qm-modal-tab-bar d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <button type="button"
                            class="qm-modal-tab-btn"
                            :class="activeModalTab === 'trace' ? 'active' : ''"
                            @click="activeModalTab = 'trace'">
                            <em class="icon ni ni-alert-circle"></em>
                            <span>Stack Trace</span>
                        </button>
                        <button type="button"
                            class="qm-modal-tab-btn"
                            :class="activeModalTab === 'payload' ? 'active' : ''"
                            @click="activeModalTab = 'payload'">
                            <em class="icon ni ni-code"></em>
                            <span>Payload JSON (Teredaksi)</span>
                        </button>
                    </div>

                    <div>
                        <button type="button"
                            x-show="activeModalTab === 'trace'"
                            @click.prevent="qmCopyText($el, $refs.traceCode ? $refs.traceCode.textContent : '')"
                            class="btn btn-xs btn-outline-secondary rounded-pill px-2.5 fw-semibold">
                            <em class="icon ni ni-copy me-1"></em>Salin Trace
                        </button>
                        <button type="button"
                            x-show="activeModalTab === 'payload'"
                            x-cloak
                            @click.prevent="qmCopyText($el, $refs.payloadCode ? $refs.payloadCode.textContent : '')"
                            class="btn btn-xs btn-outline-secondary rounded-pill px-2.5 fw-semibold">
                            <em class="icon ni ni-copy me-1"></em>Salin Payload
                        </button>
                    </div>
                </div>

                <div class="modal-body p-0">
                    <pre x-ref="traceCode" x-show="activeModalTab === 'trace'" class="qm-modal-code">{{ $activeException ?? 'Memuat data stack trace...' }}</pre>
                    <pre x-ref="payloadCode" x-show="activeModalTab === 'payload'" x-cloak class="qm-modal-code">{{ $activeJobDetail['payload_pretty'] ?? '{}' }}</pre>
                </div>

                <div class="modal-footer qm-modal-footer py-2.5 d-flex align-items-center justify-content-between flex-wrap gap-2">
                    @if ($canManage && $activeJobId)
                        <div class="d-flex align-items-center gap-2">
                            <button type="button"
                                wire:click.prevent="triggerRetry('{{ $activeJobId }}')"
                                wire:loading.attr="disabled"
                                wire:target="triggerRetry('{{ $activeJobId }}')"
                                class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold">
                                <span wire:loading.remove wire:target="triggerRetry('{{ $activeJobId }}')">
                                    <em class="icon ni ni-reload me-1"></em>Retry Job Ini
                                </span>
                                <span wire:loading wire:target="triggerRetry('{{ $activeJobId }}')" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                </span>
                            </button>

                            <button type="button"
                                wire:click.prevent="triggerDelete('{{ $activeJobId }}')"
                                wire:loading.attr="disabled"
                                wire:target="triggerDelete('{{ $activeJobId }}')"
                                class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold">
                                <span wire:loading.remove wire:target="triggerDelete('{{ $activeJobId }}')">
                                    <em class="icon ni ni-trash me-1"></em>Hapus Permanen
                                </span>
                                <span wire:loading wire:target="triggerDelete('{{ $activeJobId }}')" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menghapus...
                                </span>
                            </button>
                        </div>
                    @else
                        <div></div>
                    @endif

                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold" data-bs-dismiss="modal">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Mandatory Scheduler Task V.1.0 Progress Overlay -->
    <x-custom.job-progress-overlay />
</div>
