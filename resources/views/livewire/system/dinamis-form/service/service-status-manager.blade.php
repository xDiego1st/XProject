<div class="nk-content-body sop-manager-page" wire:init="loadDataInit">
    {{-- Page Executive Header --}}
    <x-custom.table.executive-header
        theme="blue"
        title="Pengaturan Status & Alur SOP Layanan"
        statusLabel="Konfigurasi Alur SOP"
        badge="Satu Pintu SOP"
        icon="ni-network"
        tooltip="Atur urutan tahapan proses layanan, role eksekutor, syarat status asal, target SLA, revisi, dan notifikasi otomatis mulai dari pengajuan masuk hingga selesai atau ditolak."
        description="Kelola tahapan alur proses pengajuan, aturan role eksekutor, syarat status asal transisi, target SLA, dan otomasi tiap layanan.">
        <x-slot:actions>
            <x-custom.table.header-action-button
                icon="ni-arrow-left"
                label="Katalog Layanan"
                tooltip="Kembali ke halaman daftar Manajemen Katalog Layanan"
                variant="ghost"
                :href="route('admin.forms.services.index')" />

            @if ($canManage)
                <x-custom.table.header-action-button
                    icon="ni-plus-circle"
                    label="Tambah Status Baru"
                    tooltip="Tambahkan tahapan status baru ke dalam alur pengerjaan layanan"
                    variant="primary"
                    wireClick="createStatus"
                    wireTarget="createStatus"
                    loadingLabel="Membuka..." />
            @endif
        </x-slot:actions>

        @if ($canManage)
            <x-slot:moreActions>
                <x-custom.table.header-more-item
                    icon="ni-copy"
                    iconClass="text-primary"
                    label="Salin Alur dari Layanan Lain"
                    wireClick="openCloneModal"
                    wireTarget="openCloneModal"
                    loadingLabel="Membuka..."
                    data-bs-toggle="tooltip"
                    data-bs-placement="left"
                    data-bs-title="Salin seluruh tahapan status beserta aturan SOP dari layanan lain ke layanan ini" />
                <x-custom.table.header-more-item
                    icon="ni-undo"
                    iconClass="text-warning"
                    label="Reset Alur Standar"
                    wireTarget="resetToDefaultWorkflow"
                    loadingLabel="Mereset..."
                    @click.prevent="$confirmAction($wire, 'resetToDefaultWorkflow', null, 'Apakah Anda yakin ingin mengatur ulang status ke alur SOP standar sistem?', true)"
                    data-bs-toggle="tooltip"
                    data-bs-placement="left"
                    data-bs-title="Kembalikan tahapan status ke pengaturan bawaan standar sistem" />
            </x-slot:moreActions>
        @endif
    </x-custom.table.executive-header>

    @if (! $readyToLoad)
        <x-custom.shimmer.table :rows="6" :cols="7" />
    @else
        @php
            $progressStatuses = collect($statuses)
                ->filter(fn ($s) => strtolower($s['category'] ?? '') !== 'cancel')
                ->values();
            $terminalStatuses = collect($statuses)
                ->filter(fn ($s) => strtolower($s['category'] ?? '') === 'cancel')
                ->values();
            $iconColorMap = [
                'primary' => '#2563eb',
                'secondary' => '#475569',
                'info' => '#0284c7',
                'success' => '#059669',
                'warning' => '#d97706',
                'danger' => '#dc2626',
                'dark' => '#0f172a',
            ];
            $catStyleMap = static fn (string $cat): array => match (strtolower($cat)) {
                'diajukan' => ['pill' => 'sop-pill-soft-secondary', 'label' => 'Diajukan'],
                'diproses' => ['pill' => 'sop-pill-soft-primary', 'label' => 'Diproses'],
                'selesai' => ['pill' => 'sop-pill-soft-success', 'label' => 'Selesai'],
                'cancel' => ['pill' => 'sop-pill-soft-danger', 'label' => 'Cancel'],
                default => ['pill' => 'sop-pill-soft-secondary', 'label' => ucfirst($cat ?: 'Status')],
            };
        @endphp

        {{-- 1. Context & Target Service Selector Card --}}
        <div class="card sop-context-card">
            <div class="card-body p-4">
                <div class="row align-items-center g-3">
                    <div class="col-lg-7 min-w-0">
                        <div class="d-flex align-items-start gap-3 min-w-0">
                            <div class="sop-context-icon" aria-hidden="true">
                                <em class="icon ni ni-layers"></em>
                            </div>
                            <div class="min-w-0 flex-grow-1">
                                <div class="text-muted small text-uppercase fw-bold d-inline-flex align-items-center gap-1 mb-1" style="font-size: 11px; letter-spacing: 0.05em;">
                                    <span>Target Konfigurasi Layanan</span>
                                    <x-custom.tooltip-hint text="Menunjukkan layanan mana yang alur status SOP-nya sedang Anda kelola saat ini." />
                                </div>
                                <h5 class="fw-bold text-dark mb-2 text-break" style="line-height: 1.3;">{{ $serviceName }}</h5>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge sop-pill sop-pill-soft-indigo">
                                        <i class="fas fa-file-alt"></i>
                                        <span>Form: {{ $formName }}</span>
                                    </span>
                                    <span class="badge sop-pill sop-pill-soft-primary">
                                        <i class="fas fa-layer-group"></i>
                                        <span>{{ $progressStatuses->count() }} Tahap Progres</span>
                                    </span>
                                    <span class="badge sop-pill sop-pill-soft-danger">
                                        <i class="fas fa-ban"></i>
                                        <span>{{ $terminalStatuses->count() }} Terminal</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5 min-w-0">
                        <div class="sop-selector-panel">
                            <label class="form-label small fw-bold mb-2 d-inline-flex align-items-center gap-1 text-dark">
                                <i class="fas fa-filter text-primary"></i>
                                <span>Pilih Layanan untuk Dikelola</span>
                                <x-custom.tooltip-hint text="Biarkan kosong untuk mengatur alur standar umum seluruh layanan, atau pilih satu layanan spesifik untuk membuat alur SOP khusus." />
                            </label>
                            <x-custom.forms.select2
                                model="serviceId"
                                label="Pilih Layanan"
                                placeholder="Seluruh Layanan (Alur Standar Terpadu)"
                                :allow-clear="true"
                                :data="$availableServices" />
                            <small class="text-muted d-block mt-2" style="font-size: 11px;">
                                Kosongkan pilihan (klik tombol X) untuk kembali ke alur standar terpadu.
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Visual SOP Flowchart Card --}}
        <div class="card sop-flowchart-card status-flowchart-card">
            <div class="sop-card-header d-flex justify-content-between align-items-start align-items-md-center flex-wrap gap-3">
                <div class="min-w-0">
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <x-custom.badge.live-status color="emerald" theme="light" size="sm" :pulse="false" label="Alur Progresif SOP" />
                        <span class="text-muted small d-inline-flex align-items-center gap-1">
                            <span>Urutan Kiri ke Kanan</span>
                            <x-custom.tooltip-hint text="Bagan ini menggambarkan urutan perjalanan berkas dari tahap pertama di sebelah kiri hingga selesai di sebelah kanan. Gunakan tombol panah pada tiap kartu untuk mengubah urutan." />
                        </span>
                    </div>
                    <h6 class="fw-bold text-dark mb-1">Visualisasi Tahapan Alur Pelayanan</h6>
                    <p class="text-muted small mb-0">
                        Tahapan berurutan yang dilalui pengajuan pemohon hingga tuntas, beserta aturan role eksekutor, syarat status asal, dan target SLA.
                    </p>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="d-md-none">
                        <span class="badge sop-pill sop-pill-sm sop-pill-soft-secondary">
                            <i class="fas fa-arrows-alt-h"></i>
                            <span>Geser ke samping</span>
                        </span>
                    </span>
                    <span class="badge sop-pill sop-pill-sm sop-pill-soft-success">
                        <i class="fas fa-check-circle"></i>
                        <span>{{ count($statuses) }} Total Status Aktif</span>
                    </span>
                </div>
            </div>

            <div class="card-body p-4">
                {{-- Progressive Pipeline --}}
                <div class="sop-pipeline-wrapper">
                    <div class="sop-pipeline-track">
                        @forelse ($progressStatuses as $idx => $st)
                            @php
                                $tone = $st['color'] ?? 'primary';
                                $iconBg = $iconColorMap[$tone] ?? '#2563eb';
                                $origIdx = collect($statuses)->search(fn ($item) => $item['id'] == $st['id']);
                                $catInfo = $catStyleMap((string) ($st['category'] ?? 'diproses'));
                                $nodeRoles = is_array($st['allowed_roles'] ?? null)
                                    ? array_values(array_filter($st['allowed_roles'], static fn ($r): bool => is_string($r) && trim($r) !== '' && strtoupper(trim($r)) !== 'SUPER-ADMIN'))
                                    : [];
                                $nodeFromKeys = is_array($st['allowed_from_keys'] ?? null)
                                    ? array_values(array_filter($st['allowed_from_keys'], static fn ($k): bool => is_string($k) && trim($k) !== ''))
                                    : [];
                                $nodeSla = ! empty($st['sla_hours']) ? (int) $st['sla_hours'] : null;
                                $nodeReqNote = ! empty($st['requires_note']);
                                $nodeAllowRequester = ! empty($st['allow_requester']);
                                $nodeAllowRevision = ! empty($st['allow_revision']);
                                $nodeNotifyApplicant = ! array_key_exists('notify_applicant', $st) || (bool) $st['notify_applicant'];
                            @endphp

                            {{-- SOP Step Node Card --}}
                            <div class="sop-node-card sop-node-tone-{{ $tone }}" wire:key="node-{{ $st['id'] ?? $idx }}">
                                <div class="d-flex flex-column gap-2">
                                    {{-- Header: Step Circle + Category Pill + System Key --}}
                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="sop-step-num" style="background-color: {{ $iconBg }};">
                                                {{ $idx + 1 }}
                                            </span>
                                            <span class="badge sop-pill sop-pill-sm {{ $catInfo['pill'] }}">
                                                <span>{{ $catInfo['label'] }}</span>
                                            </span>
                                        </div>
                                        <span class="font-monospace text-muted text-truncate" style="font-size: 10.5px; font-weight: 700; max-width: 112px;" title="{{ strtoupper($st['key']) }}">
                                            {{ strtoupper($st['key']) }}
                                        </span>
                                    </div>

                                    {{-- Icon + Stage Title --}}
                                    <div class="d-flex align-items-center gap-2 mt-1 min-w-0">
                                        <div class="sop-icon-box" style="background-color: {{ $iconBg }};">
                                            <i class="{{ $st['icon'] ?: 'fas fa-check' }}" style="font-size: 15px;"></i>
                                        </div>
                                        <div class="min-w-0 flex-grow-1">
                                            <div class="fw-bold text-dark text-truncate" style="font-size: 14px; line-height: 1.3;" title="{{ $st['label'] }}">
                                                {{ $st['label'] }}
                                            </div>
                                            <div class="text-muted" style="font-size: 11px;">Tahap #{{ $st['order'] }}</div>
                                        </div>
                                    </div>

                                    {{-- Description --}}
                                    <p class="sop-node-desc" title="{{ $st['desc'] }}">
                                        {{ $st['desc'] ?: 'Tidak ada deskripsi rincian.' }}
                                    </p>

                                    {{-- Governance Pills (SLA, Role Eksekutor, Syarat Asal, Pemohon, Revisi, Wajib Catatan) --}}
                                    <div class="d-flex flex-wrap gap-1.5 pt-1">
                                        @if ($nodeSla !== null)
                                            <span class="badge sop-pill sop-pill-sm sop-pill-soft-warning" title="Target SLA Penyelesaian Tahap">
                                                <i class="fas fa-clock"></i>
                                                <span>SLA {{ $nodeSla }} Jam</span>
                                            </span>
                                        @endif
                                        @if ($nodeFromKeys !== [])
                                            <span class="badge sop-pill sop-pill-sm sop-pill-soft-indigo" title="Hanya dapat dilakukan dari status: {{ implode(', ', $nodeFromKeys) }}">
                                                <i class="fas fa-random"></i>
                                                <span>Dari: {{ implode(', ', $nodeFromKeys) }}</span>
                                            </span>
                                        @endif
                                        @if ($nodeReqNote)
                                            <span class="badge sop-pill sop-pill-sm sop-pill-soft-danger" title="Eksekutor wajib mengisi catatan/alasan saat memilih status ini">
                                                <i class="fas fa-comment-dots"></i>
                                                <span>Wajib Catatan</span>
                                            </span>
                                        @endif
                                        <span class="badge sop-pill sop-pill-sm sop-pill-soft-info"
                                            title="Role Eksekutor: {{ $nodeRoles !== [] ? implode(', ', $nodeRoles) : 'Semua Petugas Berizin' }} (SUPER-ADMIN otomatis berhak melakukan semuanya)">
                                            <i class="fas fa-user-shield"></i>
                                            <span>{{ $nodeRoles !== [] ? implode(', ', $nodeRoles) : 'Semua Petugas' }}</span>
                                        </span>
                                        @if ($nodeAllowRequester)
                                            <span class="badge sop-pill sop-pill-sm sop-pill-soft-success" title="Pemohon pemilik pengajuan diizinkan mengeksekusi status ini">
                                                <i class="fas fa-user"></i>
                                                <span>Pemohon</span>
                                            </span>
                                        @endif
                                        @if ($nodeAllowRevision)
                                            <span class="badge sop-pill sop-pill-sm sop-pill-soft-primary" title="Pemohon diizinkan mengedit & mengirim ulang berkas pada status ini">
                                                <i class="fas fa-edit"></i>
                                                <span>Bisa Revisi</span>
                                            </span>
                                        @endif
                                        @if (! $nodeNotifyApplicant)
                                            <span class="badge sop-pill sop-pill-sm sop-pill-soft-secondary" title="Tahap internal: tidak mengirim notifikasi ke pemohon">
                                                <i class="fas fa-bell-slash"></i>
                                                <span>Tanpa Notif</span>
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                @if ($canManage)
                                    <div class="sop-node-footer">
                                        <div class="d-flex align-items-center gap-1">
                                            <button type="button"
                                                class="btn btn-outline-secondary sop-icon-btn"
                                                wire:click="moveUp({{ $origIdx }})"
                                                wire:loading.attr="disabled"
                                                wire:target="moveUp({{ $origIdx }})"
                                                {{ $origIdx === 0 ? 'disabled' : '' }}
                                                aria-label="Geser tahap ke kiri"
                                                title="Geser Maju">
                                                <i class="fas fa-chevron-left" style="font-size: 11px;"></i>
                                            </button>
                                            <button type="button"
                                                class="btn btn-outline-secondary sop-icon-btn"
                                                wire:click="moveDown({{ $origIdx }})"
                                                wire:loading.attr="disabled"
                                                wire:target="moveDown({{ $origIdx }})"
                                                {{ $origIdx === count($statuses) - 1 ? 'disabled' : '' }}
                                                aria-label="Geser tahap ke kanan"
                                                title="Geser Mundur">
                                                <i class="fas fa-chevron-right" style="font-size: 11px;"></i>
                                            </button>
                                        </div>
                                        <div class="d-flex align-items-center gap-1">
                                            <button type="button"
                                                class="btn btn-outline-primary sop-icon-btn"
                                                wire:click="editStatus({{ $st['id'] }})"
                                                wire:loading.attr="disabled"
                                                wire:target="editStatus({{ $st['id'] }})"
                                                aria-label="Edit status {{ $st['label'] }}"
                                                title="Edit Status & Aturan SOP">
                                                <i class="fas fa-pen" style="font-size: 11px;"></i>
                                            </button>
                                            <button type="button"
                                                class="btn btn-outline-danger sop-icon-btn"
                                                @click.prevent="$confirmAction($wire, 'deleteStatus', {{ $st['id'] }}, 'Yakin ingin menghapus tahapan status SOP ini?', true)"
                                                wire:loading.attr="disabled"
                                                wire:target="deleteStatus({{ $st['id'] }})"
                                                aria-label="Hapus status {{ $st['label'] }}"
                                                title="Hapus Status">
                                                <i class="fas fa-trash" style="font-size: 11px;"></i>
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            {{-- Connector Arrow --}}
                            @if (! $loop->last)
                                <div class="sop-connector-wrap" aria-hidden="true">
                                    <span class="sop-connector-arrow">
                                        <i class="fas fa-arrow-right"></i>
                                    </span>
                                </div>
                            @endif
                        @empty
                            <div class="p-4 text-center text-muted w-100">
                                <em class="icon ni ni-network fs-2 d-block mb-2 text-primary opacity-75"></em>
                                <p class="mb-3">Belum ada tahapan status yang dikonfigurasi untuk formulir ini.</p>
                                @if ($canManage)
                                    <button type="button"
                                        class="btn btn-sm btn-primary rounded-pill px-4"
                                        wire:click="resetToDefaultWorkflow"
                                        wire:loading.attr="disabled"
                                        wire:target="resetToDefaultWorkflow">
                                        <span wire:loading.remove wire:target="resetToDefaultWorkflow">
                                            <i class="fas fa-magic me-1"></i> Buat Alur Standar Otomatis
                                        </span>
                                        <span wire:loading wire:target="resetToDefaultWorkflow" style="display: none;">
                                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Membuat...
                                        </span>
                                    </button>
                                @endif
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Terminal / Exception Section --}}
                @if ($terminalStatuses->isNotEmpty())
                    <div class="sop-terminal-panel mt-3">
                        <div class="d-flex align-items-start align-items-md-center justify-content-between flex-wrap gap-2 mb-3 pb-2 border-bottom border-danger-subtle">
                            <div class="d-flex flex-column gap-1 min-w-0">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <x-custom.badge.live-status color="rose" theme="light" size="sm" :pulse="false" label="Status Pengecualian / Terminal" />
                                    <x-custom.tooltip-hint text="Status Terminal berarti pemberhentian akhir di luar alur progres: jika permohonan dibatalkan atau ditolak, berkas langsung ditutup." />
                                </div>
                                <span class="text-danger small fw-medium">Dapat dibatasi hanya pada status asal tertentu (mis. Dibatalkan saat Diajukan, Ditolak saat Diajukan/Diverifikasi).</span>
                            </div>
                            <span class="badge sop-pill sop-pill-sm sop-pill-soft-danger">
                                <i class="fas fa-ban"></i>
                                <span>{{ $terminalStatuses->count() }} Status Terminal</span>
                            </span>
                        </div>

                        <div class="row g-3">
                            @foreach ($terminalStatuses as $tSt)
                                @php
                                    $tRoles = is_array($tSt['allowed_roles'] ?? null)
                                        ? array_values(array_filter($tSt['allowed_roles'], static fn ($r): bool => is_string($r) && trim($r) !== '' && strtoupper(trim($r)) !== 'SUPER-ADMIN'))
                                        : [];
                                    $tFromKeys = is_array($tSt['allowed_from_keys'] ?? null)
                                        ? array_values(array_filter($tSt['allowed_from_keys'], static fn ($k): bool => is_string($k) && trim($k) !== ''))
                                        : [];
                                    $tReqNote = ! empty($tSt['requires_note']);
                                    $tAllowRequester = ! empty($tSt['allow_requester']);
                                    $tAllowRevision = ! empty($tSt['allow_revision']);
                                    $tNotifyApplicant = ! array_key_exists('notify_applicant', $tSt) || (bool) $tSt['notify_applicant'];
                                    $tBg = ($tSt['color'] === 'secondary' || $tSt['color'] === 'dark') ? '#475569' : '#dc2626';
                                @endphp
                                <div class="col-md-6" wire:key="terminal-{{ $tSt['id'] }}">
                                    <div class="sop-terminal-card">
                                        <div class="d-flex align-items-start justify-content-between gap-2">
                                            <div class="d-flex align-items-center gap-2 min-w-0">
                                                <div class="sop-icon-box" style="background-color: {{ $tBg }};">
                                                    <i class="{{ $tSt['icon'] ?: 'fas fa-times-circle' }}" style="font-size: 15px;"></i>
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="fw-bold text-dark text-break" style="font-size: 14px;">{{ $tSt['label'] }}</div>
                                                    <div class="font-monospace text-muted" style="font-size: 11px;">{{ strtoupper($tSt['key']) }}</div>
                                                </div>
                                            </div>
                                            @if ($canManage)
                                                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                    <button type="button"
                                                        class="btn btn-outline-primary sop-icon-btn"
                                                        wire:click="editStatus({{ $tSt['id'] }})"
                                                        wire:loading.attr="disabled"
                                                        wire:target="editStatus({{ $tSt['id'] }})"
                                                        aria-label="Edit status {{ $tSt['label'] }}"
                                                        title="Edit Status & Aturan SOP">
                                                        <i class="fas fa-pen" style="font-size: 11px;"></i>
                                                    </button>
                                                    <button type="button"
                                                        class="btn btn-outline-danger sop-icon-btn"
                                                        @click.prevent="$confirmAction($wire, 'deleteStatus', {{ $tSt['id'] }}, 'Yakin ingin menghapus status terminal ini?', true)"
                                                        wire:loading.attr="disabled"
                                                        wire:target="deleteStatus({{ $tSt['id'] }})"
                                                        aria-label="Hapus status {{ $tSt['label'] }}"
                                                        title="Hapus Status">
                                                        <i class="fas fa-trash" style="font-size: 11px;"></i>
                                                    </button>
                                                </div>
                                            @endif
                                        </div>

                                        <p class="text-muted small mb-0" style="font-size: 12.5px; line-height: 1.48;">
                                            {{ $tSt['desc'] ?: 'Status terminal permohonan tidak dilanjutkan ke tahap berikutnya.' }}
                                        </p>

                                        <div class="d-flex flex-wrap gap-1.5 mt-auto pt-1">
                                            @if ($tFromKeys !== [])
                                                <span class="badge sop-pill sop-pill-sm sop-pill-soft-indigo" title="Hanya dapat dilakukan dari status: {{ implode(', ', $tFromKeys) }}">
                                                    <i class="fas fa-random"></i>
                                                    <span>Dari: {{ implode(', ', $tFromKeys) }}</span>
                                                </span>
                                            @endif
                                            @if ($tReqNote)
                                                <span class="badge sop-pill sop-pill-sm sop-pill-soft-danger" title="Wajib mengisi alasan atau catatan saat memilih status ini">
                                                    <i class="fas fa-comment-dots"></i>
                                                    <span>Wajib Alasan</span>
                                                </span>
                                            @endif
                                            <span class="badge sop-pill sop-pill-sm sop-pill-soft-info"
                                                title="Role Eksekutor: {{ $tRoles !== [] ? implode(', ', $tRoles) : 'Semua Petugas Berizin' }} (SUPER-ADMIN otomatis berhak melakukan semuanya)">
                                                <i class="fas fa-user-shield"></i>
                                                <span>{{ $tRoles !== [] ? implode(', ', $tRoles) : 'Semua Petugas' }}</span>
                                            </span>
                                            @if ($tAllowRequester)
                                                <span class="badge sop-pill sop-pill-sm sop-pill-soft-success" title="Pemohon pemilik pengajuan diizinkan mengeksekusi status ini">
                                                    <i class="fas fa-user"></i>
                                                    <span>Pemohon</span>
                                                </span>
                                            @endif
                                            @if ($tAllowRevision)
                                                <span class="badge sop-pill sop-pill-sm sop-pill-soft-primary" title="Pemohon dapat mengedit & mengajukan ulang berkas pada status ini">
                                                    <i class="fas fa-edit"></i>
                                                    <span>Bisa Revisi</span>
                                                </span>
                                            @endif
                                            @if (! $tNotifyApplicant)
                                                <span class="badge sop-pill sop-pill-sm sop-pill-soft-secondary" title="Tidak mengirim notifikasi ke pemohon">
                                                    <i class="fas fa-bell-slash"></i>
                                                    <span>Tanpa Notif</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- 3. Detailed Configuration Table (Desktop) + Ergonomic Card Stack (Mobile) --}}
        <div class="card sop-table-card status-table-card mb-4">
            <div class="sop-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="min-w-0">
                    <h6 class="mb-1 fw-bold d-flex align-items-center gap-2 text-dark">
                        <em class="icon ni ni-list-check text-primary fs-5"></em>
                        <span>Daftar Rinci Konfigurasi Status ({{ count($statuses) }} Status Aktif)</span>
                    </h6>
                    <small class="text-muted">Ringkasan urutan, kode sistem, kategori SOP, role eksekutor, syarat status asal, otomasi, dan pratinjau lencana tampilan.</small>
                </div>
            </div>

            {{-- Desktop Table View (>= 768px) --}}
            <div class="d-none d-md-block table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="sop-table-head">
                        <tr>
                            <th class="ps-4" style="width: 82px;">
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span>Urutan</span>
                                    <x-custom.tooltip-hint text="Nomor urutan tahapan proses dari awal pengajuan hingga selesai." />
                                </span>
                            </th>
                            <th>
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span>Key Status</span>
                                    <x-custom.tooltip-hint text="Kode unik huruf kapital tanpa spasi yang dikenali sistem di database." />
                                </span>
                            </th>
                            <th>
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span>Kategori SOP</span>
                                    <x-custom.tooltip-hint text="Kelompok besar tahapan (Diajukan, Diproses, Selesai, atau Cancel)." />
                                </span>
                            </th>
                            <th>
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span>Label &amp; Deskripsi</span>
                                    <x-custom.tooltip-hint text="Nama status ramah pengguna beserta keterangan singkat untuk pemohon dan petugas." />
                                </span>
                            </th>
                            <th>
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span>Aturan Eksekutor &amp; Transisi</span>
                                    <x-custom.tooltip-hint text="Role eksekutor (SUPER-ADMIN selalu berhak penuh), syarat status asal, target SLA, hak pemohon, izin revisi, dan notifikasi otomatis." />
                                </span>
                            </th>
                            <th class="text-center">
                                <span class="d-inline-flex align-items-center justify-content-center gap-1">
                                    <span>Pratinjau Badge</span>
                                    <x-custom.tooltip-hint text="Tampilan aktual lencana warna dan ikon status pada halaman daftar pengajuan." />
                                </span>
                            </th>
                            @if ($canManage)
                                <th class="text-end pe-4" style="width: 112px;">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($statuses as $index => $row)
                            @php
                                $rowColor = $row['color'] ?? 'primary';
                                $rowSolidClass = 'sop-pill-solid-'.(in_array($rowColor, ['primary', 'secondary', 'info', 'success', 'warning', 'danger', 'dark'], true) ? $rowColor : 'primary');
                                $rowCatInfo = $catStyleMap((string) ($row['category'] ?? 'diproses'));
                                $rowRoles = is_array($row['allowed_roles'] ?? null)
                                    ? array_values(array_filter($row['allowed_roles'], static fn ($r): bool => is_string($r) && trim($r) !== '' && strtoupper(trim($r)) !== 'SUPER-ADMIN'))
                                    : [];
                                $rowFromKeys = is_array($row['allowed_from_keys'] ?? null)
                                    ? array_values(array_filter($row['allowed_from_keys'], static fn ($k): bool => is_string($k) && trim($k) !== ''))
                                    : [];
                                $rowSla = ! empty($row['sla_hours']) ? (int) $row['sla_hours'] : null;
                                $rowReqNote = ! empty($row['requires_note']);
                                $rowAllowRequester = ! empty($row['allow_requester']);
                                $rowAllowRevision = ! empty($row['allow_revision']);
                                $rowNotifyApplicant = ! array_key_exists('notify_applicant', $row) || (bool) $row['notify_applicant'];
                                $rowIsTerminal = ! $rowAllowRevision && in_array(strtolower((string) ($row['category'] ?? '')), ['selesai', 'cancel'], true);
                                $rowAccent = $iconColorMap[$rowColor] ?? '#2563eb';
                            @endphp
                            <tr wire:key="row-{{ $row['id'] }}">
                                <td class="ps-4">
                                    <span class="sop-order-chip">#{{ $row['order'] }}</span>
                                </td>
                                <td>
                                    <span class="sop-key-chip">{{ strtoupper($row['key']) }}</span>
                                </td>
                                <td>
                                    <span class="badge sop-pill {{ $rowCatInfo['pill'] }}">
                                        <span>{{ $rowCatInfo['label'] }}</span>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-start gap-2.5">
                                        <div class="sop-icon-box-sm mt-0.5" style="background-color: {{ $rowAccent }}18; color: {{ $rowAccent }};">
                                            <i class="{{ $row['icon'] ?: 'fas fa-info-circle' }}" style="font-size: 13px;"></i>
                                        </div>
                                        <div style="max-width: 290px;">
                                            <div class="fw-bold text-dark" style="font-size: 13.5px;">{{ $row['label'] }}</div>
                                            <div class="text-muted small" style="line-height: 1.4;">{{ $row['desc'] ?: '-' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1.5" style="max-width: 290px;">
                                        @if ($rowSla !== null)
                                            <span class="badge sop-pill sop-pill-sm sop-pill-soft-warning" title="Target SLA Penyelesaian Tahap">
                                                <i class="fas fa-clock"></i>
                                                <span>SLA {{ $rowSla }} Jam</span>
                                            </span>
                                        @elseif (! $rowIsTerminal)
                                            <span class="badge sop-pill sop-pill-sm sop-pill-soft-secondary" title="Tahap ini tidak memiliki batas waktu SLA">
                                                <i class="fas fa-infinity"></i>
                                                <span>Tanpa SLA</span>
                                            </span>
                                        @endif
                                        @if ($rowFromKeys !== [])
                                            <span class="badge sop-pill sop-pill-sm sop-pill-soft-indigo" title="Hanya dapat dipilih dari status: {{ implode(', ', $rowFromKeys) }}">
                                                <i class="fas fa-random"></i>
                                                <span>Dari: {{ implode(', ', $rowFromKeys) }}</span>
                                            </span>
                                        @endif
                                        @if ($rowReqNote)
                                            <span class="badge sop-pill sop-pill-sm sop-pill-soft-danger" title="Wajib mengisi catatan/alasan">
                                                <i class="fas fa-comment-dots"></i>
                                                <span>Wajib Catatan</span>
                                            </span>
                                        @endif
                                        <span class="badge sop-pill sop-pill-sm sop-pill-soft-info"
                                            title="Role Eksekutor (SUPER-ADMIN otomatis berhak penuh)">
                                            <i class="fas fa-user-shield"></i>
                                            <span>{{ $rowRoles !== [] ? implode(', ', $rowRoles) : 'Semua Petugas' }}</span>
                                        </span>
                                        @if ($rowAllowRequester)
                                            <span class="badge sop-pill sop-pill-sm sop-pill-soft-success" title="Pemohon pemilik berkas dapat mengeksekusi status ini">
                                                <i class="fas fa-user"></i>
                                                <span>Pemohon</span>
                                            </span>
                                        @endif
                                        @if ($rowAllowRevision)
                                            <span class="badge sop-pill sop-pill-sm sop-pill-soft-primary" title="Pemohon dapat mengedit & mengirim ulang berkas">
                                                <i class="fas fa-edit"></i>
                                                <span>Bisa Revisi</span>
                                            </span>
                                        @endif
                                        @if (! $rowNotifyApplicant)
                                            <span class="badge sop-pill sop-pill-sm sop-pill-soft-secondary" title="Tidak mengirim notifikasi ke pemohon">
                                                <i class="fas fa-bell-slash"></i>
                                                <span>Tanpa Notif</span>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge sop-pill sop-pill-lg {{ $rowSolidClass }}">
                                        <i class="{{ $row['icon'] ?: 'fas fa-circle' }}"></i>
                                        <span>{{ $row['label'] }}</span>
                                    </span>
                                </td>
                                @if ($canManage)
                                    <td class="text-end pe-4">
                                        <div class="d-inline-flex align-items-center justify-content-end gap-1.5">
                                            <button type="button"
                                                class="btn btn-outline-primary sop-icon-btn"
                                                wire:click="editStatus({{ $row['id'] }})"
                                                wire:loading.attr="disabled"
                                                wire:target="editStatus({{ $row['id'] }})"
                                                data-bs-toggle="tooltip"
                                                data-bs-title="Ubah identitas, role eksekutor, syarat status asal, SLA, dan otomasi SOP"
                                                aria-label="Edit status {{ $row['label'] }}">
                                                <span wire:loading.remove wire:target="editStatus({{ $row['id'] }})">
                                                    <em class="icon ni ni-edit"></em>
                                                </span>
                                                <span wire:loading wire:target="editStatus({{ $row['id'] }})" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                                </span>
                                            </button>

                                            <div class="dropdown d-inline-block">
                                                <button type="button"
                                                    class="btn btn-outline-secondary sop-icon-btn"
                                                    data-bs-toggle="dropdown"
                                                    data-bs-display="static"
                                                    aria-label="Menu aksi lainnya untuk {{ $row['label'] }}"
                                                    title="Aksi lainnya">
                                                    <em class="icon ni ni-more-v"></em>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end status-action-dropdown shadow-sm">
                                                    <li>
                                                        <button type="button"
                                                            class="dropdown-item"
                                                            wire:click="moveUp({{ $index }})"
                                                            wire:loading.attr="disabled"
                                                            wire:target="moveUp({{ $index }})"
                                                            {{ $index === 0 ? 'disabled' : '' }}>
                                                            <span wire:loading.remove wire:target="moveUp({{ $index }})">
                                                                <em class="icon ni ni-arrow-up text-primary me-1"></em>Pindah Urutan ke Atas
                                                            </span>
                                                            <span wire:loading wire:target="moveUp({{ $index }})" style="display: none;">
                                                                <span class="spinner-border spinner-border-sm me-1"></span>Memindahkan...
                                                            </span>
                                                        </button>
                                                    </li>
                                                    <li>
                                                        <button type="button"
                                                            class="dropdown-item"
                                                            wire:click="moveDown({{ $index }})"
                                                            wire:loading.attr="disabled"
                                                            wire:target="moveDown({{ $index }})"
                                                            {{ $index === count($statuses) - 1 ? 'disabled' : '' }}>
                                                            <span wire:loading.remove wire:target="moveDown({{ $index }})">
                                                                <em class="icon ni ni-arrow-down text-info me-1"></em>Pindah Urutan ke Bawah
                                                            </span>
                                                            <span wire:loading wire:target="moveDown({{ $index }})" style="display: none;">
                                                                <span class="spinner-border spinner-border-sm me-1"></span>Memindahkan...
                                                            </span>
                                                        </button>
                                                    </li>
                                                    <li><hr class="dropdown-divider my-1"></li>
                                                    <li>
                                                        <button type="button"
                                                            class="dropdown-item text-danger"
                                                            @click.prevent="$confirmAction($wire, 'deleteStatus', {{ $row['id'] }}, 'Yakin ingin menghapus tahapan status SOP ini?', true)"
                                                            wire:loading.attr="disabled"
                                                            wire:target="deleteStatus({{ $row['id'] }})">
                                                            <span wire:loading.remove wire:target="deleteStatus({{ $row['id'] }})">
                                                                <em class="icon ni ni-trash me-1"></em>Hapus Status
                                                            </span>
                                                            <span wire:loading wire:target="deleteStatus({{ $row['id'] }})" style="display: none;">
                                                                <span class="spinner-border spinner-border-sm me-1"></span>Menghapus...
                                                            </span>
                                                        </button>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <x-custom.table.empty-state
                                :colspan="$canManage ? 7 : 6"
                                icon="ni-network"
                                title="Belum Ada Tahapan Status"
                                description="Belum ada baris status yang dikonfigurasi untuk layanan ini. Klik 'Tambah Status Baru' atau gunakan menu 'Reset Alur Standar'." />
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Responsive Card Stack (< 768px — Zero Horizontal Scroll Needed) --}}
            <div class="d-md-none sop-mobile-list">
                @forelse ($statuses as $index => $row)
                    @php
                        $rowColor = $row['color'] ?? 'primary';
                        $rowSolidClass = 'sop-pill-solid-'.(in_array($rowColor, ['primary', 'secondary', 'info', 'success', 'warning', 'danger', 'dark'], true) ? $rowColor : 'primary');
                        $rowCatInfo = $catStyleMap((string) ($row['category'] ?? 'diproses'));
                        $rowRoles = is_array($row['allowed_roles'] ?? null)
                            ? array_values(array_filter($row['allowed_roles'], static fn ($r): bool => is_string($r) && trim($r) !== '' && strtoupper(trim($r)) !== 'SUPER-ADMIN'))
                            : [];
                        $rowFromKeys = is_array($row['allowed_from_keys'] ?? null)
                            ? array_values(array_filter($row['allowed_from_keys'], static fn ($k): bool => is_string($k) && trim($k) !== ''))
                            : [];
                        $rowSla = ! empty($row['sla_hours']) ? (int) $row['sla_hours'] : null;
                        $rowReqNote = ! empty($row['requires_note']);
                        $rowAllowRequester = ! empty($row['allow_requester']);
                        $rowAllowRevision = ! empty($row['allow_revision']);
                        $rowNotifyApplicant = ! array_key_exists('notify_applicant', $row) || (bool) $row['notify_applicant'];
                        $rowIsTerminal = ! $rowAllowRevision && in_array(strtolower((string) ($row['category'] ?? '')), ['selesai', 'cancel'], true);
                    @endphp
                    <div class="sop-mobile-item-card" wire:key="mobile-row-{{ $row['id'] }}">
                        <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="sop-order-chip">#{{ $row['order'] }}</span>
                                <span class="badge sop-pill sop-pill-sm {{ $rowCatInfo['pill'] }}">
                                    <span>{{ $rowCatInfo['label'] }}</span>
                                </span>
                            </div>
                            @if ($canManage)
                                <div class="d-flex align-items-center gap-1.5">
                                    <button type="button"
                                        class="btn btn-outline-secondary sop-icon-btn"
                                        wire:click="moveUp({{ $index }})"
                                        wire:loading.attr="disabled"
                                        wire:target="moveUp({{ $index }})"
                                        {{ $index === 0 ? 'disabled' : '' }}
                                        aria-label="Naikkan urutan">
                                        <em class="icon ni ni-arrow-up"></em>
                                    </button>
                                    <button type="button"
                                        class="btn btn-outline-secondary sop-icon-btn"
                                        wire:click="moveDown({{ $index }})"
                                        wire:loading.attr="disabled"
                                        wire:target="moveDown({{ $index }})"
                                        {{ $index === count($statuses) - 1 ? 'disabled' : '' }}
                                        aria-label="Turunkan urutan">
                                        <em class="icon ni ni-arrow-down"></em>
                                    </button>
                                    <button type="button"
                                        class="btn btn-outline-primary sop-icon-btn"
                                        wire:click="editStatus({{ $row['id'] }})"
                                        wire:loading.attr="disabled"
                                        wire:target="editStatus({{ $row['id'] }})"
                                        aria-label="Edit status {{ $row['label'] }}">
                                        <em class="icon ni ni-edit"></em>
                                    </button>
                                    <button type="button"
                                        class="btn btn-outline-danger sop-icon-btn"
                                        @click.prevent="$confirmAction($wire, 'deleteStatus', {{ $row['id'] }}, 'Yakin ingin menghapus tahapan status SOP ini?', true)"
                                        wire:loading.attr="disabled"
                                        wire:target="deleteStatus({{ $row['id'] }})"
                                        aria-label="Hapus status {{ $row['label'] }}">
                                        <em class="icon ni ni-trash"></em>
                                    </button>
                                </div>
                            @endif
                        </div>

                        <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                            <span class="badge sop-pill sop-pill-lg {{ $rowSolidClass }}">
                                <i class="{{ $row['icon'] ?: 'fas fa-circle' }}"></i>
                                <span>{{ $row['label'] }}</span>
                            </span>
                            <span class="sop-key-chip">{{ strtoupper($row['key']) }}</span>
                        </div>

                        <p class="text-muted small mb-0" style="line-height: 1.45;">
                            {{ $row['desc'] ?: 'Tidak ada deskripsi rincian.' }}
                        </p>

                        <div class="d-flex flex-wrap gap-1.5 pt-2 border-top sop-node-footer justify-content-start">
                            @if ($rowSla !== null)
                                <span class="badge sop-pill sop-pill-sm sop-pill-soft-warning">
                                    <i class="fas fa-clock"></i>
                                    <span>SLA {{ $rowSla }} Jam</span>
                                </span>
                            @elseif (! $rowIsTerminal)
                                <span class="badge sop-pill sop-pill-sm sop-pill-soft-secondary">
                                    <i class="fas fa-infinity"></i>
                                    <span>Tanpa SLA</span>
                                </span>
                            @endif
                            @if ($rowFromKeys !== [])
                                <span class="badge sop-pill sop-pill-sm sop-pill-soft-indigo">
                                    <i class="fas fa-random"></i>
                                    <span>Dari: {{ implode(', ', $rowFromKeys) }}</span>
                                </span>
                            @endif
                            @if ($rowReqNote)
                                <span class="badge sop-pill sop-pill-sm sop-pill-soft-danger">
                                    <i class="fas fa-comment-dots"></i>
                                    <span>Wajib Catatan</span>
                                </span>
                            @endif
                            <span class="badge sop-pill sop-pill-sm sop-pill-soft-info">
                                <i class="fas fa-user-shield"></i>
                                <span>{{ $rowRoles !== [] ? implode(', ', $rowRoles) : 'Semua Petugas' }}</span>
                            </span>
                            @if ($rowAllowRequester)
                                <span class="badge sop-pill sop-pill-sm sop-pill-soft-success">
                                    <i class="fas fa-user"></i>
                                    <span>Pemohon</span>
                                </span>
                            @endif
                            @if ($rowAllowRevision)
                                <span class="badge sop-pill sop-pill-sm sop-pill-soft-primary">
                                    <i class="fas fa-edit"></i>
                                    <span>Bisa Revisi</span>
                                </span>
                            @endif
                            @if (! $rowNotifyApplicant)
                                <span class="badge sop-pill sop-pill-sm sop-pill-soft-secondary">
                                    <i class="fas fa-bell-slash"></i>
                                    <span>Tanpa Notif</span>
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-center py-4 px-3 text-muted">
                        <em class="icon ni ni-network fs-2 d-block mb-2 text-primary opacity-75"></em>
                        <div class="fw-bold text-dark mb-1">Belum Ada Tahapan Status</div>
                        <small>Gunakan tombol Tambah Status Baru atau Reset Alur Standar di bagian atas.</small>
                    </div>
                @endforelse
            </div>
        </div>
    @endif

    {{-- Modal for Adding/Editing Status (3-Part Sticky Header / Scrollable Body / Sticky Footer + Mobile Bottom Sheet) --}}
    @if ($showFormModal)
        @php
            $previewColor = in_array($statusColor, ['primary', 'secondary', 'info', 'success', 'warning', 'danger', 'dark'], true)
                ? $statusColor
                : 'primary';
            $isInitialStage = strtolower((string) $statusCategory) === 'diajukan' && (int) $statusOrder <= 1;
            $showSlaField = ! in_array(strtolower((string) $statusCategory), ['selesai', 'cancel'], true) || $statusAllowRevision;
            $catOptions = collect($categoryOptions)->map(fn ($lbl, $val) => ['value' => $val, 'label' => $lbl])->values()->toArray();
        @endphp
        <div class="modal fade show status-modal-backdrop"
            wire:key="sop-status-modal-{{ $isEdit ? ($editingStatusId ?? 'edit') : 'create' }}"
            tabindex="-1"
            role="dialog"
            aria-modal="true"
            style="display: block;"
            data-lenis-prevent="true"
            data-lenis-prevent-wheel="true"
            data-lenis-prevent-touch="true"
            x-data
            @keydown.escape.window="$wire.set('showFormModal', false)"
            x-transition>
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-dialog-bottom-sheet" role="document">
                <div class="modal-content status-modal-content shadow-lg overflow-hidden position-relative">
                    <div class="bottom-sheet-drag-handle d-md-none"
                        style="position: absolute; top: 8px; left: 50%; transform: translateX(-50%); z-index: 1060; background: rgba(148,163,184,0.45); width: 40px; height: 4px; border-radius: 999px;"></div>

                    <div class="modal-header status-modal-header px-4 py-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="sop-icon-box-sm" style="background: rgba(37, 99, 235, 0.14); color: #2563eb;">
                                <i class="fas {{ $isEdit ? 'fa-pen' : 'fa-plus' }}" style="font-size: 13px;"></i>
                            </span>
                            <div>
                                <h5 class="modal-title fw-bold text-dark mb-0" style="font-size: 15.5px;">
                                    {{ $isEdit ? 'Edit Status & Aturan SOP' : 'Tambah Tahapan Status SOP Baru' }}
                                </h5>
                                <div class="text-muted" style="font-size: 11.5px;">Atur identitas tampilan, role eksekutor, syarat status asal, dan perilaku otomatis SOP.</div>
                            </div>
                        </div>
                        <button type="button" class="btn-close" wire:click="$set('showFormModal', false)" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body status-modal-body p-4" data-lenis-prevent="true">
                        <form id="sopStatusForm" wire:submit.prevent="saveStatus">
                            {{-- Live Badge Preview Bar --}}
                            <div class="sop-preview-bar mb-4">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="text-muted small fw-bold text-uppercase" style="font-size: 10.5px; letter-spacing: 0.05em;">
                                            Pratinjau Lencana
                                        </span>
                                        <x-custom.tooltip-hint text="Pratinjau langsung bentuk lencana status yang akan tampil di halaman daftar pengajuan dan pelacakan pemohon." />
                                    </div>
                                    <span class="badge sop-pill sop-pill-lg sop-pill-solid-{{ $previewColor }}">
                                        <i class="{{ $statusIcon ?: 'fas fa-info-circle' }}"></i>
                                        <span>{{ trim((string) $statusLabel) !== '' ? $statusLabel : 'Nama Status Baru' }}</span>
                                    </span>
                                </div>
                                <div class="d-flex flex-wrap gap-1.5 mt-2 pt-2 border-top sop-preview-rules">
                                    <span class="badge sop-pill sop-pill-sm sop-pill-soft-info">
                                        <i class="fas fa-user-shield"></i>
                                        <span>{{ $statusAllowedRoles !== [] ? implode(', ', $statusAllowedRoles) : 'Semua Petugas' }}</span>
                                    </span>
                                    @if (! $isInitialStage && $statusAllowedFromKeys !== [])
                                        <span class="badge sop-pill sop-pill-sm sop-pill-soft-indigo">
                                            <i class="fas fa-random"></i>
                                            <span>Dari: {{ implode(', ', $statusAllowedFromKeys) }}</span>
                                        </span>
                                    @endif
                                    @if ($showSlaField && ! empty($statusSlaHours))
                                        <span class="badge sop-pill sop-pill-sm sop-pill-soft-warning">
                                            <i class="fas fa-clock"></i>
                                            <span>SLA {{ $statusSlaHours }} Jam</span>
                                        </span>
                                    @endif
                                    @if ($statusAllowRequester)
                                        <span class="badge sop-pill sop-pill-sm sop-pill-soft-success">
                                            <i class="fas fa-user"></i>
                                            <span>Pemohon</span>
                                        </span>
                                    @endif
                                    @if ($statusAllowRevision)
                                        <span class="badge sop-pill sop-pill-sm sop-pill-soft-primary">
                                            <i class="fas fa-edit"></i>
                                            <span>Bisa Revisi</span>
                                        </span>
                                    @endif
                                    @if ($statusRequiresNote)
                                        <span class="badge sop-pill sop-pill-sm sop-pill-soft-danger">
                                            <i class="fas fa-comment-dots"></i>
                                            <span>Wajib Catatan</span>
                                        </span>
                                    @endif
                                    @if ($statusNotifyApplicant)
                                        <span class="badge sop-pill sop-pill-sm sop-pill-soft-success">
                                            <i class="fas fa-bell"></i>
                                            <span>Notif Pemohon</span>
                                        </span>
                                    @else
                                        <span class="badge sop-pill sop-pill-sm sop-pill-soft-secondary">
                                            <i class="fas fa-bell-slash"></i>
                                            <span>Tanpa Notif</span>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Section 1: Identitas & Tampilan Status --}}
                            <div class="sop-section-title mb-3">
                                <em class="icon ni ni-tag text-primary"></em>
                                <span>1. Identitas &amp; Tampilan Status</span>
                            </div>

                            <div class="row g-3 mb-4">
                                {{-- Key Status --}}
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small d-inline-flex align-items-center gap-1">
                                        <span>Key Status (Kode Sistem) <span class="text-danger">*</span></span>
                                        <x-custom.tooltip-hint text="Kode singkat unik tanpa spasi untuk database, misalnya DIAJUKAN, PERLU_REVISI, atau VERIFIKASI_BERKAS. Tidak dapat diubah setelah disimpan." />
                                    </label>
                                    <input type="text"
                                        class="form-control text-uppercase @error('statusKey') is-invalid @enderror"
                                        wire:model="statusKey"
                                        placeholder="contoh: VERIFIKASI_BERKAS"
                                        {{ $isEdit ? 'readonly' : '' }}>
                                    <small class="text-muted">Format UPPERCASE tanpa spasi (gunakan `_`).</small>
                                    @error('statusKey')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Order Number --}}
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small d-inline-flex align-items-center gap-1">
                                        <span>Nomor Urutan SOP <span class="text-danger">*</span></span>
                                        <x-custom.tooltip-hint text="Menentukan urutan posisi tahapan dari kiri ke kanan pada bagan alur SOP. Tahap #1 otomatis menjadi status awal pengajuan baru." />
                                    </label>
                                    <input type="number"
                                        class="form-control @error('statusOrder') is-invalid @enderror"
                                        wire:model="statusOrder"
                                        min="1">
                                    <small class="text-muted">Menentukan posisi tahap dari kiri ke kanan.</small>
                                    @error('statusOrder')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Category Selection --}}
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small d-inline-flex align-items-center gap-1">
                                        <span>Kategori Alur SOP <span class="text-danger">*</span></span>
                                        <x-custom.tooltip-hint text="Kelompok besar siklus hidup status: Diajukan (awal), Diproses (berjalan), Selesai (tuntas), atau Cancel (dibatalkan/ditolak)." />
                                    </label>
                                    <x-custom.forms.select2
                                        model="statusCategory"
                                        label="Kategori SOP"
                                        placeholder="Pilih Kategori SOP..."
                                        :allow-clear="true"
                                        :data="$catOptions" />
                                    @error('statusCategory')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Label Status --}}
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small d-inline-flex align-items-center gap-1">
                                        <span>Label Tampilan (Nama Publik) <span class="text-danger">*</span></span>
                                        <x-custom.tooltip-hint text="Nama status ramah pengguna yang terlihat oleh pemohon dan petugas pada lencana status serta riwayat proses." />
                                    </label>
                                    <input type="text"
                                        class="form-control @error('statusLabel') is-invalid @enderror"
                                        wire:model.live.debounce.250ms="statusLabel"
                                        placeholder="contoh: Menunggu Verifikasi Dokumen">
                                    @error('statusLabel')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Description --}}
                                <div class="col-12">
                                    <label class="form-label fw-bold small d-inline-flex align-items-center gap-1">
                                        <span>Deskripsi Penjelasan (Opsional)</span>
                                        <x-custom.tooltip-hint text="Penjelasan singkat mengenai apa yang sedang dilakukan pada tahap ini untuk membantu pemohon dan petugas memahami alur." />
                                    </label>
                                    <textarea class="form-control @error('statusDesc') is-invalid @enderror"
                                        wire:model="statusDesc"
                                        rows="2"
                                        placeholder="Jelaskan apa yang sedang terjadi pada tahap status ini..."></textarea>
                                    @error('statusDesc')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            {{-- Section 2: Aturan Alur & Role Eksekutor --}}
                            <div class="sop-governance-box p-3 rounded-3 border mb-4">
                                <div class="d-flex align-items-center gap-2 mb-3">
                                    <em class="icon ni ni-shield-check text-primary fs-5"></em>
                                    <div>
                                        <div class="fw-bold text-dark small">2. Aturan Alur &amp; Role Eksekutor</div>
                                        <div class="text-muted" style="font-size: 11px;">Tentukan siapa yang boleh mengeksekusi status ini dan dari tahap mana status ini boleh dipilih.</div>
                                    </div>
                                </div>

                                <div class="row g-3">
                                    {{-- Role Eksekutor --}}
                                    <div class="{{ $showSlaField ? 'col-md-7' : 'col-12' }}">
                                        <label class="form-label fw-bold small d-inline-flex align-items-center gap-1">
                                            <span>Role Eksekutor</span>
                                            <x-custom.tooltip-hint text="Pilih role petugas yang berhak memindahkan berkas ke status ini. Role SUPER-ADMIN secara otomatis dapat melakukan semuanya tanpa perlu dipilih. Kosongkan jika semua petugas berizin boleh mengeksekusi." />
                                        </label>
                                        <x-custom.forms.select2
                                            model="statusAllowedRoles"
                                            label="Role Eksekutor"
                                            placeholder="Semua Petugas Berizin (Tanpa Batasan Role)"
                                            :data="$roleOptions"
                                            :multiple="true" />
                                        <small class="text-muted d-block mt-1" style="font-size: 11px;">
                                            <i class="fas fa-shield-alt text-primary me-1"></i>Role <strong>SUPER-ADMIN</strong> secara default dapat melakukan semuanya.
                                        </small>
                                        @error('statusAllowedRoles')
                                            <div class="text-danger small mt-1">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    {{-- Conditional Target SLA --}}
                                    @if ($showSlaField)
                                        <div class="col-md-5">
                                            <label class="form-label fw-bold small d-inline-flex align-items-center gap-1">
                                                <span>Target SLA Tahap (Jam)</span>
                                                <x-custom.tooltip-hint text="Batas waktu standar penyelesaian tahap ini dalam satuan jam (mis. 24 atau 48 jam) untuk pemantauan keterlambatan. Kosongkan jika tanpa SLA." />
                                            </label>
                                            <div class="input-group">
                                                <input type="number"
                                                    min="1"
                                                    max="8760"
                                                    class="form-control @error('statusSlaHours') is-invalid @enderror"
                                                    wire:model.live.debounce.300ms="statusSlaHours"
                                                    placeholder="Contoh: 24">
                                                <span class="input-group-text">Jam</span>
                                                @error('statusSlaHours')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <small class="text-muted d-block mt-1" style="font-size: 11px;">Kosongkan jika tahap ini tanpa batas SLA.</small>
                                        </div>
                                    @endif

                                    {{-- Syarat Status Asal (Allowed From Keys) --}}
                                    @if (! $isInitialStage)
                                        <div class="col-12">
                                            <label class="form-label fw-bold small d-inline-flex align-items-center gap-1">
                                                <span>Dapat Dilakukan Dari Status (Syarat Status Asal)</span>
                                                <x-custom.tooltip-hint text="Batasi status asal mana saja yang diperbolehkan berpindah ke status ini. Contoh: Dibatalkan hanya dari DIAJUKAN, atau Ditolak hanya dari DIAJUKAN & DIVERIFIKASI. Biarkan kosong jika boleh dilakukan dari semua tahap aktif." />
                                            </label>
                                            <x-custom.forms.select2
                                                model="statusAllowedFromKeys"
                                                label="Status Asal"
                                                placeholder="Semua Tahap Aktif (Tanpa Batasan Status Asal)"
                                                :data="$fromStatusOptions"
                                                :multiple="true" />
                                            <small class="text-muted d-block mt-1" style="font-size: 11px;">
                                                Kosongkan agar bebas dipilih dari semua tahap aktif, atau pilih status tertentu untuk memperketat alur transisi.
                                            </small>
                                            @error('statusAllowedFromKeys')
                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Section 3: Perilaku & Otomasi Berkas (2x2 Switch Cards) --}}
                            <div class="sop-section-title mb-3">
                                <em class="icon ni ni-setting-alt text-primary"></em>
                                <span>3. Perilaku &amp; Otomasi Berkas</span>
                            </div>

                            <div class="row g-2.5 mb-4">
                                {{-- Switch 1: Wajib Catatan --}}
                                <div class="col-md-6">
                                    <div class="sop-switch-card {{ $statusRequiresNote ? 'is-active' : '' }}">
                                        <div class="d-flex align-items-start justify-content-between gap-2">
                                            <div class="min-w-0">
                                                <div class="d-inline-flex align-items-center gap-1 flex-wrap">
                                                    <label class="fw-bold small text-dark mb-0" for="switchStatusRequiresNote" style="cursor: pointer;">
                                                        Wajib Catatan / Alasan
                                                    </label>
                                                    <x-custom.tooltip-hint text="Mewajibkan petugas atau pemohon mengisi alasan/catatan sebelum memindahkan berkas ke status ini (sangat disarankan untuk Ditolak, Dibatalkan, atau Perlu Revisi)." />
                                                </div>
                                                <div class="text-muted mt-1" style="font-size: 11.5px; line-height: 1.4;">
                                                    Eksekutor wajib menuliskan alasan saat memilih status ini.
                                                </div>
                                            </div>
                                            <div class="form-check form-switch m-0 flex-shrink-0">
                                                <input class="form-check-input" type="checkbox" role="switch" id="switchStatusRequiresNote" wire:model.live="statusRequiresNote">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Switch 2: Kirim Notifikasi ke Pemohon --}}
                                <div class="col-md-6">
                                    <div class="sop-switch-card {{ $statusNotifyApplicant ? 'is-active' : '' }}">
                                        <div class="d-flex align-items-start justify-content-between gap-2">
                                            <div class="min-w-0">
                                                <div class="d-inline-flex align-items-center gap-1 flex-wrap">
                                                    <label class="fw-bold small text-dark mb-0" for="switchStatusNotifyApplicant" style="cursor: pointer;">
                                                        Kirim Notifikasi ke Pemohon
                                                    </label>
                                                    <x-custom.tooltip-hint text="Mengirim notifikasi otomatis (In-App, Email, atau WhatsApp sesuai preferensi pemohon) saat berkas masuk ke status ini. Matikan untuk status koordinasi internal petugas." />
                                                </div>
                                                <div class="text-muted mt-1" style="font-size: 11.5px; line-height: 1.4;">
                                                    Beritahu pemohon otomatis saat status berkas diperbarui.
                                                </div>
                                            </div>
                                            <div class="form-check form-switch m-0 flex-shrink-0">
                                                <input class="form-check-input" type="checkbox" role="switch" id="switchStatusNotifyApplicant" wire:model.live="statusNotifyApplicant">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Switch 3: Izinkan Pemohon Mengeksekusi --}}
                                <div class="col-md-6">
                                    <div class="sop-switch-card {{ $statusAllowRequester ? 'is-active' : '' }}">
                                        <div class="d-flex align-items-start justify-content-between gap-2">
                                            <div class="min-w-0">
                                                <div class="d-inline-flex align-items-center gap-1 flex-wrap">
                                                    <label class="fw-bold small text-dark mb-0" for="switchStatusAllowRequester" style="cursor: pointer;">
                                                        Izinkan Pemohon Mengeksekusi
                                                    </label>
                                                    <x-custom.tooltip-hint text="Mengizinkan pemohon (pemilik berkas sendiri) memilih status ini selama pengajuan masih berada pada Status Asal yang diizinkan. Contoh: pembatalan mandiri saat status masih Diajukan." />
                                                </div>
                                                <div class="text-muted mt-1" style="font-size: 11.5px; line-height: 1.4;">
                                                    Pemilik berkas dapat memilih status ini (mis. batal mandiri).
                                                </div>
                                            </div>
                                            <div class="form-check form-switch m-0 flex-shrink-0">
                                                <input class="form-check-input" type="checkbox" role="switch" id="switchStatusAllowRequester" wire:model.live="statusAllowRequester">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Switch 4: Izinkan Revisi / Edit Ulang Form --}}
                                <div class="col-md-6">
                                    <div class="sop-switch-card {{ $statusAllowRevision ? 'is-active' : '' }}">
                                        <div class="d-flex align-items-start justify-content-between gap-2">
                                            <div class="min-w-0">
                                                <div class="d-inline-flex align-items-center gap-1 flex-wrap">
                                                    <label class="fw-bold small text-dark mb-0" for="switchStatusAllowRevision" style="cursor: pointer;">
                                                        Izinkan Revisi / Edit Ulang Form
                                                    </label>
                                                    <x-custom.tooltip-hint text="Membuka kunci edit formulir bagi pemohon agar dapat memperbaiki dan mengirim ulang berkas pada status ini. Jika dimatikan pada status Ditolak/Dibatalkan, berkas terkunci permanen." />
                                                </div>
                                                <div class="text-muted mt-1" style="font-size: 11.5px; line-height: 1.4;">
                                                    Buka kunci edit formulir pemohon untuk perbaikan berkas.
                                                </div>
                                            </div>
                                            <div class="form-check form-switch m-0 flex-shrink-0">
                                                <input class="form-check-input" type="checkbox" role="switch" id="switchStatusAllowRevision" wire:model.live="statusAllowRevision">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Section 4: Warna & Ikon --}}
                            <div class="sop-section-title mb-3">
                                <em class="icon ni ni-color-palette text-primary"></em>
                                <span>4. Warna &amp; Ikon Lencana</span>
                            </div>

                            {{-- Color Selection Palette --}}
                            <div class="mb-3">
                                <label class="form-label fw-bold small d-inline-flex align-items-center gap-1">
                                    <span>Pilih Warna Badge &amp; Card <span class="text-danger">*</span></span>
                                    <x-custom.tooltip-hint text="Warna aksen yang digunakan pada lencana status dan garis atas kartu flowchart." />
                                </label>
                                <div class="d-flex flex-wrap gap-2 pt-1">
                                    @foreach ($colorOptions as $opt)
                                        <button type="button"
                                            class="btn sop-color-choice sop-color-choice-{{ $opt['value'] }} {{ $statusColor === $opt['value'] ? 'is-selected' : 'opacity-75' }}"
                                            wire:click="selectColor('{{ $opt['value'] }}')"
                                            wire:loading.attr="disabled"
                                            wire:target="selectColor('{{ $opt['value'] }}')">
                                            <span class="rounded-circle flex-shrink-0" style="width: 12px; height: 12px; background: {{ $opt['hex'] }};"></span>
                                            <span>{{ $opt['label'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                                @error('statusColor')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Icon Selection Preset --}}
                            <div class="mb-2">
                                <label class="form-label fw-bold small d-inline-flex align-items-center gap-1">
                                    <span>Pilih Icon Status <span class="text-danger">*</span></span>
                                    <x-custom.tooltip-hint text="Pilih ikon dari preset cepat atau ketik kelas ikon FontAwesome (mis. fas fa-check-circle)." />
                                </label>
                                <div class="input-group mb-2">
                                    <span class="input-group-text">
                                        <i class="{{ $statusIcon ?: 'fas fa-icons' }} text-primary"></i>
                                    </span>
                                    <input type="text" class="form-control" wire:model.live="statusIcon" placeholder="fas fa-check-circle">
                                </div>
                                <div class="d-flex flex-wrap gap-1.5 p-2 rounded-3 border status-icon-preset-box"
                                    style="max-height: 130px; overflow-y: auto;">
                                    @foreach ($iconPresets as $icClass => $icName)
                                        <button type="button"
                                            class="btn sop-icon-choice {{ $statusIcon === $icClass ? 'btn-primary' : 'btn-outline-secondary' }}"
                                            wire:click="selectIcon('{{ $icClass }}')"
                                            title="{{ $icName }}">
                                            <i class="{{ $icClass }}"></i>
                                            <span>{{ $icName }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </form>
                    </div>

                    <div class="modal-footer status-modal-footer px-4 py-3 d-flex justify-content-end gap-2">
                        <button type="button"
                            class="btn btn-outline-secondary rounded-pill px-4"
                            wire:click="$set('showFormModal', false)">
                            Batal
                        </button>
                        <button type="submit"
                            form="sopStatusForm"
                            wire:loading.attr="disabled"
                            wire:target="saveStatus"
                            class="btn btn-primary rounded-pill px-4 shadow-sm">
                            <span wire:loading.remove wire:target="saveStatus">
                                <i class="fas fa-save me-1"></i> Simpan Status
                            </span>
                            <span wire:loading wire:target="saveStatus" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menyimpan...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Salin Alur SOP dari Layanan Lain --}}
    @if ($showCloneModal)
        <div class="modal fade show status-modal-backdrop"
            wire:key="sop-clone-modal"
            tabindex="-1"
            role="dialog"
            aria-modal="true"
            style="display: block;"
            data-lenis-prevent="true"
            data-lenis-prevent-wheel="true"
            data-lenis-prevent-touch="true"
            x-data
            @keydown.escape.window="$wire.set('showCloneModal', false)"
            x-transition>
            <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-dialog-bottom-sheet" role="document">
                <div class="modal-content status-modal-content shadow-lg overflow-hidden position-relative">
                    <div class="bottom-sheet-drag-handle d-md-none"
                        style="position: absolute; top: 8px; left: 50%; transform: translateX(-50%); z-index: 1060; background: rgba(148,163,184,0.45); width: 40px; height: 4px; border-radius: 999px;"></div>

                    <div class="modal-header status-modal-header px-4 py-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="sop-icon-box-sm" style="background: rgba(37, 99, 235, 0.14); color: #2563eb;">
                                <em class="icon ni ni-copy" style="font-size: 15px;"></em>
                            </span>
                            <div>
                                <h5 class="modal-title fw-bold text-dark mb-0" style="font-size: 15.5px;">
                                    Salin Alur SOP dari Layanan Lain
                                </h5>
                                <div class="text-muted" style="font-size: 11.5px;">Gunakan konfigurasi SOP layanan lain sebagai templat cepat.</div>
                            </div>
                        </div>
                        <button type="button" class="btn-close" wire:click="$set('showCloneModal', false)" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body status-modal-body p-4" data-lenis-prevent="true">
                        <div class="alert alert-warning d-flex align-items-start gap-2 small mb-3">
                            <em class="icon ni ni-alert-circle fs-5 mt-0.5 flex-shrink-0"></em>
                            <div>
                                Seluruh tahapan status dan aturan SOP pada <strong>{{ $serviceName }}</strong> akan digantikan dengan salinan dari layanan sumber yang dipilih.
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-bold small d-inline-flex align-items-center gap-1">
                                <span>Layanan Sumber Alur SOP <span class="text-danger">*</span></span>
                                <x-custom.tooltip-hint text="Pilih layanan lain yang sudah memiliki alur SOP terkonfigurasi untuk disalin seluruh tahapan, role eksekutor, syarat status asal, SLA, dan otomasinya." />
                            </label>
                            @if ($cloneSourceOptions !== [])
                                <x-custom.forms.select2
                                    model="cloneSourceServiceId"
                                    label="Layanan Sumber"
                                    placeholder="Pilih Layanan Sumber Alur SOP..."
                                    :allow-clear="true"
                                    :data="$cloneSourceOptions" />
                                @error('cloneSourceServiceId')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            @else
                                <div class="p-3 rounded-3 border text-muted small sop-governance-box">
                                    Belum ada layanan lain dengan formulir terpisah yang memiliki konfigurasi status SOP untuk disalin.
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="modal-footer status-modal-footer px-4 py-3 d-flex justify-content-end gap-2">
                        <button type="button"
                            class="btn btn-outline-secondary rounded-pill px-4"
                            wire:click="$set('showCloneModal', false)">
                            Batal
                        </button>
                        @if ($cloneSourceOptions !== [])
                            <button type="button"
                                class="btn btn-primary rounded-pill px-4 shadow-sm"
                                wire:loading.attr="disabled"
                                wire:target="cloneFromService"
                                @click.prevent="$confirmAction($wire, 'cloneFromService', null, 'Yakin ingin mengganti seluruh alur SOP layanan ini dengan salinan dari layanan sumber?', true)">
                                <span wire:loading.remove wire:target="cloneFromService">
                                    <em class="icon ni ni-copy me-1"></em> Salin Alur SOP
                                </span>
                                <span wire:loading wire:target="cloneFromService" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menyalin...
                                </span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
