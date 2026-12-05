<div wire:init="loadDataInit">
    <div class="nk-content">
        <div class="container-fluid">
            <div class="nk-content-inner">
                <div class="nk-content-body">
                    <x-custom.table.executive-header
                        theme="cyan"
                        title="Manajemen Short URL"
                        badge="SHORT LINK EXTENSION"
                        icon="ni-link-alt"
                        tooltip="Kelola tautan pendek terverifikasi anti-SSRF, batas kedaluwarsa, dan statistik klik redirect (/s/{code})."
                        description="Buat, pantau hit klik, dan atur masa aktif tautan pendek internal maupun eksternal yang tervalidasi keamanan SSRF.">
                        <x-slot:actions>
                            @if ($canManage)
                                <x-custom.table.header-action-button
                                    wire-click="openCreateModal"
                                    wire-target="openCreateModal"
                                    variant="primary"
                                    icon="ni-plus"
                                    label="Buat Short URL"
                                    tooltip="Tambahkan tautan pendek baru dengan validasi URL aman" />
                            @endif
                        </x-slot:actions>
                    </x-custom.table.executive-header>

                    <x-custom.table.filter-panel-styles />

                    @if (! $readyToLoad)
                        <x-custom.shimmer.metric-cards :count="4" />
                        <x-custom.shimmer.table :rows="6" :cols="6" />
                    @else
                        <div class="row g-3 mb-4">
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card
                                    title="Total Tautan"
                                    :value="number_format($stats['total'])"
                                    subtitle="Seluruh short URL terdaftar"
                                    theme="indigo"
                                    icon="ni-link" />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card
                                    title="Tautan Aktif"
                                    :value="number_format($stats['active'])"
                                    subtitle="Siap diakses pengguna"
                                    theme="emerald"
                                    icon="ni-check-circle" />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card
                                    title="Kedaluwarsa"
                                    :value="number_format($stats['expired'])"
                                    subtitle="Tidak lagi mengalihkan"
                                    theme="rose"
                                    icon="ni-clock" />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card
                                    title="Total Klik"
                                    :value="number_format($stats['clicks'])"
                                    subtitle="Akumulasi kunjungan redirect"
                                    theme="cyan"
                                    icon="ni-growth" />
                            </div>
                        </div>

                        <div class="nk-block" x-data="{ showFilters: @entangle('showFilters') }">
                            <x-custom.table.card>
                                <x-custom.table.toolbar
                                    :show-search="true"
                                    search-model="search"
                                    search-placeholder="Cari kode short URL atau URL tujuan..."
                                    :show-filter="true"
                                    filter-target="showFilters"
                                    :filter-active-count="$this->getActiveFilterCount()"
                                    :show-display="true"
                                    :per-page="$perPage"
                                    :show-options="$show"
                                    :order="$order" />

                                <div x-show="showFilters" style="display: none;" x-transition>
                                    <x-custom.table.filter-panel :component="$this" title="Filter Short URL" icon="ni-filter-fill" />
                                </div>

                                <div class="p-0 card-inner table-responsive">
                                    <table class="table table-hover align-middle mb-0" style="min-width: 820px;">
                                        <thead class="user-table-head table-light text-muted small text-uppercase">
                                            <tr>
                                                <th class="ps-4">Kode &amp; Short Link</th>
                                                <th>URL Tujuan</th>
                                                <th class="text-center">Klik</th>
                                                <th class="text-center">Status</th>
                                                <th>Kedaluwarsa</th>
                                                <th class="text-end pe-4">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($records as $item)
                                                @php
                                                    $expired = $item->isExpired();
                                                    $shortLink = url('/s/'.$item->code);
                                                @endphp
                                                <tr wire:key="short-url-{{ $item->id }}">
                                                    <td class="ps-4">
                                                        <div class="fw-bold font-monospace text-primary">/s/{{ $item->code }}</div>
                                                        <div class="small text-muted">Oleh {{ $item->creator?->name ?? 'Sistem' }}</div>
                                                    </td>
                                                    <td style="max-width: 340px;">
                                                        <a href="{{ $shortLink }}" target="_blank" rel="noopener noreferrer"
                                                            class="text-dark text-decoration-none d-block text-truncate"
                                                            title="{{ $item->original_url }}">
                                                            {{ $item->original_url }}
                                                        </a>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge badge-soft-indigo rounded-pill px-2.5 py-1 fw-bold">
                                                            {{ number_format((int) $item->clicks_count) }}
                                                        </span>
                                                    </td>
                                                    <td class="text-center">
                                                        @if ($expired)
                                                            <x-custom.badge.live-status status="rose" :pulse="false" size="xs" label="Non-Aktif" />
                                                        @else
                                                            <x-custom.badge.live-status status="emerald" :pulse="true" size="xs" label="Aktif" />
                                                        @endif
                                                    </td>
                                                    <td class="small text-muted">
                                                        {{ $item->expires_at ? $item->expires_at->translatedFormat('d M Y, H:i') : 'Permanen' }}
                                                    </td>
                                                    <td class="text-end pe-4">
                                                        <div class="d-inline-flex align-items-center gap-1">
                                                            <a href="{{ $shortLink }}" target="_blank" rel="noopener noreferrer"
                                                                class="btn btn-xs btn-icon btn-outline-info rounded-circle"
                                                                data-bs-toggle="tooltip" data-bs-title="Buka tautan pendek">
                                                                <em class="icon ni ni-external"></em>
                                                            </a>
                                                            @if ($canManage)
                                                                <button type="button"
                                                                    class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                                                    wire:click="openEditModal({{ $item->id }})"
                                                                    wire:loading.attr="disabled"
                                                                    wire:target="openEditModal({{ $item->id }})"
                                                                    data-bs-toggle="tooltip" data-bs-title="Edit short URL">
                                                                    <span wire:loading.remove wire:target="openEditModal({{ $item->id }})"><em class="icon ni ni-edit"></em></span>
                                                                    <span wire:loading wire:target="openEditModal({{ $item->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                                </button>
                                                                <button type="button"
                                                                    class="btn btn-xs btn-icon {{ $expired ? 'btn-outline-success' : 'btn-outline-warning' }} rounded-circle"
                                                                    wire:click="toggleExpiration({{ $item->id }})"
                                                                    wire:loading.attr="disabled"
                                                                    wire:target="toggleExpiration({{ $item->id }})"
                                                                    data-bs-toggle="tooltip" data-bs-title="{{ $expired ? 'Aktifkan kembali' : 'Nonaktifkan tautan' }}">
                                                                    <span wire:loading.remove wire:target="toggleExpiration({{ $item->id }})"><em class="icon ni {{ $expired ? 'ni-check-circle' : 'ni-na' }}"></em></span>
                                                                    <span wire:loading wire:target="toggleExpiration({{ $item->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                                </button>
                                                                <button type="button"
                                                                    class="btn btn-xs btn-icon btn-outline-danger rounded-circle"
                                                                    wire:click="deleteShortUrl({{ $item->id }})"
                                                                    wire:confirm="Yakin ingin menghapus Short URL /s/{{ $item->code }}?"
                                                                    wire:loading.attr="disabled"
                                                                    wire:target="deleteShortUrl({{ $item->id }})"
                                                                    data-bs-toggle="tooltip" data-bs-title="Hapus permanen">
                                                                    <span wire:loading.remove wire:target="deleteShortUrl({{ $item->id }})"><em class="icon ni ni-trash"></em></span>
                                                                    <span wire:loading wire:target="deleteShortUrl({{ $item->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                                </button>
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <x-custom.table.empty-state
                                                    colspan="6"
                                                    icon="ni-link-alt"
                                                    title="Belum ada Short URL"
                                                    description="Buat tautan pendek pertama Anda untuk mempersingkat URL dengan pelacakan klik otomatis." />
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>

                                <x-custom.table.pagination :paginator="$records" />
                            </x-custom.table.card>
                        </div>
                    @endif

                    @if ($showFormModal)
                        <div class="modal fade show d-block" id="modalShortUrlForm" tabindex="-1" role="dialog" style="background: rgba(15, 23, 42, 0.65); z-index: 1055;">
                            <div class="modal-dialog modal-dialog-centered" role="document">
                                <div class="modal-content border-0 shadow-lg rounded-4">
                                    <div class="modal-header border-bottom">
                                        <h5 class="modal-title fw-bold">
                                            <em class="icon ni ni-link-alt text-primary me-2"></em>{{ $editingId ? 'Ubah Short URL' : 'Buat Short URL Baru' }}
                                        </h5>
                                        <button type="button" class="btn-close" wire:click="closeFormModal" aria-label="Tutup"></button>
                                    </div>
                                    <form wire:submit.prevent="save">
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">URL Tujuan <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control @error('originalUrl') is-invalid @enderror"
                                                    wire:model.defer="originalUrl" placeholder="https://example.com/dokumen atau /dashboard" required>
                                                <div class="form-text">Harus menggunakan protokol HTTP/HTTPS publik atau path internal yang aman.</div>
                                                @error('originalUrl') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Kode Kustom (Opsional)</label>
                                                <div class="input-group">
                                                    <span class="input-group-text">/s/</span>
                                                    <input type="text" class="form-control @error('customCode') is-invalid @enderror"
                                                        wire:model.defer="customCode" placeholder="Kosongkan untuk kode acak" maxlength="32">
                                                </div>
                                                @error('customCode') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                            </div>
                                            <div class="mb-0">
                                                <label class="form-label fw-semibold">Kedaluwarsa Pada (Opsional)</label>
                                                <input type="datetime-local" class="form-control @error('expiresAt') is-invalid @enderror"
                                                    wire:model.defer="expiresAt">
                                                <div class="form-text">Kosongkan agar tautan aktif tanpa batas waktu.</div>
                                                @error('expiresAt') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-light" wire:click="closeFormModal">Batal</button>
                                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                                                <span wire:loading.remove wire:target="save">
                                                    <em class="icon ni ni-check me-1"></em>Simpan
                                                </span>
                                                <span wire:loading wire:target="save" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...
                                                </span>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
