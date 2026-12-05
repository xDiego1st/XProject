<div class="storage-center">
    <div class="card user-mgmt-card shadow-sm border-0 position-relative" x-data="{ showSearch: false, showFilters: false }">
        <!-- Micro Loading Progress -->
        <div wire:loading.delay.shortest wire:target="gotoPage, previousPage, nextPage, perPage, textSearch, sortBy, sortDirection, filterSize, filterDateRange" style="display: none;" class="table-micro-progress"></div>

        <div class="card-inner-group">
            <div class="card-inner position-relative py-3 border-bottom">
                <div class="card-title-group flex-wrap gap-2 align-items-center justify-content-between">
                    <div class="card-tools">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stat-icon-wrap bg-grad-info shadow-sm" style="width: 44px; height: 44px; border-radius: 12px; background: linear-gradient(135deg, #0ea5e9, #0284c7);">
                                <em class="icon ni ni-server fs-20px text-white"></em>
                            </div>
                            <div>
                                <h5 class="title text-dark fw-bold mb-0 d-inline-flex align-items-center gap-1.5">
                                    <span>Berkas Raksasa (Large Files)</span>
                                    <x-custom.tooltip-hint text="Daftar berkas berukuran lebih dari 10 MB yang memakan porsi kapasitas disk paling besar di server." />
                                </h5>
                                <p class="text-soft fs-12px mb-0">File berukuran lebih dari 10MB di penyimpanan utama server.</p>
                            </div>
                        </div>
                    </div>
                    <div class="card-tools">
                        <div class="d-flex align-items-center gap-1">
                            <!-- Search Toggle -->
                            <button type="button"
                                class="btn btn-icon btn-trigger {{ !empty($textSearch) ? 'text-primary' : 'text-secondary' }}"
                                @click.prevent="toggleSearchAndFocus($data, $refs.searchInput)"
                                title="Pencarian File">
                                <em class="icon ni ni-search fs-16px"></em>
                            </button>

                            <!-- Filter Toggle -->
                            <button type="button" @click.prevent="showFilters = !showFilters"
                                class="btn btn-icon btn-trigger {{ $showFilters ? 'text-primary bg-primary-dim' : 'text-secondary' }}"
                                title="Filter Rentang">
                                <em class="icon ni ni-filter fs-16px"></em>
                            </button>

                            <!-- Settings Dropdown -->
                            <div class="dropdown">
                                <a href="#" class="btn btn-icon btn-trigger text-secondary" data-bs-toggle="dropdown" title="Pengaturan Tampilan">
                                    <em class="icon ni ni-setting fs-16px"></em>
                                </a>
                                <div class="dropdown-menu dropdown-menu-xs dropdown-menu-end shadow-sm" style="border-radius: 12px;">
                                    <ul class="link-check border-bottom pb-1 mb-1">
                                        <li><span class="text-muted fs-11px fw-bold text-uppercase px-3">Tampilkan Baris</span></li>
                                        @foreach ($show as $sh)
                                            <li class="{{ $perPage == $sh ? 'active' : '' }}">
                                                <a href="#" wire:click.prevent="$set('perPage', {{ $sh }})">{{ $sh }} Baris</a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>

                            <!-- Refresh Button -->
                            <button type="button" wire:click.prevent="$dispatch('refreshtable')" class="btn btn-icon btn-trigger text-success" title="Refresh Data">
                                <em class="icon ni ni-redo fs-16px"></em>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Expandable Search Input -->
                <div class="w-100 mt-2 pt-2 border-top" x-show="showSearch" x-transition x-cloak>
                    <div class="form-control-wrap position-relative w-100">
                        <div class="form-icon form-icon-left text-primary ps-2">
                            <em class="icon ni ni-search fs-18px"></em>
                        </div>
                        <input type="text" x-ref="searchInput"
                            wire:model.live.debounce.350ms="textSearch"
                            class="form-control form-control-md rounded-pill ps-5 pe-5 border-primary shadow-sm storage-surface-input w-100"
                            placeholder="Cari berdasarkan nama file..."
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

            <!-- Filter Panel Component -->
            <div x-show="showFilters" style="display: none;" x-transition>
                <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Berkas Raksasa" icon="ni-folder" />
            </div>

            <!-- Table -->
            <div class="p-0 card-inner table-responsive nk-tb-scrollable table-min-height-card">
                <table class="table table-hover align-middle mb-0" style="min-width: 720px;">
                    <thead class="user-table-head">
                        <tr>
                            <th class="ps-4">Nama File</th>
                            <th>Lokasi Path</th>
                            <th width="130" class="text-center">Ukuran</th>
                            <th width="170">Modifikasi Terakhir</th>
                            <th width="130" class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data as $item)
                            @php
                                $isLogFile = str_ends_with(strtolower($item['filename']), '.log')
                                    && str_contains(str_replace('\\', '/', $item['path']), '/logs/');
                            @endphp
                            <tr class="user-row-item" wire:key="file-{{ $item['id'] }}">
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="user-avatar user-avatar-xs bg-info-dim text-info rounded-2 flex-shrink-0">
                                            <em class="icon ni ni-file"></em>
                                        </div>
                                        <span class="fw-bold text-dark fs-13px">{{ $item['filename'] }}</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="text-soft fs-12px font-monospace">{{ str_replace(base_path(), '', $item['path']) }}</span>
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill px-2.5 py-1 fw-bold fs-11px {{ $item['size'] > 50000000 ? 'bg-danger-dim text-danger' : 'bg-info-dim text-info' }}">
                                        {{ $item['size_human'] }}
                                    </span>
                                </td>
                                <td>
                                    <span class="text-soft fs-12px">{{ date('d M Y, H:i', strtotime($item['date'])) }}</span>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        @if ($isLogFile)
                                            <a href="{{ route('admin.system.logs.index', ['file' => $item['filename']]) }}"
                                                wire:navigate
                                                data-bs-toggle="tooltip"
                                                data-bs-title="Buka di pembaca log aman dengan penyensoran data sensitif"
                                                class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                                title="Baca Log Secara Aman">
                                                <em class="icon ni ni-eye"></em>
                                            </a>
                                        @else
                                            <span class="badge storage-meta-badge border rounded-pill px-2 py-0.5 fs-11px fw-semibold"
                                                data-bs-toggle="tooltip"
                                                data-bs-title="Pratinjau langsung dinonaktifkan demi keamanan berkas server">
                                                <em class="icon ni ni-shield-check me-1 text-primary"></em>Protected
                                            </span>
                                        @endif
                                        <button type="button"
                                            wire:click.prevent="$dispatch('deleteStorageFile-large', { hash: '{{ $item['id'] }}', category: 'large' })"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="Hapus berkas berukuran besar ini dari disk server"
                                            class="btn btn-xs btn-icon btn-outline-danger rounded-circle"
                                            title="Hapus File"
                                            aria-label="Hapus File">
                                            <em class="icon ni ni-trash"></em>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-custom.table.empty-state
                                colspan="5"
                                icon="ni-check-circle"
                                title="Tidak Ada File Raksasa"
                                description="Tidak ada berkas yang melampaui ukuran ambang batas 10 MB." />
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Footer Pagination -->
            <x-custom.table.pagination :paginator="$data" page-name="largePage" />
        </div>
    </div>
</div>
