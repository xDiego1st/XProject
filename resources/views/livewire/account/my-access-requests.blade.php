<div wire:init="loadDataInit">
    <div class="nk-content">
        <div class="container-fluid">
            <div class="nk-content-inner">
                <div class="nk-content-body">
                    <x-custom.table.executive-header
                        theme="indigo"
                        title="Pengajuan Hak Akses Saya"
                        badge="SELF-SERVICE IAM PORTAL"
                        icon="ni-shield-check"
                        tooltip="Ajukan permintaan hak akses (izin atau peran) sementara maupun permanen dengan alasan bisnis yang terdokumentasi."
                        description="Kelola dan pantau status permohonan hak akses Anda secara mandiri dengan mekanisme persetujuan kontrol ganda (dual-control).">
                        <x-slot:actions>
                            <x-custom.table.header-action-button
                                wire-click="openCreateModal"
                                wire-target="openCreateModal"
                                variant="primary"
                                icon="ni-plus"
                                label="Ajukan Hak Akses"
                                tooltip="Buat permohonan hak akses baru untuk ditinjau Administrator" />
                        </x-slot:actions>
                    </x-custom.table.executive-header>

                    @if (! $readyToLoad)
                        <x-custom.shimmer.metric-cards :count="4" />
                        <x-custom.shimmer.table :rows="5" :cols="6" />
                    @else
                        <div class="row g-3 mb-4">
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card
                                    title="Total Pengajuan"
                                    :value="number_format($stats['total'])"
                                    subtitle="Riwayat permohonan Anda"
                                    theme="indigo"
                                    icon="ni-file-docs" />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card
                                    title="Menunggu Tinjauan"
                                    :value="number_format($stats['pending'])"
                                    subtitle="Dalam antrean reviewer"
                                    theme="amber"
                                    icon="ni-clock" />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card
                                    title="Disetujui"
                                    :value="number_format($stats['approved'])"
                                    subtitle="Hak akses telah diberikan"
                                    theme="emerald"
                                    icon="ni-check-circle" />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-custom.cards.metric-card
                                    title="Ditolak"
                                    :value="number_format($stats['rejected'])"
                                    subtitle="Perlu revisi / alasan lain"
                                    theme="rose"
                                    icon="ni-cross-circle" />
                            </div>
                        </div>

                        <x-custom.table.card>
                            <div class="card-inner py-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="fw-semibold small text-muted text-uppercase">Filter Status:</span>
                                    <div class="btn-group btn-group-sm" role="group">
                                        @foreach (['' => 'Semua', 'submitted' => 'Diajukan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'] as $stVal => $stLabel)
                                            <button type="button"
                                                wire:click="$set('statusFilter', '{{ $stVal }}')"
                                                class="btn {{ $statusFilter === $stVal ? 'btn-primary' : 'btn-outline-secondary' }}">
                                                {{ $stLabel }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="p-0 card-inner table-responsive">
                                <table class="table table-hover align-middle mb-0" style="min-width: 780px;">
                                    <thead class="user-table-head table-light text-muted small text-uppercase">
                                        <tr>
                                            <th class="ps-4">ID &amp; Tipe</th>
                                            <th>Target Hak Akses</th>
                                            <th>Durasi &amp; Masa Berlaku</th>
                                            <th>Status</th>
                                            <th>Alasan &amp; Catatan Reviewer</th>
                                            <th class="text-end pe-4">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($requests as $req)
                                            @php
                                                $statusBadge = match ($req->status) {
                                                    'approved' => ['emerald', 'Disetujui'],
                                                    'rejected' => ['rose', 'Ditolak'],
                                                    'cancelled' => ['slate', 'Dibatalkan'],
                                                    default => ['amber', 'Menunggu Review'],
                                                };
                                                $targets = $req->requested_targets;
                                            @endphp
                                            <tr wire:key="my-req-{{ $req->id }}">
                                                <td class="ps-4">
                                                    <div class="fw-bold text-dark">#{{ $req->id }}</div>
                                                    <span class="badge badge-soft-indigo rounded-pill px-2 py-0.5 small">
                                                        {{ strtoupper($req->request_type) }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="d-flex flex-wrap gap-1">
                                                        @foreach ($targets as $t)
                                                            <code class="px-2 py-0.5 rounded bg-light border small">{{ $t }}</code>
                                                        @endforeach
                                                    </div>
                                                    <div class="small text-muted mt-1">
                                                        Diajukan {{ $req->created_at?->diffForHumans() }}
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold small text-dark">{{ strtoupper((string) ($req->requested_duration ?? 'permanent')) }}</div>
                                                    <div class="small text-muted">
                                                        {{ $req->requested_expires_at ? 'Hingga '.$req->requested_expires_at->translatedFormat('d M Y H:i') : 'Tanpa kedaluwarsa' }}
                                                    </div>
                                                </td>
                                                <td>
                                                    <x-custom.badge.live-status :status="$statusBadge[0]" :pulse="$req->status === 'submitted'" size="xs" :label="$statusBadge[1]" />
                                                </td>
                                                <td style="max-width: 280px;">
                                                    <div class="small text-dark text-truncate" title="{{ $req->business_justification ?? $req->reason }}">
                                                        {{ $req->business_justification ?? $req->reason }}
                                                    </div>
                                                    @if ($req->reviewer_notes)
                                                        <div class="small text-muted mt-1">
                                                            <strong>Reviewer:</strong> {{ $req->reviewer_notes }}
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="text-end pe-4">
                                                    @if (in_array($req->status, ['submitted', 'pending', 'under_review'], true))
                                                        <button type="button"
                                                            class="btn btn-xs btn-outline-danger rounded-pill px-2.5"
                                                            wire:click="cancelRequest({{ $req->id }})"
                                                            wire:confirm="Yakin ingin membatalkan pengajuan hak akses ini?"
                                                            wire:loading.attr="disabled"
                                                            wire:target="cancelRequest({{ $req->id }})">
                                                            <span wire:loading.remove wire:target="cancelRequest({{ $req->id }})">Batalkan</span>
                                                            <span wire:loading wire:target="cancelRequest({{ $req->id }})" style="display: none;">
                                                                <span class="spinner-border spinner-border-sm"></span>
                                                            </span>
                                                        </button>
                                                    @else
                                                        <span class="text-muted small">—</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <x-custom.table.empty-state
                                                colspan="6"
                                                icon="ni-shield-check"
                                                title="Belum ada pengajuan hak akses"
                                                description="Klik tombol Ajukan Hak Akses untuk meminta peran atau izin tambahan sesuai kebutuhan pekerjaan Anda." />
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <x-custom.table.pagination :paginator="$requests" />
                        </x-custom.table.card>
                    @endif

                    @if ($showCreateModal)
                        <div class="modal fade show d-block" id="modalMyAccessRequest" tabindex="-1" role="dialog" style="background: rgba(15, 23, 42, 0.65); z-index: 1055;">
                            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                                <div class="modal-content border-0 shadow-lg rounded-4">
                                    <div class="modal-header border-bottom">
                                        <h5 class="modal-title fw-bold">
                                            <em class="icon ni ni-shield-check text-primary me-2"></em>Ajukan Permohonan Hak Akses
                                        </h5>
                                        <button type="button" class="btn-close" wire:click="closeCreateModal" aria-label="Tutup"></button>
                                    </div>
                                    <form wire:submit.prevent="submitRequest">
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-md-4">
                                                    <label class="form-label fw-semibold">Tipe Permohonan <span class="text-danger">*</span></label>
                                                    <select class="form-select" wire:model.live="requestType">
                                                        <option value="permission">Izin Spesifik (Permission)</option>
                                                        <option value="role">Peran Jabatan (Role)</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label fw-semibold">Durasi Akses <span class="text-danger">*</span></label>
                                                    <select class="form-select" wire:model="requestedDuration">
                                                        <option value="24h">24 Jam (Sementara)</option>
                                                        <option value="7d">7 Hari</option>
                                                        <option value="30d">30 Hari</option>
                                                        <option value="90d">90 Hari</option>
                                                        <option value="permanent">Permanen</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label fw-semibold">Prioritas <span class="text-danger">*</span></label>
                                                    <select class="form-select" wire:model="priority">
                                                        <option value="low">Rendah</option>
                                                        <option value="normal">Normal</option>
                                                        <option value="high">Tinggi / Mendesak</option>
                                                    </select>
                                                </div>

                                                @if ($requestType === 'role')
                                                    <div class="col-12">
                                                        <label class="form-label fw-semibold">Pilih Peran (Role) <span class="text-danger">*</span></label>
                                                        <div wire:ignore wire:key="req-role-select-{{ $this->getId() }}">
                                                            <select id="reqRoleSelect_{{ $this->getId() }}"
                                                                class="form-select js-select2"
                                                                data-search="on"
                                                                data-dropdown-parent="#modalMyAccessRequest"
                                                                data-placeholder="Cari peran yang diajukan..."
                                                                wire:model="selectedRoleTarget"
                                                                data-csp-selectbox-id="reqRoleSelect_{{ $this->getId() }}"
                                                                data-csp-selectbox-model="selectedRoleTarget">
                                                                <option value="">— Pilih Role —</option>
                                                                @foreach ($this->availableRoles as $rName => $rLabel)
                                                                    <option value="{{ $rName }}">{{ $rLabel }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        @error('selectedRoleTarget') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                                    </div>
                                                @else
                                                    <div class="col-12">
                                                        <label class="form-label fw-semibold">Pilih Izin (Permission) <span class="text-danger">*</span></label>
                                                        <div wire:ignore wire:key="req-perm-select-{{ $this->getId() }}">
                                                            <select id="reqPermSelect_{{ $this->getId() }}"
                                                                class="form-select js-select2"
                                                                multiple
                                                                data-search="on"
                                                                data-dropdown-parent="#modalMyAccessRequest"
                                                                data-placeholder="Cari dan pilih satu atau lebih izin..."
                                                                wire:model="selectedTargets"
                                                                data-csp-selectbox-id="reqPermSelect_{{ $this->getId() }}"
                                                                data-csp-selectbox-model="selectedTargets">
                                                                @foreach ($this->availablePermissions as $pName => $pLabel)
                                                                    <option value="{{ $pName }}">{{ $pLabel }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        @error('selectedTargets') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                                    </div>
                                                @endif

                                                <div class="col-12">
                                                    <label class="form-label fw-semibold">Justifikasi Kebutuhan Bisnis <span class="text-danger">*</span></label>
                                                    <textarea class="form-control @error('businessJustification') is-invalid @enderror"
                                                        wire:model.defer="businessJustification" rows="3" maxlength="1000" required
                                                        placeholder="Jelaskan secara ringkas mengapa Anda memerlukan hak akses ini dan lingkup pekerjaannya..."></textarea>
                                                    @error('businessJustification') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-light" wire:click="closeCreateModal">Batal</button>
                                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="submitRequest">
                                                <span wire:loading.remove wire:target="submitRequest">
                                                    <em class="icon ni ni-send me-1"></em>Kirim Pengajuan
                                                </span>
                                                <span wire:loading wire:target="submitRequest" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm me-1"></span>Mengirim...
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
