<div>
    <x-custom.table.card loadingTarget="gotoPage, previousPage, nextPage, perPage, textSearch, filter_schema, filter_needs_vacuum, sortBy, triggerVacuum, confirmSudoAndVacuum">
        <!-- Toolbar: Title, Search, Filter Toggle & Settings -->
        <div class="card-inner position-relative py-3 border-bottom" x-data="{ showFilters: @entangle('showFilters'), showSearch: false }">
            <div class="card-title-group flex-wrap gap-2 align-items-center justify-content-between">
                <div class="card-tools">
                    <div class="d-flex align-items-center gap-2">
                        <em class="icon ni ni-table-view fs-18px text-primary"></em>
                        <h6 class="title text-dark fw-bold mb-0">Statistik Tabel &amp; Beban Penyimpanan</h6>
                        <x-custom.tooltip-hint text="Daftar pemakaian ruang disk, perkiraan jumlah baris, dan tumpukan sisa data lama (Bloat / Dead Tuples) pada tiap tabel beserta index-nya." />
                    </div>
                </div>

                <div class="card-tools">
                    <div class="d-flex align-items-center gap-1">
                        <button type="button"
                            class="btn btn-icon btn-trigger {{ ! empty($textSearch) ? 'text-primary' : 'text-secondary' }}"
                            @click.prevent="toggleSearchAndFocus($data, $refs.dbSearchInput)"
                            title="Pencarian Nama Tabel">
                            <em class="icon ni ni-search fs-16px"></em>
                        </button>

                        @if ($driver === 'pgsql')
                            <button type="button" @click.prevent="showFilters = !showFilters"
                                class="btn btn-icon btn-trigger {{ (! empty($filter_schema) || ! empty($filter_needs_vacuum)) ? 'text-primary bg-primary-dim' : 'text-secondary' }}"
                                title="Filter Schema & Vacuum">
                                <em class="icon ni ni-filter fs-16px"></em>
                            </button>
                        @endif

                        <div class="dropdown">
                            <a href="#" class="btn btn-icon btn-trigger text-secondary" data-bs-toggle="dropdown" title="Pengaturan Tampilan">
                                <em class="icon ni ni-setting fs-16px"></em>
                            </a>
                            <div class="dropdown-menu dropdown-menu-xs dropdown-menu-end shadow-sm" style="border-radius: 12px;">
                                <ul class="link-check border-bottom pb-1 mb-1">
                                    <li><span class="text-muted fs-11px fw-bold text-uppercase px-3">Tampilkan Baris</span></li>
                                    @foreach ([10, 25, 50, 100, 250] as $s)
                                        <li class="{{ $perPage == $s ? 'active' : '' }}">
                                            <a href="#" wire:click.prevent="$set('perPage', {{ $s }})">{{ $s }} Baris</a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Expandable Search Input -->
            <div class="w-100 mt-2 pt-2 border-top" x-show="showSearch" x-transition x-cloak>
                <div class="form-control-wrap position-relative w-100">
                    <div class="form-icon form-icon-left text-primary ps-2">
                        <em class="icon ni ni-search fs-18px"></em>
                    </div>
                    <input type="text" x-ref="dbSearchInput"
                        wire:model.live.debounce.350ms="textSearch"
                        class="form-control form-control-md rounded-pill ps-5 pe-5 border-primary shadow-sm bg-body w-100"
                        placeholder="Ketik nama tabel database untuk mencari..."
                        @keydown.escape="showSearch = false; $wire.set('textSearch', '')">
                    <button type="button"
                        @click.prevent="showSearch = false; $wire.set('textSearch', '')"
                        class="btn btn-icon btn-sm text-muted position-absolute end-0 top-50 translate-middle-y me-2 rounded-circle hover-text-danger"
                        style="width: 28px; height: 28px; z-index: 5;" title="Tutup Pencarian">
                        <em class="icon ni ni-cross fs-16px"></em>
                    </button>
                </div>
            </div>
        </div>

        @if ($driver === 'pgsql')
            <div x-show="showFilters" style="display: none;" x-transition>
                <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Tabel Database" icon="ni-db" />
            </div>
        @endif

        <!-- Table -->
        <div class="card-inner p-0 table-responsive nk-tb-scrollable table-min-height-card">
            <table class="table table-hover align-middle mb-0" style="min-width: 780px;">
                <thead class="user-table-head">
                    <tr>
                        <th>
                            <a href="#" wire:click.prevent="sortBy('relname')" class="d-inline-flex align-items-center gap-1 text-dark">
                                <em class="icon ni ni-table-view text-primary me-1"></em>
                                <span>Nama Tabel</span>
                                @if ($sortColumn === 'relname')
                                    <em class="icon ni ni-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} fs-12px text-primary"></em>
                                @endif
                            </a>
                        </th>
                        <th width="140" class="text-center">
                            <div class="d-inline-flex align-items-center gap-1">
                                <a href="#" wire:click.prevent="sortBy('total_size')" class="d-inline-flex align-items-center gap-1 text-dark">
                                    <span>Ukuran</span>
                                    @if ($sortColumn === 'total_size')
                                        <em class="icon ni ni-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} fs-12px text-primary"></em>
                                    @endif
                                </a>
                                <x-custom.tooltip-hint text="Total ruang penyimpanan yang dipakai oleh isi tabel beserta struktur Index Database-nya." />
                            </div>
                        </th>
                        <th width="150" class="text-end">
                            <a href="#" wire:click.prevent="sortBy('n_live_tup')" class="d-inline-flex align-items-center gap-1 text-dark">
                                <span>Estimasi Baris</span>
                                @if ($sortColumn === 'n_live_tup')
                                    <em class="icon ni ni-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} fs-12px text-primary"></em>
                                @endif
                            </a>
                        </th>
                        @if ($driver === 'pgsql')
                            <th width="160" class="text-center">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <a href="#" wire:click.prevent="sortBy('n_dead_tup')" class="d-inline-flex align-items-center gap-1 text-dark">
                                        <span>Dead Tuples</span>
                                        @if ($sortColumn === 'n_dead_tup')
                                            <em class="icon ni ni-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} fs-12px text-primary"></em>
                                        @endif
                                    </a>
                                    <x-custom.tooltip-hint text="Tumpukan sisa baris lama akibat ubah/hapus data (Bloat Database). Jika tinggi, jalankan Vacuum agar ruang kembali lega dan pencarian tetap cepat." />
                                </div>
                            </th>
                            <th width="160">
                                <span class="d-inline-flex align-items-center gap-1">
                                    <em class="icon ni ni-clock text-info"></em>
                                    <span>Vacuum Terakhir</span>
                                    <x-custom.tooltip-hint text="Waktu terakhir pembersihan ruang sisa tabel dijalankan oleh sistem otomatis (autovacuum) atau oleh admin." />
                                </span>
                            </th>
                            <th width="130" class="text-center pe-4">
                                <em class="icon ni ni-spark text-warning me-1"></em>Aksi
                            </th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tables as $table)
                        <tr class="user-row-item" wire:key="table-{{ $table->schemaname }}-{{ $table->relname }}">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="user-avatar user-avatar-xs bg-primary-dim text-primary rounded-2 flex-shrink-0">
                                        <em class="icon ni ni-table-view"></em>
                                    </div>
                                    <div>
                                        <span class="fw-bold text-dark fs-13px">{{ $table->relname }}</span>
                                        <div class="text-soft fs-11px font-monospace">
                                            Schema: <span class="badge bg-primary-dim text-primary border px-1.5 py-0">{{ $table->schemaname }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-primary-dim text-primary rounded-pill px-2.5 py-1 fw-bold fs-11px">
                                    {{ $table->total_size }}
                                </span>
                            </td>
                            <td class="text-end font-monospace fw-bold fs-13px text-dark">
                                {{ number_format((int) $table->n_live_tup) }} <span class="text-muted fw-normal fs-11px">baris</span>
                            </td>
                            @if ($driver === 'pgsql')
                                <td class="text-center">
                                    @if ((int) $table->n_dead_tup > 1000)
                                        <x-custom.badge.live-status status="danger" theme="light" label="{{ number_format((int) $table->n_dead_tup) }}" />
                                    @elseif ((int) $table->n_dead_tup > 100)
                                        <x-custom.badge.live-status status="warning" theme="light" label="{{ number_format((int) $table->n_dead_tup) }}" />
                                    @else
                                        <span class="text-soft fs-12px font-monospace">{{ number_format((int) $table->n_dead_tup) }}</span>
                                    @endif
                                </td>
                                <td class="fs-12px">
                                    @if ($table->last_vacuum || $table->last_autovacuum)
                                        <div class="d-flex align-items-center gap-1 text-muted">
                                            <em class="icon ni ni-clock fs-13px text-success"></em>
                                            <span>{{ \Carbon\Carbon::parse($table->last_vacuum ?? $table->last_autovacuum)->diffForHumans() }}</span>
                                        </div>
                                    @else
                                        <span class="badge bg-secondary-dim text-secondary rounded-pill px-2 py-0.5 fs-11px">Belum Pernah</span>
                                    @endif
                                </td>
                                <td class="text-center pe-4">
                                    @can('system.database.manage')
                                        <button type="button"
                                            wire:click.prevent="triggerVacuum('{{ $table->schemaname }}', '{{ $table->relname }}')"
                                            wire:loading.attr="disabled"
                                            wire:target="triggerVacuum('{{ $table->schemaname }}', '{{ $table->relname }}')"
                                            class="btn btn-xs btn-icon btn-outline-warning rounded-circle shadow-xs"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="Bersihkan ruang sisa (Dead Tuples / Bloat) dan segarkan statistik index tabel ini (memerlukan Sudo Mode)"
                                            title="Jalankan Vacuum"
                                            aria-label="Jalankan Vacuum">
                                            <span wire:loading.remove wire:target="triggerVacuum('{{ $table->schemaname }}', '{{ $table->relname }}')">
                                                <em class="icon ni ni-loader"></em>
                                            </span>
                                            <span wire:loading wire:target="triggerVacuum('{{ $table->schemaname }}', '{{ $table->relname }}')" style="display: none;">
                                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                            </span>
                                        </button>
                                    @endcan
                                </td>
                            @endif
                        </tr>
                    @empty
                        <x-custom.table.empty-state
                            :colspan="$driver === 'pgsql' ? 6 : 3"
                            icon="ni-db"
                            title="Tidak Ada Data Tabel Ditemukan"
                            description="Tidak ada tabel database yang cocok dengan kriteria pencarian atau filter aktif."
                        />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-custom.table.pagination :paginator="$tables" page-name="dbStatsPage" />
    </x-custom.table.card>

    @if ($showSudoModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.55); z-index: 1060;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-warning text-dark py-3">
                        <h5 class="modal-title fs-15px fw-bold d-flex align-items-center gap-2">
                            <em class="icon ni ni-lock-alt"></em> Konfirmasi Sudo Mode (10 Menit)
                        </h5>
                        <button type="button" class="btn-close" wire:click="$set('showSudoModal', false)"></button>
                    </div>
                    <form wire:submit.prevent="confirmSudoAndVacuum">
                        <div class="modal-body p-4">
                            <p class="text-muted fs-13px mb-3">
                                Menjalankan <strong>VACUUM</strong> pada tabel <code>{{ $pendingVacuumSchema }}.{{ $pendingVacuumTable }}</code> memerlukan verifikasi kata sandi administrator aktif.
                            </p>
                            <div class="form-group">
                                <label class="form-label fw-semibold small">Kata Sandi Akun Anda</label>
                                <input type="password" wire:model="sudoPassword"
                                    class="form-control @error('sudoPassword') is-invalid @enderror"
                                    placeholder="Masukkan kata sandi..." autocomplete="current-password" required>
                                @error('sudoPassword')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="modal-footer py-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" wire:click="$set('showSudoModal', false)">Batal</button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="confirmSudoAndVacuum"
                                class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold d-inline-flex align-items-center gap-1">
                                <span wire:loading.remove wire:target="confirmSudoAndVacuum">Verifikasi &amp; Vacuum</span>
                                <span wire:loading wire:target="confirmSudoAndVacuum" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
