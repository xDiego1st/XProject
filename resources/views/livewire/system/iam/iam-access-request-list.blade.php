<div wire:init="loadDataInit">
    <div class="nk-content ">
        <div class="container-fluid">
            <div class="nk-content-inner">
                <div class="nk-content-body">
                    <x-custom.table.executive-header
                        theme="emerald"
                        title="Access Requests"
                        badge="IAM ACCESS WORKFLOW"
                        icon="ni-inbox-in"
                        tooltip="Daftar permohonan tambahan peran atau izin fitur yang diajukan oleh pengguna dan menunggu persetujuan administrator."
                        description="Daftar pengajuan hak akses (role/permission) oleh pengguna yang memerlukan peninjauan.">
                        <x-slot:actions>
                            <x-custom.table.header-action-button
                                href="{{ route('admin.iam.access.index') }}"
                                wire:navigate
                                icon="ni-shield-check"
                                label="Role Matrix"
                                tooltip="Buka halaman pengaturan hak akses role utama" />
                        </x-slot:actions>
                    </x-custom.table.executive-header>
                    @include('livewire.system.iam.partials.iam-navigation', ['active' => 'overrides'])

                    <x-custom.table.filter-panel-styles />

                    @if (! $readyToLoad)
                        <x-custom.shimmer.table :rows="6" :cols="7" />
                    @else
                    <div class="nk-block" x-data="{ showFilters: @entangle('showFilters') }">
                        <x-custom.table.card>
                            <x-custom.table.toolbar
                                :show-search="true"
                                search-model="search"
                                search-placeholder="Cari nama/email pemohon, tipe pengajuan, target, atau alasan..."
                                :show-filter="true"
                                filter-target="showFilters"
                                :filter-active-count="$this->getActiveFilterCount()"
                                :show-display="true"
                                :per-page="$perPage"
                                :show-options="$show"
                                :show-order="false">
                                <x-slot:left>
                                    <div class="d-flex align-items-center gap-2 flex-nowrap">
                                        <div class="form-wrap w-200px" wire:ignore>
                                            <select id="selectBulkAction_{{ $this->getId() }}" class="form-select js-select2"
                                                data-search="on" data-placeholder="Aksi Massal" wire:model="bulkAction"
                                                data-csp-selectbox-id="selectBulkAction_{{ $this->getId() }}" data-csp-selectbox-model="bulkAction">
                                                <option value="">Aksi Massal</option>
                                                @role(['SUPER-ADMIN'])
                                                    <option value="delete">Hapus Pengajuan</option>
                                                @endrole
                                            </select>
                                        </div>
                                        <button type="button"
                                            class="btn btn-sm btn-outline-primary rounded-pill px-3"
                                            wire:click.prevent="bulkButton"
                                            wire:loading.attr="disabled"
                                            wire:target="bulkButton"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="Jalankan aksi massal pada pengajuan yang dicentang">
                                            <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
                                            <span wire:loading wire:target="bulkButton" style="display: none;">
                                                <span class="spinner-border spinner-border-sm me-1"></span>Proses...
                                            </span>
                                        </button>
                                    </div>
                                </x-slot:left>
                            </x-custom.table.toolbar>

                            <div x-show="showFilters" style="display: none;" x-transition>
                                <x-custom.table.filter-panel :component="$this" title="Filter Pengajuan Akses" icon="ni-filter-fill" />
                            </div>

                            <x-custom.table.selection-banner
                                :selected="$selected"
                                :select-all-matching="$selectAllMatching"
                                :excluded-ids="$excludedIds"
                                :total="$data->total()"
                                label="pengajuan hak akses" />

                            <div class="card-inner p-0 table-responsive nk-tb-scrollable">
                                <table class="table table-hover align-middle mb-0" style="min-width: 820px;">
                                    <thead class="user-table-head table-light text-muted small text-uppercase">
                                        <tr>
                                            <th style="width: 44px;" class="ps-3">
                                                <div class="custom-control custom-control-sm custom-checkbox notext">
                                                    <input type="checkbox" class="custom-control-input" id="uid-all" wire:model.live="selectAll">
                                                    <label class="custom-control-label" for="uid-all"></label>
                                                </div>
                                            </th>
                                            <th>Pemohon</th>
                                            <th>
                                                <span class="d-inline-flex align-items-center gap-1">
                                                    <span>Jenis / Prioritas</span>
                                                    <x-custom.tooltip-hint text="Kategori permohonan (Role atau Permission) beserta tingkat urgensi penanganannya." />
                                                </span>
                                            </th>
                                            <th>
                                                <span class="d-inline-flex align-items-center gap-1">
                                                    <span>Alasan (Justification)</span>
                                                    <x-custom.tooltip-hint text="Penjelasan kebutuhan kerja yang diajukan pemohon untuk mendapatkan hak akses." />
                                                </span>
                                            </th>
                                            <th>Tanggal</th>
                                            <th class="text-center">Status</th>
                                            <th class="text-end pe-4">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($data as $req)
                                            @php
                                                $pColor = match ($req->priority) {
                                                    'urgent' => 'danger',
                                                    'high' => 'warning',
                                                    'low' => 'secondary',
                                                    default => 'primary',
                                                };
                                            @endphp
                                            <tr class="user-row-item" wire:key="{{ $req->id }}">
                                                <td class="ps-3">
                                                    <div class="custom-control custom-control-sm custom-checkbox notext">
                                                        <input type="checkbox" class="custom-control-input" id="uid{{ $req->id }}" wire:model.live="selected" value="{{ $req->id }}">
                                                        <label class="custom-control-label" for="uid{{ $req->id }}"></label>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="user-card">
                                                        <div class="user-avatar bg-info d-none d-sm-flex">
                                                            <span>{{ substr($req->requester?->name ?? 'U', 0, 2) }}</span>
                                                        </div>
                                                        <div class="user-info">
                                                            <span class="tb-lead">{{ $req->requester?->name ?? 'Unknown' }}</span>
                                                            <span>{{ $req->requester?->email ?? '-' }}</span>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge badge-dim bg-primary">{{ Str::upper($req->request_type) }}</span>
                                                    <div class="mt-1">
                                                        <span class="badge badge-dim bg-{{ $pColor }}">Prio: {{ Str::ucfirst($req->priority) }}</span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="text-muted small">{{ Str::limit($req->business_justification ?: $req->reason, 60) }}</span>
                                                </td>
                                                <td>
                                                    <span class="small">{{ $req->created_at->format('d M Y') }}</span>
                                                </td>
                                                <td class="text-center">
                                                    <x-custom.badge.live-status
                                                        :status="$req->status"
                                                        :label="Str::headline($req->status)"
                                                        :pulse="in_array($req->status, ['submitted', 'under_review', 'pending'], true)"
                                                        size="xs" />
                                                </td>
                                                <td class="text-end pe-4">
                                                    <a href="{{ route('admin.iam.access-requests.show', $req->id) }}"
                                                        class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-title="Buka rincian dan tinjau pengajuan hak akses ini"
                                                        aria-label="Lihat dan Review">
                                                        <em class="icon ni ni-eye"></em>
                                                    </a>
                                                </td>
                                            </tr>
                                        @empty
                                            <x-custom.table.empty-state
                                                colspan="7"
                                                icon="ni-inbox-in"
                                                title="Tidak ada pengajuan hak akses"
                                                description="Belum ada permohonan akses yang diajukan atau cocok dengan filter pencarian." />
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <x-custom.table.pagination :paginator="$data" />
                        </x-custom.table.card>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
