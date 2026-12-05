<div wire:init="loadDataInit">
    <div class="nk-content">
        <div class="container-fluid">
            <div class="nk-content-inner">
                <div class="nk-content-body">
                    <x-custom.table.executive-header
                        theme="amber"
                        title="Announcement Center"
                        badge="IN-APP SYSTEM BROADCAST"
                        icon="ni-bell-fill"
                        tooltip="Kelola pengumuman in-app terjadwal dengan target role, severity, dan sanitasi HTML aman."
                        description="Publikasikan banner pemeliharaan, rilis fitur, atau peringatan operasional terjadwal untuk seluruh atau sebagian role pengguna.">
                        <x-slot:actions>
                            @if ($canManage)
                                <x-custom.table.header-action-button
                                    wire-click="openCreateModal"
                                    wire-target="openCreateModal"
                                    variant="primary"
                                    icon="ni-plus"
                                    label="Buat Pengumuman"
                                    tooltip="Buat pengumuman banner in-app terjadwal baru" />
                            @endif
                        </x-slot:actions>
                    </x-custom.table.executive-header>

                    <x-custom.table.filter-panel-styles />

                    @if (! $readyToLoad)
                        <x-custom.shimmer.metric-cards :count="4" />
                        <x-custom.shimmer.table :rows="5" :cols="6" />
                    @else
                        <div class="row g-3 mb-4">
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card
                                    title="Total Pengumuman"
                                    :value="number_format($stats['total'])"
                                    subtitle="Seluruh arsip pengumuman"
                                    theme="indigo"
                                    icon="ni-bell" />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card
                                    title="Sedang Tayang"
                                    :value="number_format($stats['active'])"
                                    subtitle="Aktif dalam jendela jadwal"
                                    theme="emerald"
                                    icon="ni-check-circle" />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card
                                    title="Terjadwal"
                                    :value="number_format($stats['scheduled'])"
                                    subtitle="Menunggu waktu tayang"
                                    theme="amber"
                                    icon="ni-calendar" />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card
                                    title="Peringatan Kritis"
                                    :value="number_format($stats['critical'])"
                                    subtitle="Severity Danger aktif"
                                    theme="rose"
                                    icon="ni-alert-fill" />
                            </div>
                        </div>

                        <div class="nk-block" x-data="{ showFilters: @entangle('showFilters') }">
                            <x-custom.table.card>
                                <x-custom.table.toolbar
                                    :show-search="true"
                                    search-model="search"
                                    search-placeholder="Cari judul atau isi pengumuman..."
                                    :show-filter="true"
                                    filter-target="showFilters"
                                    :filter-active-count="$this->getActiveFilterCount()"
                                    :show-display="true"
                                    :per-page="$perPage"
                                    :show-options="$show"
                                    :order="$order" />

                                <div x-show="showFilters" style="display: none;" x-transition>
                                    <x-custom.table.filter-panel :component="$this" title="Filter Pengumuman" icon="ni-filter-fill" />
                                </div>

                                <div class="p-0 card-inner table-responsive">
                                    <table class="table table-hover align-middle mb-0" style="min-width: 820px;">
                                        <thead class="user-table-head table-light text-muted small text-uppercase">
                                            <tr>
                                                <th class="ps-4">Judul &amp; Ringkasan</th>
                                                <th class="text-center">Severity</th>
                                                <th>Target Role</th>
                                                <th>Jadwal Tayang</th>
                                                <th class="text-center">Status</th>
                                                <th class="text-end pe-4">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($records as $item)
                                                @php
                                                    $sevColor = match ($item->severity) {
                                                        'success' => 'emerald',
                                                        'warning' => 'amber',
                                                        'danger' => 'rose',
                                                        default => 'indigo',
                                                    };
                                                @endphp
                                                <tr wire:key="ann-row-{{ $item->id }}">
                                                    <td class="ps-4" style="max-width: 300px;">
                                                        <div class="fw-bold text-dark">{{ $item->title }}</div>
                                                        <div class="small text-muted text-truncate">{{ strip_tags((string) $item->body) }}</div>
                                                    </td>
                                                    <td class="text-center">
                                                        <x-custom.badge.live-status :status="$sevColor" :pulse="false" size="xs" :label="strtoupper($item->severity)" />
                                                    </td>
                                                    <td>
                                                        @if (empty($item->target_roles))
                                                            <span class="badge badge-soft-indigo rounded-pill px-2 py-0.5 small">Semua Role</span>
                                                        @else
                                                            <div class="d-flex flex-wrap gap-1">
                                                                @foreach ($item->target_roles as $r)
                                                                    <span class="badge bg-light text-dark border rounded-pill px-2 py-0.5 small">{{ $r }}</span>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td class="small text-muted">
                                                        <div>Mulai: {{ $item->starts_at ? $item->starts_at->translatedFormat('d M Y H:i') : 'Segera' }}</div>
                                                        <div>Selesai: {{ $item->ends_at ? $item->ends_at->translatedFormat('d M Y H:i') : 'Tanpa batas' }}</div>
                                                    </td>
                                                    <td class="text-center">
                                                        @if ($item->isCurrentlyScheduled())
                                                            <x-custom.badge.live-status status="emerald" :pulse="true" size="xs" label="Tayang" />
                                                        @elseif ($item->is_active)
                                                            <x-custom.badge.live-status status="amber" :pulse="false" size="xs" label="Terjadwal" />
                                                        @else
                                                            <x-custom.badge.live-status status="slate" :pulse="false" size="xs" label="Non-Aktif" />
                                                        @endif
                                                    </td>
                                                    <td class="text-end pe-4">
                                                        @if ($canManage)
                                                            <div class="d-inline-flex align-items-center gap-1">
                                                                <button type="button"
                                                                    class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                                                    wire:click="openEditModal({{ $item->id }})"
                                                                    wire:loading.attr="disabled"
                                                                    wire:target="openEditModal({{ $item->id }})"
                                                                    data-bs-toggle="tooltip" data-bs-title="Ubah pengumuman">
                                                                    <span wire:loading.remove wire:target="openEditModal({{ $item->id }})"><em class="icon ni ni-edit"></em></span>
                                                                    <span wire:loading wire:target="openEditModal({{ $item->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                                </button>
                                                                <button type="button"
                                                                    class="btn btn-xs btn-icon {{ $item->is_active ? 'btn-outline-warning' : 'btn-outline-success' }} rounded-circle"
                                                                    wire:click="toggleActive({{ $item->id }})"
                                                                    wire:loading.attr="disabled"
                                                                    wire:target="toggleActive({{ $item->id }})"
                                                                    data-bs-toggle="tooltip" data-bs-title="{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                                    <span wire:loading.remove wire:target="toggleActive({{ $item->id }})"><em class="icon ni {{ $item->is_active ? 'ni-pause' : 'ni-play' }}"></em></span>
                                                                    <span wire:loading wire:target="toggleActive({{ $item->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                                </button>
                                                                <button type="button"
                                                                    class="btn btn-xs btn-icon btn-outline-danger rounded-circle"
                                                                    wire:click="deleteAnnouncement({{ $item->id }})"
                                                                    wire:confirm="Yakin ingin menghapus pengumuman ini?"
                                                                    wire:loading.attr="disabled"
                                                                    wire:target="deleteAnnouncement({{ $item->id }})"
                                                                    data-bs-toggle="tooltip" data-bs-title="Hapus pengumuman">
                                                                    <span wire:loading.remove wire:target="deleteAnnouncement({{ $item->id }})"><em class="icon ni ni-trash"></em></span>
                                                                    <span wire:loading wire:target="deleteAnnouncement({{ $item->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                                </button>
                                                            </div>
                                                        @else
                                                            <span class="text-muted small">—</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <x-custom.table.empty-state
                                                    colspan="6"
                                                    icon="ni-bell"
                                                    title="Belum ada pengumuman sistem"
                                                    description="Buat pengumuman pertama untuk menyiarkan informasi penting secara terjadwal kepada pengguna." />
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>

                                <x-custom.table.pagination :paginator="$records" />
                            </x-custom.table.card>
                        </div>
                    @endif

                    @if ($showFormModal)
                        <div class="modal fade show d-block" id="modalAnnouncementForm" tabindex="-1" role="dialog" style="background: rgba(15, 23, 42, 0.65); z-index: 1055;">
                            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                                <div class="modal-content border-0 shadow-lg rounded-4">
                                    <div class="modal-header border-bottom">
                                        <h5 class="modal-title fw-bold">
                                            <em class="icon ni ni-bell-fill text-warning me-2"></em>{{ $editingId ? 'Ubah Pengumuman' : 'Buat Pengumuman Baru' }}
                                        </h5>
                                        <button type="button" class="btn-close" wire:click="closeFormModal" aria-label="Tutup"></button>
                                    </div>
                                    <form wire:submit.prevent="save">
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-md-8">
                                                    <label class="form-label fw-semibold">Judul Pengumuman <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control @error('title') is-invalid @enderror"
                                                        wire:model.defer="title" maxlength="180" required>
                                                    @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label fw-semibold">Severity <span class="text-danger">*</span></label>
                                                    <select class="form-select" wire:model="severity">
                                                        @foreach ($this->severityOptions as $sevKey => $sevLabel)
                                                            <option value="{{ $sevKey }}">{{ $sevLabel }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label fw-semibold">Isi Pesan <span class="text-danger">*</span></label>
                                                    <textarea class="form-control @error('body') is-invalid @enderror"
                                                        wire:model.defer="body" rows="3" maxlength="3000" required
                                                        placeholder="Tulis isi pengumuman (HTML dasar aman didukung dan disanitasi otomatis)..."></textarea>
                                                    @error('body') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label fw-semibold">Target Role (Kosongkan untuk Semua Pengguna)</label>
                                                    <div wire:ignore wire:key="ann-roles-select-{{ $this->getId() }}">
                                                        <select id="annTargetRoles_{{ $this->getId() }}"
                                                            class="form-select js-select2"
                                                            multiple
                                                            data-search="on"
                                                            data-dropdown-parent="#modalAnnouncementForm"
                                                            data-placeholder="Semua Role"
                                                            wire:model="targetRoles"
                                                            data-csp-selectbox-id="annTargetRoles_{{ $this->getId() }}"
                                                            data-csp-selectbox-model="targetRoles">
                                                            @foreach ($this->roleOptions as $rName => $rLabel)
                                                                <option value="{{ $rName }}">{{ $rLabel }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-semibold">Mulai Tayang (Opsional)</label>
                                                    <input type="datetime-local" class="form-control" wire:model.defer="startsAt">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-semibold">Berakhir Pada (Opsional)</label>
                                                    <input type="datetime-local" class="form-control @error('endsAt') is-invalid @enderror" wire:model.defer="endsAt">
                                                    @error('endsAt') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-md-5">
                                                    <label class="form-label fw-semibold">Label Tombol Aksi (Opsional)</label>
                                                    <input type="text" class="form-control" wire:model.defer="actionLabel" placeholder="Contoh: Baca Panduan">
                                                </div>
                                                <div class="col-md-7">
                                                    <label class="form-label fw-semibold">URL Tombol Aksi (Opsional)</label>
                                                    <input type="text" class="form-control @error('actionUrl') is-invalid @enderror" wire:model.defer="actionUrl" placeholder="/dashboard atau https://...">
                                                    @error('actionUrl') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" id="annDismissible" wire:model="isDismissible">
                                                        <label class="form-check-label" for="annDismissible">Pengguna dapat menutup banner (Dismissible)</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" id="annActive" wire:model="isActive">
                                                        <label class="form-check-label" for="annActive">Status Aktif</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-light" wire:click="closeFormModal">Batal</button>
                                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                                                <span wire:loading.remove wire:target="save">
                                                    <em class="icon ni ni-check me-1"></em>Simpan Pengumuman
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
