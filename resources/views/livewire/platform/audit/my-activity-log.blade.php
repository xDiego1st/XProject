<div class="container-fluid" wire:init="loadDataInit" x-data="{ showFilters: @entangle('showFilters') }">
    <div class="nk-content-inner">
        <div class="nk-content-body">
            <x-custom.table.executive-header
                theme="amber"
                statusLabel="Jejak Pribadi"
                title="Aktivitas Akun Saya"
                badge="Personal Audit Log"
                icon="ni-user-check"
                tooltip="Daftar riwayat seluruh tindakan yang pernah dilakukan melalui akun Anda sendiri, mulai dari waktu masuk (login) hingga perubahan data."
                description="Riwayat aktivitas, sesi masuk, dan perubahan data yang dilakukan oleh akun Anda sendiri.">
                <x-slot:actions>
                    <x-custom.table.header-action-button
                        icon="ni-reload"
                        label="Muat Ulang"
                        tooltip="Segarkan tabel untuk memuat catatan aktivitas terbaru dari akun Anda"
                        loadingLabel="Memuat..."
                        variant="outline-secondary"
                        wireClick="$refresh"
                        wireTarget="$refresh" />
                </x-slot:actions>
            </x-custom.table.executive-header>

            @if (! $readyToLoad)
                <x-custom.shimmer.metric-cards :count="2" col="col-6 col-md-6" />
            @else
                <div class="row g-3 mb-4">
                    <x-custom.cards.metric-card
                        title="Total Aktivitas Saya"
                        :value="$totalCount"
                        subtitle="Terkunci ke Akun Anda"
                        tooltip="Jumlah seluruh catatan aktivitas akun Anda yang tersimpan sejak akun digunakan."
                        theme="primary"
                        icon="ni-history"
                        col="col-6 col-md-6" />
                    <x-custom.cards.metric-card
                        title="Aktivitas Hari Ini"
                        :value="$todayCount"
                        subtitle="{{ now()->translatedFormat('d F Y') }}"
                        tooltip="Banyaknya tindakan dan aktivitas yang dilakukan menggunakan akun Anda sepanjang hari ini."
                        theme="success"
                        icon="ni-activity"
                        col="col-6 col-md-6" />
                </div>
            @endif

            @php
                $streamMeta = [
                    'ALL' => [
                        'label' => 'Semua Aktivitas',
                        'icon' => 'ni-grid-alt',
                        'theme' => 'primary',
                        'tip' => 'Tampilkan gabungan seluruh riwayat aktivitas akun Anda tanpa terkecuali',
                    ],
                    'AUTH' => [
                        'label' => 'Login & Auth',
                        'icon' => 'ni-signin',
                        'theme' => 'indigo',
                        'tip' => 'Catatan kapan Anda masuk (login), keluar (logout), atau melakukan verifikasi identitas',
                    ],
                    'USER_ACTIVITY' => [
                        'label' => 'Aktivitas Bisnis',
                        'icon' => 'ni-user-check',
                        'theme' => 'primary',
                        'tip' => 'Catatan tindakan operasional sehari-hari saat Anda menggunakan menu aplikasi',
                    ],
                    'DATA_DIFF' => [
                        'label' => 'Perubahan Data',
                        'icon' => 'ni-db',
                        'theme' => 'emerald',
                        'tip' => 'Catatan saat Anda menambah, memperbarui, atau menghapus suatu data',
                    ],
                    'SECURITY' => [
                        'label' => 'Keamanan',
                        'icon' => 'ni-shield-check',
                        'theme' => 'amber',
                        'tip' => 'Catatan penting terkait keamanan akun, seperti perubahan sandi atau pengaturan 2FA',
                    ],
                ];
            @endphp

            <x-custom.tabs.scrollable-nav>
                @foreach ($streams as $streamKey)
                    @php
                        $meta = $streamMeta[$streamKey] ?? [
                            'label' => $streamKey,
                            'icon' => 'ni-dot',
                            'theme' => 'primary',
                            'tip' => 'Tampilkan catatan aktivitas kategori ' . $streamKey,
                        ];
                    @endphp
                    <x-custom.tabs.tab-pill
                        :active="$activeStream === $streamKey"
                        :icon="$meta['icon']"
                        :title="$meta['label']"
                        :theme="$meta['theme']"
                        wire:click="switchStream('{{ $streamKey }}')"
                        wireTarget="switchStream('{{ $streamKey }}')"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        :data-bs-title="$meta['tip']" />
                @endforeach
            </x-custom.tabs.scrollable-nav>

            <x-custom.table.card :ready="$readyToLoad" :shimmerCols="5">
                <div wire:loading.delay.shortest wire:target="switchStream" style="display: none;" class="table-micro-progress"></div>

                <x-custom.table.toolbar
                    searchModel="textSearch"
                    searchPlaceholder="Cari aktivitas, modul, atau alamat IP..."
                    :filterActiveCount="$this->getActiveFilterCount()"
                    :perPage="$perPage"
                    :showOptions="$show"
                    :order="$order">
                    <x-slot:left>
                        <span class="badge badge-soft-indigo rounded-pill px-2.5 py-1 fw-semibold"
                            data-bs-toggle="tooltip"
                            data-bs-placement="top"
                            data-bs-title="Kategori jenis aktivitas yang sedang ditampilkan pada tabel saat ini">
                            Stream: {{ $activeStream }}
                        </span>
                    </x-slot:left>
                </x-custom.table.toolbar>

                <div x-show="showFilters" style="display: none;" x-transition>
                    <x-custom.table.filter-panel
                        :filterFields="$this->filterFields()"
                        title="Filter Aktivitas Saya"
                        icon="ni-filter-fill" />
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="audit-table-head user-table-head text-muted small text-uppercase fw-bold border-bottom">
                            <tr>
                                <th style="width: 175px;">Waktu</th>
                                <th style="width: 140px;">
                                    <span class="d-inline-flex align-items-center gap-1">
                                        <span>Stream</span>
                                        <x-custom.tooltip-hint text="Kelompok kategori aktivitas, misalnya proses masuk (AUTH), perubahan data, atau keamanan." />
                                    </span>
                                </th>
                                <th>
                                    <span class="d-inline-flex align-items-center gap-1">
                                        <span>Aksi &amp; Objek</span>
                                        <x-custom.tooltip-hint text="Nama tindakan yang Anda lakukan beserta bagian atau data yang terkait." />
                                    </span>
                                </th>
                                <th style="width: 160px;">
                                    <span class="d-inline-flex align-items-center gap-1">
                                        <span>Alamat IP</span>
                                        <x-custom.tooltip-hint text="Alamat jaringan internet perangkat yang Anda gunakan sewaktu aktivitas tersebut berlangsung." />
                                    </span>
                                </th>
                                <th class="text-end" style="width: 80px;">Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($data as $log)
                                <tr class="user-row-item" wire:key="my-act-{{ $log->id }}">
                                    <td>
                                        <div class="fw-semibold text-dark fs-13px">{{ $log->occurred_at?->format('d M Y') ?? '-' }}</div>
                                        <div class="text-muted small"><em class="icon ni ni-clock me-1"></em>{{ $log->occurred_at?->format('H:i:s') ?? '-' }}</div>
                                    </td>
                                    <td>
                                        <x-custom.badge.live-status
                                            theme="light"
                                            size="xs"
                                            :dot="false"
                                            status="indigo"
                                            :label="$log->stream" />
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark font-monospace fs-12px">{{ $log->action }}</div>
                                        @if ($log->subject_label || $log->module)
                                            <div class="text-muted fs-11px">{{ $log->subject_label ?? $log->module }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge audit-pill-badge font-monospace border fs-11px">
                                            {{ $log->ip_address ?: '-' }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <button type="button"
                                            wire:click.prevent="viewDetail({{ $log->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="viewDetail({{ $log->id }})"
                                            class="btn btn-sm btn-icon user-action-btn border shadow-sm"
                                            data-bs-toggle="tooltip"
                                            data-bs-placement="left"
                                            data-bs-title="Buka rincian lengkap catatan aktivitas ini beserta informasi teknisnya"
                                            aria-label="Lihat Rincian Aktivitas">
                                            <span wire:loading.remove wire:target="viewDetail({{ $log->id }})">
                                                <em class="icon ni ni-eye"></em>
                                            </span>
                                            <span wire:loading wire:target="viewDetail({{ $log->id }})" style="display: none;">
                                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                            </span>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <x-custom.table.empty-state
                                    colspan="5"
                                    icon="ni-user-check"
                                    title="Belum Ada Aktivitas Tercatat"
                                    description="Aktivitas Anda pada sistem akan muncul di sini." />
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-custom.table.pagination :paginator="$data" />
            </x-custom.table.card>
        </div>
    </div>

    @if ($showDetailModal && $selectedLog)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.68); z-index: 1055; backdrop-filter: blur(4px);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content shadow-lg border-0 rounded-4">
                    <div class="modal-header audit-modal-header border-bottom px-4 py-3">
                        <div>
                            <h5 class="modal-title fw-bold mb-0">Detail Aktivitas #{{ $selectedLog->id }}</h5>
                            <span class="text-muted fs-12px">{{ $selectedLog->occurred_at?->format('d M Y, H:i:s') ?? '-' }}</span>
                        </div>
                        <button type="button"
                            class="btn-close"
                            wire:click.prevent="closeDetailModal"
                            data-bs-toggle="tooltip"
                            data-bs-placement="left"
                            data-bs-title="Tutup jendela rincian aktivitas"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4 audit-modal-body">
                        <div class="card card-bordered audit-modal-card rounded-3 mb-3">
                            <div class="card-inner p-3 fs-13px">
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <span class="text-muted fs-11px d-block">Stream / Modul</span>
                                        <strong>{{ $selectedLog->stream }} / {{ $selectedLog->module }}</strong>
                                    </div>
                                    <div class="col-md-6">
                                        <span class="text-muted fs-11px d-block">Aksi</span>
                                        <code>{{ $selectedLog->action }}</code>
                                    </div>
                                    <div class="col-md-6">
                                        <span class="text-muted fs-11px d-block">Alamat IP</span>
                                        <span class="font-monospace">{{ $selectedLog->ip_address ?: '-' }}</span>
                                    </div>
                                    <div class="col-md-6">
                                        <span class="text-muted fs-11px d-inline-flex align-items-center gap-1">
                                            <span>Correlation ID</span>
                                            <x-custom.tooltip-hint text="Kode unik pelacakan untuk menghubungkan beberapa proses yang berjalan bersamaan dalam satu permintaan." />
                                        </span>
                                        <div class="font-monospace text-break">{{ $selectedLog->correlation_id ?: '-' }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if (! empty($selectedLog->metadata))
                            <h6 class="fw-bold fs-13px mb-2 d-inline-flex align-items-center gap-1">
                                <span>Metadata</span>
                                <x-custom.tooltip-hint text="Rincian data tambahan yang dicatat sistem saat aktivitas ini berlangsung." />
                            </h6>
                            <pre class="bg-dark text-white p-3 rounded-3 fs-12px mb-0" style="max-height: 240px; overflow-y: auto;"><code>{{ json_encode($selectedLog->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</code></pre>
                        @endif
                    </div>
                    <div class="modal-footer audit-modal-footer border-top px-4 py-2.5">
                        <button type="button"
                            class="btn btn-outline-secondary btn-sm rounded-pill px-4"
                            wire:click.prevent="closeDetailModal"
                            wire:loading.attr="disabled"
                            wire:target="closeDetailModal"
                            data-bs-toggle="tooltip"
                            data-bs-placement="top"
                            data-bs-title="Tutup jendela detail aktivitas ini">
                            <span wire:loading.remove wire:target="closeDetailModal">Tutup</span>
                            <span wire:loading wire:target="closeDetailModal" style="display: none;">Menutup...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
