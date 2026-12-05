<div class="container-fluid" wire:init="loadDataInit" @if($readyToLoad && $hasActiveUploads) wire:poll.visible.5s @endif>
    <div class="nk-content-inner">
        <div class="nk-content-body">
            <x-custom.table.executive-header
                theme="sky"
                :status-label="($hasActiveUploads ?? false) ? 'Uploading Live' : 'Queue Ready'"
                :status-color="($hasActiveUploads ?? false) ? 'cyan' : 'emerald'"
                title="Upload Queue Monitor"
                badge="Async Cloud Transfer"
                icon="ni-upload-cloud"
                tooltip="Pemantau antrean pengiriman arsip ke penyimpanan awan. Jika ada pengiriman yang gagal karena gangguan jaringan, Anda dapat menekan tombol Retry untuk mengunggah ulang."
                description="Pantau progres unggahan arsip ke koneksi Cloud Storage.">
                <x-slot:actions>
                    <x-custom.table.header-action-button
                        href="{{ route('admin.system.storage.dashboard') }}"
                        wire:navigate
                        variant="ghost"
                        icon="ni-activity-round"
                        label="Cloud Health"
                        tooltip="Buka dasbor kesehatan dan pemakaian kuota penyimpanan awan"
                        data-bs-title="Buka dasbor kesehatan dan pemakaian kuota penyimpanan awan" />
                    <x-custom.table.header-action-button
                        href="{{ route('admin.system.storage.providers.index') }}"
                        wire:navigate
                        variant="primary"
                        icon="ni-cloud"
                        label="Connections"
                        tooltip="Kelola daftar koneksi penyedia penyimpanan awan"
                        data-bs-title="Kelola daftar koneksi penyedia penyimpanan awan" />
                </x-slot:actions>
            </x-custom.table.executive-header>

            @if (! $readyToLoad)
                <x-custom.shimmer.table :rows="6" :cols="5" />
            @else
                <div class="nk-block" x-data="{ showFilters: @entangle('showFilters'), showSearch: false }">
                    <div class="card card-bordered card-stretch">
                        <div class="card-inner-group">
                            <div class="card-inner position-relative card-tools-toggle">
                                <div class="card-title-group">
                                    <div class="card-tools">
                                        <span class="badge bg-secondary">Total {{ $data->total() }} Antrean</span>
                                    </div>
                                    <div class="card-tools me-n1">
                                        <ul class="btn-toolbar gx-1">
                                            <li>
                                                <a href="#" class="btn btn-icon text-warning" @click.prevent="showSearch = !showSearch"><em class="icon ni ni-search"></em></a>
                                            </li>
                                            <li class="btn-toolbar-sep"></li>
                                            <li>
                                                <div class="dropdown">
                                                    <a href="#" class="btn btn-trigger btn-icon dropdown-toggle" data-bs-toggle="dropdown">
                                                        <em class="icon ni ni-setting text-info"></em>
                                                    </a>
                                                    <div class="dropdown-menu dropdown-menu-xs dropdown-menu-end">
                                                        <ul class="link-check">
                                                            <li><span>Show</span></li>
                                                            @foreach ($show as $s)
                                                                <li class="{{ $perPage == $s ? 'active' : '' }}">
                                                                    <a href="#" wire:click.prevent="$set('perPage', {{ $s }})">{{ $s }}</a>
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    </div>
                                                </div>
                                            </li>
                                            <li>
                                                <a href="#" @click.prevent="showFilters = !showFilters" class="btn btn-trigger btn-icon {{ $showFilters ? 'text-primary bg-soft-primary' : 'text-secondary' }}" title="Show/Hide Filter">
                                                    <em class="icon ni ni-filter"></em>
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="card-search search-wrap" :class="{ 'active': showSearch }">
                                    <div class="card-body">
                                        <div class="search-content">
                                            <a href="#" class="search-back btn btn-icon" @click.prevent="showSearch = false"><em class="icon ni ni-arrow-left"></em></a>
                                            <input wire:model.live.debounce.300ms="textSearch" type="text" class="border-transparent form-control form-focus-none" placeholder="Cari remote/local path...">
                                            <button type="button" class="search-submit btn btn-icon"><em class="icon ni ni-search text-success"></em></button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div x-show="showFilters" style="display: none;" x-transition>
                                <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Antrean" icon="ni-filter-fill" />
                            </div>

                            <div class="p-0 card-inner table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="user-table-head text-muted small text-uppercase">
                                        <tr>
                                            <th class="ps-4">
                                                <span class="d-inline-flex align-items-center gap-1">
                                                    <span>Remote Path</span>
                                                    <x-custom.tooltip-hint text="Lokasi folder dan nama berkas tujuan di dalam server penyimpanan awan." />
                                                </span>
                                            </th>
                                            <th>Connection</th>
                                            <th>Size</th>
                                            <th>
                                                <span class="d-inline-flex align-items-center gap-1">
                                                    <span>Status</span>
                                                    <x-custom.tooltip-hint text="Status pengiriman berkas: Completed (berhasil tersimpan), Pending (menunggu giliran), atau Failed (gagal dan dapat dicoba ulang)." />
                                                </span>
                                            </th>
                                            <th>Completed At</th>
                                            <th class="text-end pe-4">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($data as $item)
                                            <tr wire:key="upload-{{ $item->id }}">
                                                <td class="ps-4">
                                                    <span class="fw-bold font-monospace fs-12px">{{ $item->remote_path ?: $item->local_path }}</span>
                                                </td>
                                                <td>
                                                    <span>{{ $item->connection->name ?? '-' }}</span>
                                                </td>
                                                <td>
                                                    <span>{{ number_format($item->size_bytes / 1048576, 2) }} MB</span>
                                                </td>
                                                <td>
                                                    <x-custom.badge.live-status
                                                        :status="$item->status === 'completed' ? 'success' : ($item->status === 'failed' ? 'danger' : 'warning')"
                                                        theme="light"
                                                        :label="ucfirst($item->status)"
                                                        size="xs" />
                                                </td>
                                                <td>
                                                    <span>{{ $item->completed_at ? $item->completed_at->format('d M Y H:i') : '-' }}</span>
                                                </td>
                                                <td class="text-end pe-4">
                                                    @if ($item->status === 'failed')
                                                        <button type="button"
                                                            class="btn btn-xs btn-outline-primary rounded-pill px-2.5 fw-semibold"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-title="Coba kirim ulang berkas yang gagal ini ke penyimpanan awan"
                                                            wire:click="retryUpload({{ $item->id }})"
                                                            wire:loading.attr="disabled"
                                                            wire:target="retryUpload({{ $item->id }})">
                                                            <span wire:loading.remove wire:target="retryUpload({{ $item->id }})">
                                                                <em class="icon ni ni-reload me-1"></em>Retry
                                                            </span>
                                                            <span wire:loading wire:target="retryUpload({{ $item->id }})" style="display: none;">
                                                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                                            </span>
                                                        </button>
                                                    @else
                                                        <span class="text-soft fs-12px">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <x-custom.table.empty-state
                                                colspan="6"
                                                icon="ni-layers"
                                                title="Belum ada antrean unggahan."
                                                description="Seluruh aktivitas unggahan arsip ke cloud storage akan muncul di tabel ini." />
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <x-custom.table.pagination :paginator="$data" />
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
