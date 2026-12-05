<div wire:init="loadDataInit">
    <div class="nk-content ">
        <div class="container-fluid">
            <div class="nk-content-inner">
                <div class="nk-content-body">
                    <x-custom.table.executive-header
                        theme="emerald"
                        title="Review Access Request #{{ $accessRequest->id }}"
                        badge="IAM ACCESS WORKFLOW"
                        icon="ni-file-check"
                        tooltip="Tinjau kelayakan permohonan hak akses yang diajukan pengguna beserta alasan kebutuhan kerjanya sebelum menyetujui atau menolak."
                        description="Diajukan pada {{ $accessRequest->created_at->format('d M Y, H:i') }} oleh {{ $accessRequest->requester?->name ?? 'Pemohon' }}.">
                        <x-slot:badges>
                            <x-custom.badge.live-status
                                :status="$accessRequest->status"
                                theme="light"
                                :pulse="in_array($accessRequest->status, ['submitted', 'under_review', 'pending'], true)"
                                :label="Str::headline($accessRequest->status)" />
                        </x-slot:badges>
                        <x-slot:actions>
                            <x-custom.table.header-action-button
                                href="{{ route('admin.iam.access-requests.index') }}"
                                wire:navigate
                                icon="ni-arrow-left"
                                label="Kembali"
                                tooltip="Kembali ke daftar pengajuan hak akses" />
                        </x-slot:actions>
                    </x-custom.table.executive-header>

                    @if (! $readyToLoad)
                        <x-custom.shimmer.cards-grid :count="2" />
                    @else
                    <div class="nk-block">
                        <div class="row g-4">
                            <!-- Data Pengajuan -->
                            <div class="col-lg-7">
                                <div class="card card-bordered h-100">
                                    <div class="card-inner">
                                        <div class="card-title-group mb-4">
                                            <div class="card-title">
                                                <h6 class="title">Rincian Pengajuan</h6>
                                            </div>
                                        </div>
                                        <div class="profile-ud-list">
                                            <div class="profile-ud-item">
                                                <div class="profile-ud wider">
                                                    <span class="profile-ud-label">Pemohon</span>
                                                    <span class="profile-ud-value">{{ $accessRequest->requester?->name ?? 'Unknown' }} ({{ $accessRequest->requester?->email ?? '-' }})</span>
                                                </div>
                                            </div>
                                            <div class="profile-ud-item">
                                                <div class="profile-ud wider">
                                                    <span class="profile-ud-label">Tipe Pengajuan</span>
                                                    <span class="profile-ud-value">{{ Str::upper($accessRequest->request_type) }}</span>
                                                </div>
                                            </div>
                                            <div class="profile-ud-item">
                                                <div class="profile-ud wider">
                                                    <span class="profile-ud-label d-inline-flex align-items-center gap-1">
                                                        <span>Akses Yang Diminta</span>
                                                        <x-custom.tooltip-hint text="Daftar peran (role) atau kode izin spesifik yang akan diberikan ke akun pemohon jika pengajuan ini disetujui." />
                                                    </span>
                                                    <span class="profile-ud-value">
                                                        @forelse($accessRequest->requested_targets as $item)
                                                            <span class="badge badge-dim bg-primary">{{ $item }}</span>
                                                        @empty
                                                            <span class="badge badge-dim bg-secondary">{{ $accessRequest->target_name ?: 'Tidak ada target' }}</span>
                                                        @endforelse
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="profile-ud-item">
                                                <div class="profile-ud wider">
                                                    <span class="profile-ud-label">Prioritas</span>
                                                    <span class="profile-ud-value">{{ Str::ucfirst($accessRequest->priority) }}</span>
                                                </div>
                                            </div>
                                            <div class="profile-ud-item">
                                                <div class="profile-ud wider">
                                                    <span class="profile-ud-label d-inline-flex align-items-center gap-1">
                                                        <span>Tenggat Waktu Akses</span>
                                                        <x-custom.tooltip-hint text="Batas masa berlaku hak akses. Jika memiliki tanggal tenggat, akses tambahan akan otomatis berakhir setelah tanggal tersebut." />
                                                    </span>
                                                    <span class="profile-ud-value">
                                                        @if($accessRequest->requested_expires_at)
                                                            {{ $accessRequest->requested_expires_at->format('d M Y') }}
                                                        @else
                                                            Selamanya
                                                        @endif
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mt-4">
                                            <h6 class="title mb-2 d-inline-flex align-items-center gap-1">
                                                <span>Business Justification / Alasan</span>
                                                <x-custom.tooltip-hint text="Penjelasan kebutuhan operasional dari pemohon mengapa hak akses ini diperlukan." />
                                            </h6>
                                            <div class="p-3 ar-note-box rounded-3 border">
                                                {{ $accessRequest->business_justification ?: $accessRequest->reason }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Proses Review -->
                            <div class="col-lg-5">
                                <div class="card card-bordered h-100">
                                    <div class="card-inner">
                                        <div class="card-title-group mb-4">
                                            <div class="card-title">
                                                <h6 class="title">Tindakan Review</h6>
                                            </div>
                                        </div>
                                        
                                        @if(in_array($accessRequest->status, ['submitted', 'under_review', 'pending'], true))
                                            <p class="text-soft mb-4">Sebagai Reviewer / Super Admin, Anda berhak menyetujui atau menolak permohonan hak akses ini.</p>
                                            
                                            <span class="d-block w-100"
                                                data-bs-toggle="tooltip"
                                                data-bs-title="Buka jendela keputusan untuk menyetujui atau menolak permohonan akses ini">
                                                <button type="button" class="btn btn-primary w-100 mb-3 rounded-pill" data-bs-toggle="modal" data-bs-target="#modalReview">
                                                    <em class="icon ni ni-check-round-cut me-1"></em><span>Tindak Lanjuti Pengajuan</span>
                                                </button>
                                            </span>
                                        @else
                                            <div class="alert alert-{{ $accessRequest->status === 'approved' ? 'success' : 'danger' }} mb-4">
                                                Pengajuan ini telah <strong>{{ $accessRequest->status }}</strong>.
                                            </div>
                                            <div class="profile-ud-list">
                                                <div class="profile-ud-item">
                                                    <div class="profile-ud wider">
                                                        <span class="profile-ud-label">Direview Oleh</span>
                                                        <span class="profile-ud-value">{{ $accessRequest->reviewer ? $accessRequest->reviewer->name : 'Sistem' }}</span>
                                                    </div>
                                                </div>
                                                <div class="profile-ud-item">
                                                    <div class="profile-ud wider">
                                                        <span class="profile-ud-label">Waktu Review</span>
                                                        <span class="profile-ud-value">{{ $accessRequest->reviewed_at ? $accessRequest->reviewed_at->format('d M Y, H:i') : '-' }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="mt-4">
                                                <h6 class="title mb-2">Catatan Reviewer</h6>
                                                <div class="p-3 ar-note-box border rounded-3">
                                                    {{ $accessRequest->reviewer_notes ?: 'Tidak ada catatan.' }}
                                                </div>
                                            </div>
                                        @endif
                                        
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Review -->
    @if(in_array($accessRequest->status, ['submitted', 'under_review', 'pending'], true))
    <div class="modal fade" id="modalReview" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content ar-modal-content rounded-4 border-0 shadow-lg overflow-hidden">
                <div class="modal-header ar-note-box border-bottom">
                    <h5 class="modal-title fw-bold">Review Keputusan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="form-group">
                        <label class="form-label fw-semibold" for="reviewerNotes">Catatan untuk Pemohon (Wajib jika ditolak)</label>
                        <div class="form-control-wrap">
                            <textarea class="form-control" id="reviewerNotes" wire:model="reviewerNotes" rows="3" placeholder="Berikan catatan, peringatan, atau alasan penolakan..."></textarea>
                        </div>
                        @error('reviewerNotes') <span class="text-danger small">{{ $message }}</span> @enderror
                    </div>
                    <div class="form-group mt-4 d-flex justify-content-between gap-2">
                        <button type="button"
                            class="btn btn-outline-danger rounded-pill px-4"
                            wire:click="reject"
                            wire:confirm="Yakin ingin menolak pengajuan ini?"
                            wire:loading.attr="disabled"
                            wire:target="reject"
                            data-bs-toggle="tooltip"
                            data-bs-title="Tolak permohonan akses dan kirimkan catatan alasan kepada pemohon">
                            <span wire:loading.remove wire:target="reject">Tolak (Reject)</span>
                            <span wire:loading wire:target="reject" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1"></span>Menolak...
                            </span>
                        </button>
                        <button type="button"
                            class="btn btn-success rounded-pill px-4"
                            wire:click="approve"
                            wire:confirm="Yakin ingin menyetujui pengajuan ini?"
                            wire:loading.attr="disabled"
                            wire:target="approve"
                            data-bs-toggle="tooltip"
                            data-bs-title="Setujui permohonan dan aktifkan hak akses untuk pemohon secara otomatis">
                            <span wire:loading.remove wire:target="approve">Setujui (Approve)</span>
                            <span wire:loading wire:target="approve" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1"></span>Menyetujui...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <style>
        .ar-modal-content {
            background: #ffffff;
        }
        .ar-note-box {
            background: #f8fafc;
            border-color: #e2e8f0;
            color: #1e293b;
        }
        .dark-mode .ar-modal-content,
        [data-theme="dark"] .ar-modal-content,
        [data-bs-theme="dark"] .ar-modal-content,
        html.dark-mode .ar-modal-content,
        body.dark-mode .ar-modal-content {
            background: #141c26 !important;
            border-color: #203247 !important;
            color: #cbd5e1 !important;
        }
        .dark-mode .ar-note-box,
        [data-theme="dark"] .ar-note-box,
        [data-bs-theme="dark"] .ar-note-box,
        html.dark-mode .ar-note-box,
        body.dark-mode .ar-note-box {
            background: #192534 !important;
            border-color: #2b3d52 !important;
            color: #e2e8f0 !important;
        }
    </style>
</div>
