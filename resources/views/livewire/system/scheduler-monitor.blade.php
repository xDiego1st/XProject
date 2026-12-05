<div class="container-fluid" @if ($readyToLoad) wire:poll.visible.30s @endif wire:init="loadDataInit">
    <div class="nk-content-inner">
        <div class="nk-content-body">

            <x-custom.table.executive-header
                theme="cyan"
                title="Scheduler Monitor"
                badge="Allowlisted Cron Tasks"
                icon="ni-clock"
                tooltip="Pantau daftar tugas terjadwal otomatis (Cron) serta riwayat keberhasilan dan durasi eksekusinya."
                description="Pemantauan jadwal tugas otomatis sistem dan riwayat eksekusi dengan kontrol allowlist SHA-256 & Sudo Mode.">
                <x-slot:actions>
                    <x-custom.table.header-action-button
                        href="{{ route('admin.system.overview') }}"
                        wire:navigate
                        variant="ghost"
                        icon="ni-setting"
                        label="System Overview"
                        tooltip="Kembali ke ringkasan utama System Management Center" />
                </x-slot:actions>
            </x-custom.table.executive-header>

            <!-- Active Scheduled Tasks Section -->
            <div class="nk-block mb-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="title fs-14px fw-bold text-dark text-uppercase tracking-wider mb-0 d-inline-flex align-items-center gap-1.5">
                        <em class="icon ni ni-clock text-primary"></em>
                        <span>Jadwal Aktif Sistem (Registered Schedule)</span>
                        <x-custom.tooltip-hint text="Daftar perintah pemeliharaan otomatis yang dijalankan server secara berkala. Hanya perintah pada daftar aman (Allowlist) yang dapat dipicu manual menggunakan Sudo Mode." />
                    </h6>
                    <span class="badge badge-soft-indigo rounded-pill px-3 py-1 fs-11px fw-bold">
                        {{ count($tasks) }} Tugas Terdaftar
                    </span>
                </div>

                @if (! $readyToLoad)
                    <x-custom.shimmer.cards-grid :count="3" />
                @else
                    <div class="row g-3">
                        @forelse ($tasks as $task)
                            <div class="col-md-6 col-lg-4" wire:key="sched-task-{{ $task['id'] }}">
                                <div class="card h-100 shadow-sm border-0 user-mgmt-card p-3">
                                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                                        <div class="min-w-0">
                                            <code class="text-primary fw-bold px-2 py-1 rounded fs-12px text-break d-inline-block bg-primary-dim">
                                                {{ $task['signature'] }}
                                            </code>
                                        </div>
                                        @if ($canManage && ($task['allow_manual_run'] ?? false))
                                            <button type="button"
                                                wire:click.prevent="triggerRun('{{ $task['id'] }}')"
                                                wire:loading.attr="disabled"
                                                wire:target="triggerRun('{{ $task['id'] }}'), executeRun"
                                                class="btn btn-icon btn-sm btn-outline-primary rounded-circle flex-shrink-0 shadow-xs"
                                                data-bs-toggle="tooltip"
                                                data-bs-title="Jalankan perintah terjadwal ini sekarang secara manual (memerlukan verifikasi Sudo Mode)"
                                                title="Eksekusi Manual (Allowlist + Sudo)">
                                                <span wire:loading.remove wire:target="triggerRun('{{ $task['id'] }}'), executeRun">
                                                    <em class="icon ni ni-play"></em>
                                                </span>
                                                <span wire:loading wire:target="triggerRun('{{ $task['id'] }}'), executeRun" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                                </span>
                                            </button>
                                        @endif
                                    </div>
                                    <p class="text-muted fs-12px mb-3 text-truncate-2" style="min-height: 36px;">
                                        {{ $task['description'] ?: 'Tugas terjadwal terdaftar pada Laravel Schedule.' }}
                                    </p>
                                    <div class="d-flex align-items-center justify-content-between pt-2 border-top mt-auto fs-12px">
                                        <div>
                                            <span class="text-muted d-inline-flex align-items-center gap-1 fs-11px">
                                                <span>Ekspresi Cron</span>
                                                <x-custom.tooltip-hint text="Kode pola waktu otomatis (menit, jam, tanggal, bulan, hari). Contoh: 0 2 * * * berarti dijalankan otomatis setiap hari pukul 02:00 pagi." />
                                            </span>
                                            <span class="font-monospace fw-bold text-dark d-block">{{ $task['expression'] }}</span>
                                        </div>
                                        <div class="text-end">
                                            <span class="text-muted d-block fs-11px">Jadwal Berikutnya</span>
                                            <span class="text-info fw-bold font-monospace">
                                                {{ \Carbon\Carbon::parse($task['next_run'])->format('d M, H:i') }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <div class="card user-mgmt-card border-0 shadow-sm p-4 text-center">
                                    <p class="text-muted mb-0">Tidak ada tugas terjadwal (cron jobs) yang didaftarkan di dalam Schedule aplikasi.</p>
                                </div>
                            </div>
                        @endforelse
                    </div>
                @endif
            </div>

            <!-- Execution History Table Card -->
            <div x-data="{ showFilters: @entangle('showFilters') }">
                <x-custom.table.card :ready="$readyToLoad" :shimmer-rows="6" :shimmer-cols="5"
                    loading-target="gotoPage, previousPage, nextPage, perPage, order, textSearch, filter_status, bulkButton, triggerRun, executeRun, resetFilter">

                    <x-custom.table.toolbar
                        :show-search="true"
                        search-model="textSearch"
                        search-placeholder="Cari nama perintah atau parameter..."
                        :show-filter="true"
                        filter-target="showFilters"
                        :filter-active-count="$this->getActiveFilterCount()"
                        :show-display="true"
                        :per-page="$perPage"
                        :show-options="$show"
                        :order="$order"
                        :show-order="false">
                        <x-slot:left>
                            @if ($canManage)
                                <div class="d-flex align-items-center gap-2 flex-wrap" x-data="userBulkSelect('selectBulkActionScheduler')">
                                    <div class="bulk-select-wrap" style="min-width: 220px;" wire:ignore>
                                        <select id="selectBulkActionScheduler" class="form-select js-select2"
                                            data-search="off" data-placeholder="Pilih Aksi Massal..." wire:model="bulkAction"
                                            data-csp-selectbox-id="selectBulkActionScheduler" data-csp-selectbox-model="bulkAction" data-csp-selectbox-defer="false">
                                            <option value="">Pilih Aksi Massal...</option>
                                            <option value="delete">Hapus Log Terpilih</option>
                                        </select>
                                    </div>

                                    <button type="button" class="btn btn-sm btn-primary rounded-3"
                                        @click.prevent="$confirmBulkAction($wire, 'Yakin ingin menghapus log eksekusi yang dipilih?')"
                                        wire:loading.attr="disabled"
                                        wire:target="bulkButton"
                                        :disabled="!bulkActionVal || {{ $this->hasBulkSelection($historyLogs->total()) ? 'false' : 'true' }}"
                                        :class="{ 'disabled': !bulkActionVal || {{ $this->hasBulkSelection($historyLogs->total()) ? 'false' : 'true' }} }">
                                        <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
                                        <span wire:loading wire:target="bulkButton" style="display: none;">
                                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                        </span>
                                    </button>
                                </div>
                            @endif
                        </x-slot:left>
                    </x-custom.table.toolbar>

                    <div x-show="showFilters" style="display: none;" x-transition>
                        <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Riwayat Eksekusi" icon="ni-filter-fill" />
                    </div>

                    <x-custom.table.selection-banner
                        :selected="$selected"
                        :select-all-matching="$selectAllMatching"
                        :excluded-ids="$excludedIds"
                        :total="$historyLogs->total()"
                        label="log eksekusi" />

                    <div class="card-inner p-0 table-responsive nk-tb-scrollable table-min-height-card">
                        <table class="table table-hover align-middle mb-0" style="min-width: 780px;">
                            <thead class="user-table-head">
                                <tr>
                                    <th width="40" class="text-center">
                                        <input type="checkbox" wire:model.live="selectAll" class="form-check-input" id="checkAllScheduler">
                                    </th>
                                    <th>
                                        <em class="icon ni ni-terminal text-primary me-1"></em>Perintah / Command
                                    </th>
                                    <th width="160" class="text-center">
                                        <em class="icon ni ni-activity-round text-warning me-1"></em>Status & Durasi
                                    </th>
                                    <th width="180">
                                        <em class="icon ni ni-clock text-info me-1"></em>Waktu Eksekusi
                                    </th>
                                    <th width="140" class="text-center pe-4">
                                        <em class="icon ni ni-file-text text-secondary me-1"></em>Output Log
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($historyLogs as $log)
                                    @php
                                        $isSelected = in_array((string) $log->id, array_map('strval', (array) $selected), true);
                                        $cmdText = (string) ($log->command_name ?? '');
                                        $durSec = ((int) ($log->duration_ms ?? 0)) / 1000;
                                        $timestamp = $log->started_at ?? $log->created_at;
                                    @endphp
                                    <tr class="user-row-item {{ $isSelected ? 'is-selected' : '' }}" wire:key="log-{{ $log->id }}">
                                        <td class="text-center">
                                            <input type="checkbox" wire:model.live="selected" value="{{ $log->id }}" class="form-check-input">
                                        </td>
                                        <td>
                                            <code class="text-dark bg-primary-dim px-2 py-1 rounded fs-12px font-monospace fw-bold">
                                                {{ $cmdText }}
                                            </code>
                                        </td>
                                        <td class="text-center">
                                            @if (in_array($log->status, ['success', 'completed'], true))
                                                <x-custom.badge.live-status status="success" :label="ucfirst($log->status)" size="xs" />
                                            @elseif ($log->status === 'failed')
                                                <x-custom.badge.live-status status="danger" label="Failed" size="xs" />
                                            @else
                                                <x-custom.badge.live-status status="warning" :label="ucfirst((string) $log->status)" size="xs" />
                                            @endif
                                            <div class="text-soft fs-11px font-monospace mt-1">
                                                <em class="icon ni ni-stopwatch me-1"></em>{{ number_format($durSec, 2) }}s
                                            </div>
                                        </td>
                                        <td>
                                            <div class="text-dark fw-semibold fs-12px">
                                                {{ \Carbon\Carbon::parse($timestamp)->format('d M Y') }}
                                            </div>
                                            <span class="text-soft fs-11px">
                                                <em class="icon ni ni-clock me-1"></em>{{ \Carbon\Carbon::parse($timestamp)->format('H:i:s') }}
                                            </span>
                                        </td>
                                        <td class="text-center pe-4">
                                            @if (! empty($log->output_excerpt))
                                                <button type="button" class="btn btn-xs btn-icon btn-outline-primary rounded-circle shadow-xs"
                                                    data-command="{{ $cmdText }}"
                                                    data-output="{{ $log->output_excerpt }}"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-title="Baca teks hasil keluaran saat perintah ini dijalankan"
                                                    title="Lihat Output"
                                                    aria-label="Lihat Output"
                                                    @click="$dispatch('open-output-modal', { command: $el.dataset.command, output: $el.dataset.output })">
                                                    <em class="icon ni ni-eye"></em>
                                                </button>
                                            @else
                                                <span class="text-muted fs-11px fst-italic">Tanpa output</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <x-custom.table.empty-state
                                        colspan="5"
                                        icon="ni-check-circle"
                                        title="Belum Ada Riwayat Eksekusi"
                                        description="Riwayat eksekusi cron jobs tercatat otomatis (retensi 30 hari via MassPrunable)." />
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <x-custom.table.pagination :paginator="$historyLogs" />
                </x-custom.table.card>
            </div>

        </div>
    </div>

    <!-- Output Detail Modal using Alpine -->
    <div class="modal fade" id="outputModal" tabindex="-1" x-data="schedulerOutputModal"
        @open-output-modal.window="openOutputModal($event)">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
            <div class="modal-content shadow-lg border-0 rounded-4 overflow-hidden">
                <div class="modal-header bg-dark text-white py-3">
                    <h5 class="modal-title fs-15px fw-bold text-white d-flex align-items-center gap-2">
                        <em class="icon ni ni-terminal text-info"></em>
                        <span>Output: <code class="text-info bg-black px-2 py-0.5 rounded font-monospace" x-text="commandTitle"></code></span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <pre class="bg-dark text-light p-3 m-0" style="white-space: pre-wrap; font-size: 12px; font-family: monospace; max-height: 520px; overflow-y: auto;" x-text="outputText"></pre>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <x-custom.job-progress-overlay />
</div>
