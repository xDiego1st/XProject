<div @if (! $readyToLoad) wire:init="loadDataInit" @endif>
    <div x-data="{
        showFilters: @entangle('showFilters'),
        showSearch: false
    }">
        <x-custom.table.card
            :ready="$readyToLoad"
            :shimmer-rows="6"
            :shimmer-cols="6"
            loading-target="gotoPage, previousPage, nextPage, perPage, order, textSearch, resetFilter, bulkButton, selectAllMatchingRecords, resetSelect">

            <div class="card-inner position-relative py-3 border-bottom">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2"
                    x-data="userBulkSelect('selectBulkActionVisitor')">
                    <!-- Bulk Actions -->
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        @if ($canManageVisitors)
                            <div class="bulk-select-wrap" style="min-width: 210px;" wire:ignore>
                                <select id="selectBulkActionVisitor"
                                    class="form-select js-select2"
                                    data-search="off"
                                    data-placeholder="Bulk Action"
                                    wire:model="bulkAction">
                                    <option value="">Bulk Action</option>
                                    <option value="delete">Hapus Log Terpilih</option>
                                </select>
                            </div>
                            <button type="button"
                                class="btn btn-primary btn-sm rounded-3"
                                :disabled="!bulkActionVal || ({{ empty($selected) && ! $selectAllMatching ? 'true' : 'false' }})"
                                :class="{ 'disabled': !bulkActionVal || ({{ empty($selected) && ! $selectAllMatching ? 'true' : 'false' }}) }"
                                @click.prevent="$confirmBulkAction($wire, 'Yakin ingin menghapus log pengunjung yang dipilih?')"
                                wire:loading.attr="disabled"
                                wire:target="bulkButton">
                                <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
                                <span wire:loading wire:target="bulkButton" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                </span>
                            </button>
                        @else
                            <span class="text-soft small fw-medium">
                                <em class="icon ni ni-activity-round me-1 text-primary"></em>Log Trafik Pengunjung
                            </span>
                        @endif
                    </div>

                    <!-- Right Actions: Search Toggle, Settings Dropdown, Filter Button -->
                    <div class="d-flex align-items-center gap-2">
                        <button type="button"
                            class="btn btn-icon btn-trigger border rounded-circle"
                            @click="toggleSearchAndFocus($data, $refs.visitorSearchInput)"
                            :class="{ 'text-primary bg-primary-dim': showSearch }"
                            title="Cari Data">
                            <em class="icon ni ni-search"></em>
                        </button>

                        <!-- Settings Dropdown -->
                        <div class="dropdown">
                            <button type="button"
                                class="btn btn-icon btn-trigger border rounded-circle"
                                data-bs-toggle="dropdown"
                                title="Pengaturan Tampilan">
                                <em class="icon ni ni-setting"></em>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                <ul class="link-check">
                                    <li><span>Tampilkan Baris</span></li>
                                    @foreach ($show as $s)
                                        <li class="{{ $perPage == $s ? 'active' : '' }}">
                                            <a href="#" wire:click.prevent="$set('perPage', {{ $s }})">{{ $s }} Baris</a>
                                        </li>
                                    @endforeach
                                </ul>
                                <ul class="link-check border-top pt-1 mt-1">
                                    <li><span>Urutan</span></li>
                                    <li class="{{ $order == 'asc' ? 'active' : '' }}">
                                        <a href="#" wire:click.prevent="$set('order', 'asc')">ASC (Terlama)</a>
                                    </li>
                                    <li class="{{ $order == 'desc' ? 'active' : '' }}">
                                        <a href="#" wire:click.prevent="$set('order', 'desc')">DESC (Terbaru)</a>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <!-- Filter Toggle Button -->
                        <button type="button"
                            @click.prevent="showFilters = !showFilters"
                            class="btn btn-icon btn-trigger border rounded-circle"
                            :class="showFilters ? 'text-primary bg-primary-dim' : 'text-secondary'"
                            title="Filter Kunjungan">
                            <em class="icon ni ni-filter"></em>
                        </button>
                    </div>
                </div>

                <!-- Expandable Quick Search Bar -->
                <div class="w-100 mt-2 pt-2 border-top" x-show="showSearch" x-transition x-cloak>
                    <div class="form-control-wrap position-relative w-100">
                        <div class="form-icon form-icon-left text-primary ps-2">
                            <em class="icon ni ni-search fs-18px"></em>
                        </div>
                        <input type="text"
                            x-ref="visitorSearchInput"
                            wire:model.live.debounce.350ms="textSearch"
                            class="form-control form-control-md rounded-pill ps-5 pe-5 border-primary shadow-sm bg-body w-100"
                            placeholder="Cari berdasarkan IP Address, Path, atau URL Endpoint..."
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
                <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Visitors" icon="ni-filter-fill" />
            </div>

            <!-- Selection Alert Banner (Gmail-style) -->
            @if ($canManageVisitors)
                <x-custom.table.selection-banner
                    :selected="$selected"
                    :select-all-matching="$selectAllMatching"
                    :excluded-ids="$excludedIds"
                    :total="$data->total()"
                    label="log visitor" />
            @endif

            <!-- Table Content -->
            @if ($data->isEmpty())
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <tbody>
                            <x-custom.table.empty-state
                                colspan="7"
                                icon="ni-inbox"
                                title="Tidak Ada Data Traffic Visitors"
                                description="Belum ada catatan traffic atau data tidak cocok dengan filter pencarian." />
                        </tbody>
                    </table>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="user-table-head small text-uppercase fw-bold border-bottom">
                            <tr>
                                @if ($canManageVisitors)
                                    <th style="width: 40px;" class="text-center">
                                        <div class="custom-control custom-control-sm custom-checkbox notext">
                                            <input type="checkbox" class="custom-control-input" id="uid-visitor-all" wire:model.live="selectAll">
                                            <label class="custom-control-label" for="uid-visitor-all"></label>
                                        </div>
                                    </th>
                                @endif
                                <th>IP Address</th>
                                <th>
                                    <span class="d-inline-flex align-items-center gap-1">
                                        <span>HTTP Method</span>
                                        <x-custom.tooltip-hint text="Jenis permintaan halaman: GET untuk membuka/membaca halaman, sedangkan POST/PUT/DELETE untuk mengirim atau mengubah data." />
                                    </span>
                                </th>
                                <th>
                                    <span class="d-inline-flex align-items-center gap-1">
                                        <span>URL / Path</span>
                                        <x-custom.tooltip-hint text="Alamat rute halaman aplikasi yang dikunjungi oleh pengunjung tersebut." />
                                    </span>
                                </th>
                                <th>Browser / OS</th>
                                <th>Waktu Kunjungan</th>
                                <th class="text-end" style="width: 80px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data as $i)
                                <tr class="user-row-item" wire:key="vis-{{ $i->id }}">
                                    @if ($canManageVisitors)
                                        <td class="text-center">
                                            <div class="custom-control custom-control-sm custom-checkbox notext">
                                                <input type="checkbox" class="custom-control-input" value="{{ $i->id }}" id="uid-visitor-{{ $i->id }}" wire:model.live="selected">
                                                <label class="custom-control-label" for="uid-visitor-{{ $i->id }}"></label>
                                            </div>
                                        </td>
                                    @endif
                                    <td>
                                        <span class="badge bg-secondary-dim text-dark font-monospace border small">
                                            {{ $i->ip_address ?: '-' }}
                                        </span>
                                    </td>
                                    <td>
                                        @php
                                            $methodStatus = match (strtoupper((string) ($i->method ?? 'GET'))) {
                                                'POST' => 'warning',
                                                'PUT', 'PATCH' => 'info',
                                                'DELETE' => 'danger',
                                                default => 'primary',
                                            };
                                        @endphp
                                        <x-custom.badge.live-status
                                            :status="$methodStatus"
                                            :dot="false"
                                            size="xs"
                                            :label="strtoupper((string) ($i->method ?? 'GET'))" />
                                    </td>
                                    <td>
                                        <span class="text-truncate text-dark fw-medium d-inline-block font-monospace small" style="max-width: 320px;" title="{{ $i->url ?: $i->path }}">
                                            {{ $i->url ?: $i->path ?: '-' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <span class="rounded-circle bg-info d-inline-block flex-shrink-0 me-2" style="width: 7px; height: 7px;"></span>
                                            <span class="fw-semibold text-dark small">{{ $i->browser ?: 'Unknown' }}</span>
                                            <span class="mx-1 text-soft">/</span>
                                            <span class="text-muted small">{{ $i->platform ?: 'Unknown' }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        @php
                                            $visitTime = $i->visited_at ?? $i->created_at;
                                        @endphp
                                        <div class="fw-semibold text-dark small" title="{{ $visitTime }}">
                                            <em class="icon ni ni-clock me-1 text-muted"></em>{{ $visitTime ? $visitTime->diffForHumans() : '-' }}
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <span class="d-inline-flex"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="Buka rincian lengkap alamat IP, peramban, dan halaman yang diakses">
                                            <button type="button"
                                                class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                                title="Lihat Detail Request"
                                                aria-label="Lihat Detail Request"
                                                wire:click.prevent="inspectRecord({{ $i->id }})"
                                                wire:loading.attr="disabled"
                                                wire:target="inspectRecord({{ $i->id }})"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalVisitorDetail">
                                                <span wire:loading.remove wire:target="inspectRecord({{ $i->id }})">
                                                    <em class="icon ni ni-eye"></em>
                                                </span>
                                                <span wire:loading wire:target="inspectRecord({{ $i->id }})" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                                </span>
                                            </button>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <x-custom.table.pagination :paginator="$data" />
            @endif
        </x-custom.table.card>
    </div>

    <!-- Inspector Modal (Client-Side Trigger + Dual-Theme) -->
    @teleport('body')
        <div class="modal fade" id="modalVisitorDetail" tabindex="-1" aria-labelledby="modalVisitorDetailLabel" aria-hidden="true" wire:ignore.self>
            <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                <div class="modal-content shadow-lg border-0 rounded-4">
                    <div class="modal-header border-bottom px-4 py-3">
                        <div class="d-flex align-items-center">
                            <div class="icon-circle bg-primary-dim text-primary me-3 d-flex align-items-center justify-content-center"
                                style="width: 44px; height: 44px; border-radius: 50%;">
                                <em class="icon ni ni-info fs-4"></em>
                            </div>
                            <div>
                                <h5 class="modal-title mb-0 fw-bold" id="modalVisitorDetailLabel">Inspector Detail Request Visitor</h5>
                                <p class="text-muted small mb-0">Informasi teknis koneksi dan metadata request pengunjung</p>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div wire:loading wire:target="inspectRecord" style="display: none;" class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <div class="text-soft fs-7 mt-2">Memuat detail request...</div>
                        </div>

                        <div wire:loading.remove wire:target="inspectRecord">
                            @if ($inspectData)
                                <div class="card card-bordered user-mgmt-card shadow-sm rounded-3 mb-0">
                                    <div class="card-inner p-4">
                                        <div class="row g-3">
                                            <div class="col-sm-4">
                                                <div class="form-group mb-0">
                                                    <label class="form-label text-soft fs-7 mb-1">IP Address</label>
                                                    <div class="fs-6 fw-bold text-dark font-monospace">{{ $inspectData['ip_address'] }}</div>
                                                </div>
                                            </div>
                                            <div class="col-sm-4">
                                                <div class="form-group mb-0">
                                                    <label class="form-label text-soft fs-7 mb-1">Pengguna</label>
                                                    <div class="fs-6 fw-bold text-dark">{{ $inspectData['user_name'] }}</div>
                                                </div>
                                            </div>
                                            <div class="col-sm-4">
                                                <div class="form-group mb-0">
                                                    <label class="form-label text-soft fs-7 mb-1">Waktu Request</label>
                                                    <div class="fs-6 fw-bold text-dark">{{ $inspectData['visited_at'] }}</div>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <div class="form-group mb-0">
                                                    <label class="form-label text-soft fs-7 mb-1">URL Endpoint</label>
                                                    <div class="p-2 rounded text-break font-monospace fs-7 text-primary border">
                                                        <span class="badge bg-secondary me-2">{{ $inspectData['method'] }}</span>
                                                        {{ $inspectData['url'] }}
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-sm-4">
                                                <div class="form-group mb-0">
                                                    <label class="form-label text-soft fs-7 mb-1">Browser</label>
                                                    <div class="fw-semibold text-dark">{{ $inspectData['browser'] ?: 'Unknown' }}</div>
                                                </div>
                                            </div>
                                            <div class="col-sm-4">
                                                <div class="form-group mb-0">
                                                    <label class="form-label text-soft fs-7 mb-1">Platform (OS)</label>
                                                    <div class="fw-semibold text-dark">{{ $inspectData['platform'] ?: 'Unknown' }}</div>
                                                </div>
                                            </div>
                                            <div class="col-sm-4">
                                                <div class="form-group mb-0">
                                                    <label class="form-label text-soft fs-7 mb-1">Device Form Factor</label>
                                                    <div class="fw-semibold text-dark">{{ $inspectData['device'] ?: 'Desktop' }}</div>
                                                </div>
                                            </div>
                                            @if (! empty($inspectData['referer']))
                                                <div class="col-12">
                                                    <div class="form-group mb-0">
                                                        <label class="form-label text-soft fs-7 mb-1">HTTP Referer</label>
                                                        <div class="text-truncate text-muted fs-7">{{ $inspectData['referer'] }}</div>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="text-center py-4 text-soft">
                                    Pilih salah satu log untuk melihat detail request.
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="modal-footer border-top px-4 py-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endteleport

    <x-custom.job-progress-overlay />
</div>
