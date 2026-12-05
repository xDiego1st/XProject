<div>
    <div x-data="{ 
        showFilters: @entangle('showFilters'),
        showSearch: false 
    }">
        <x-custom.table.card loading-target="gotoPage, previousPage, nextPage, perPage, order, textSearch, resetFilter, executeBulkDeleteSessions, executeForceLogout">
            <div class="card-inner position-relative py-3 border-bottom">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2"
                     x-data="userBulkSelect('selectBulkActionDevice')">
                    <!-- Bulk Actions -->
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <div class="bulk-select-wrap" style="min-width: 220px;" wire:ignore>
                            <select id="selectBulkActionDevice" class="form-select js-select2"
                                data-search="off" data-placeholder="Bulk Action"
                                wire:model="bulkAction">
                                <option value="">Bulk Action</option>
                                <option value="delete">Force Logout Terpilih</option>
                            </select>
                        </div>
                        <button type="button" class="btn btn-primary btn-sm rounded-3"
                            :disabled="!bulkActionVal || ({{ empty($selected) && ! $selectAllMatching ? 'true' : 'false' }})"
                            :class="{ 'disabled': !bulkActionVal || ({{ empty($selected) && ! $selectAllMatching ? 'true' : 'false' }}) }"
                            @click.prevent="$confirmBulkAction($wire, 'Yakin ingin memproses sesi perangkat yang dipilih?')"
                            wire:loading.attr="disabled"
                            wire:target="bulkButton">
                            <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
                            <span wire:loading wire:target="bulkButton" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                            </span>
                        </button>
                    </div>

                    <!-- Right Actions: Search Toggle, Settings Dropdown, Filter Button -->
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-icon btn-trigger border rounded-circle"
                            @click="toggleSearchAndFocus($data, $refs.deviceSearchInput)"
                            :class="{ 'text-primary bg-primary-dim': showSearch }"
                            title="Cari Sesi">
                            <em class="icon ni ni-search"></em>
                        </button>

                        <!-- Settings Dropdown -->
                        <div class="dropdown">
                            <button type="button" class="btn btn-icon btn-trigger border rounded-circle" data-bs-toggle="dropdown" title="Pengaturan Tampilan">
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
                            title="Filter Sesi">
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
                        <input type="text" x-ref="deviceSearchInput"
                            wire:model.live.debounce.350ms="textSearch"
                            class="form-control form-control-md rounded-pill ps-5 pe-5 border-primary shadow-sm bg-body w-100"
                            placeholder="Cari user, IP Address, atau User Agent..."
                            @keydown.escape="clearSearchAndClose($data, $wire, 'textSearch')">
                        <button type="button"
                            @click.prevent="clearSearchAndClose($data, $wire, 'textSearch')"
                            class="btn btn-icon btn-sm text-muted position-absolute end-0 top-50 translate-middle-y me-2 rounded-circle hover-text-danger"
                            style="width: 28px; height: 28px; z-index: 5;" title="Tutup Pencarian">
                            <em class="icon ni ni-cross fs-16px"></em>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Filter Panel -->
            <div x-show="showFilters" style="display: none;" x-transition>
                <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Sessions" icon="ni-filter-fill" />
            </div>

            <!-- Selection Alert Banner (Gmail-style) -->
            <x-custom.table.selection-banner
                :selected="$selected"
                :select-all-matching="$selectAllMatching"
                :excluded-ids="$excludedIds"
                :total="$data->total()"
                label="sesi perangkat" />

            <!-- Table Content -->
            @if ($data->isEmpty())
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <tbody>
                            <x-custom.table.empty-state
                                colspan="6"
                                icon="ni-shield-check"
                                title="Tidak Ada Sesi Perangkat Aktif"
                                description="Seluruh sesi aman atau tidak ada data yang cocok dengan pencarian." />
                        </tbody>
                    </table>
                </div>
            @else
                @php
                    $deviceService = app(\App\Services\System\DeviceService::class);
                    $currentSessionId = session()->getId();
                @endphp
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="user-table-head small text-uppercase fw-bold border-bottom">
                            <tr>
                                <th style="width: 40px;" class="text-center">
                                    <div class="custom-control custom-control-sm custom-checkbox notext">
                                        <input type="checkbox" class="custom-control-input" id="uid-device-all" wire:model.live='selectAll'>
                                        <label class="custom-control-label" for="uid-device-all"></label>
                                    </div>
                                </th>
                                <th>Pengguna (User)</th>
                                <th>
                                    <span class="d-inline-flex align-items-center gap-1">
                                        <span>Perangkat &amp; Browser</span>
                                        <x-custom.tooltip-hint text="Sistem operasi, jenis perangkat, dan peramban yang sedang digunakan pada sesi login aktif." />
                                    </span>
                                </th>
                                <th>IP Address</th>
                                <th>Aktivitas Terakhir</th>
                                <th class="text-end" style="width: 150px;">
                                    <span class="d-inline-flex align-items-center gap-1 justify-content-end">
                                        <span>Tindakan</span>
                                        <x-custom.tooltip-hint text="Keluarkan paksa (Force Logout) perangkat yang tidak dikenali. Akun dengan tingkat wewenang lebih tinggi dilindungi otomatis." />
                                    </span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data as $i)
                                @php
                                    $parsed = $deviceService->parseUserAgent($i->user_agent);
                                    $isCurrent = ($i->id === $currentSessionId);
                                    $canRevokeRow = $i->user && auth()->user()
                                        ? app(\App\Platform\Security\SessionInventoryService::class)->canRevokeSession(auth()->user(), $i)
                                        : false;
                                @endphp
                                <tr class="user-row-item {{ $isCurrent ? 'is-selected' : '' }}" wire:key="dev-{{ $i->id }}">
                                    <td class="text-center">
                                        <div class="custom-control custom-control-sm custom-checkbox notext">
                                            <input type="checkbox" class="custom-control-input" value="{{ $i->id }}" id="uid-device-{{ $i->id }}" wire:model.live="selected">
                                            <label class="custom-control-label" for="uid-device-{{ $i->id }}"></label>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="user-avatar xs bg-primary-dim text-primary me-2 fw-bold">
                                                <span>{{ strtoupper(substr($i->user->name ?? 'U', 0, 2)) }}</span>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark">
                                                    {{ $i->user->name ?? 'Unknown User' }}
                                                    @if ($isCurrent)
                                                        <x-custom.badge.live-status status="active" label="Perangkat Anda" />
                                                    @endif
                                                </div>
                                                <span class="text-muted small">{{ $i->user->email ?? '-' }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="icon-circle bg-primary-dim text-primary me-2 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; border-radius: 8px;">
                                                <em class="icon ni {{ $parsed['icon'] }} fs-5"></em>
                                            </div>
                                            <div>
                                                <div class="fw-semibold text-dark small">{{ $parsed['platform'] }}</div>
                                                <div class="text-muted small">{{ $parsed['browser'] }} &bull; {{ $parsed['device'] }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary-dim text-dark font-monospace border small">{{ $i->ip_address }}</span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark small" title="{{ date('Y-m-d H:i:s', $i->last_activity) }}">
                                            <em class="icon ni ni-clock me-1 text-muted"></em>{{ \Carbon\Carbon::createFromTimestamp($i->last_activity)->diffForHumans() }}
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        @if ($isCurrent)
                                            <x-custom.badge.live-status status="active" label="Sesi Aktif" />
                                        @elseif (! $canRevokeRow)
                                            <x-custom.badge.live-status status="warning" label="Dilindungi Hierarki" />
                                        @else
                                            <button type="button"
                                                class="btn btn-xs btn-icon btn-outline-danger shadow-xs rounded-circle"
                                                data-bs-toggle="tooltip"
                                                data-bs-title="Keluarkan paksa perangkat ini dari sesi login aktif (Force Logout)"
                                                title="Force Logout Sesi"
                                                aria-label="Force Logout Sesi"
                                                wire:click.prevent="confirmForceLogout('{{ $i->id }}')"
                                                wire:loading.attr="disabled"
                                                wire:target="confirmForceLogout('{{ $i->id }}')">
                                                <span wire:loading.remove wire:target="confirmForceLogout('{{ $i->id }}')">
                                                    <em class="icon ni ni-power"></em>
                                                </span>
                                                <span wire:loading wire:target="confirmForceLogout('{{ $i->id }}')" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                                </span>
                                            </button>
                                        @endif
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

    <x-custom.job-progress-overlay />
</div>
