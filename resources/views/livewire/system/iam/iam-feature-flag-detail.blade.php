<div class="nk-content-body" wire:init="loadDataInit">
    @include('livewire.system.iam.partials.iam-styles')

    <div class="sec-main-content-wrap">
        <!-- ========================================================================= -->
        <!-- 1. TOP HERO BANNER                                                        -->
        <!-- ========================================================================= -->
        <div class="sec-hero-banner p-3 p-md-4 mb-4 text-white position-relative">
            <div class="sec-hero-glow" aria-hidden="true"></div>
            <div class="row align-items-center g-3 position-relative" style="z-index: 2;">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                        <x-custom.badge.live-status color="emerald" theme="light" label="FLAG CONFIGURATION • RUNTIME GOVERNANCE" />
                        <span class="badge bg-dark bg-opacity-50 text-white-50 border border-white border-opacity-10 px-2.5 py-1 rounded-pill small">
                            <em class="icon ni ni-layers me-1 text-teal"></em>{{ Str::ucfirst($flag->category) }}
                        </span>
                        @if($flag->is_enabled)
                            <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-40 px-2.5 py-1 rounded-pill small fw-bold">
                                <em class="icon ni ni-check-circle me-1"></em>GLOBAL ON
                            </span>
                        @else
                            <span class="badge bg-danger bg-opacity-25 text-danger border border-danger border-opacity-40 px-2.5 py-1 rounded-pill small fw-bold">
                                <em class="icon ni ni-cross-circle me-1"></em>GLOBAL OFF
                            </span>
                        @endif
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <h2 class="text-white fw-bold mb-0" style="font-size: clamp(1.3rem, 2.8vw, 1.85rem);">
                            {{ $flag->display_name }}
                        </h2>
                        <x-custom.tooltip-hint light text="Atur saklar utama atau tambahkan pengecualian khusus (Target Override) agar fitur ini dapat diuji oleh peran atau pengguna tertentu terlebih dahulu." />
                    </div>
                    <p class="text-white-50 mb-0 small" style="line-height: 1.5;">
                        Key Identitas Sistem: <code class="text-teal bg-dark bg-opacity-50 px-2 py-0.5 rounded font-monospace">{{ $flag->key }}</code>
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <div class="d-flex align-items-center justify-content-lg-end gap-2 flex-wrap">
                        <a href="{{ route('admin.iam.feature-flags.index') }}"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="Kembali ke daftar seluruh feature flag"
                            class="btn btn-sm btn-white btn-outline-light rounded-pill px-3 shadow-xs">
                            <em class="icon ni ni-arrow-left me-1"></em>
                            <span>Kembali ke Daftar</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- 2. QUICK NAVIGATION TABS                                                  -->
        <!-- ========================================================================= -->
        @include('livewire.system.iam.partials.iam-navigation', ['active' => 'feature-flags'])

        @if (! $readyToLoad)
            <x-custom.shimmer.cards-grid :count="2" class="mb-4" />
            <x-custom.shimmer.table :rows="5" :cols="4" />
        @else
        <!-- ========================================================================= -->
        <!-- 3. DETAIL CONTENT GRID                                                    -->
        <!-- ========================================================================= -->
        <div class="row g-4 mb-4">
            <!-- Left: Global Status & Properties Card -->
            <div class="col-lg-4">
                <div class="sec-section-card h-100">
                    <div class="sec-card-header sec-header-emerald p-3 p-md-4">
                        <div class="d-flex align-items-center gap-2.5">
                            <div class="sec-icon-circle" style="background: linear-gradient(135deg, #0d9488, #14b8a6); width: 36px; height: 36px; font-size: 16px;">
                                <em class="icon ni ni-setting"></em>
                            </div>
                            <div>
                                <h6 class="fw-bold text-dark mb-0 fs-6">Status &amp; Konfigurasi Global</h6>
                                <span class="small text-muted" style="font-size: 11.5px;">Saklar utama yang berlaku default untuk semua user</span>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 p-md-4 d-flex flex-column justify-content-between">
                        <div>
                            <!-- Big Status Visual -->
                            <div class="p-3 rounded-16 border mb-3 text-center {{ $flag->is_enabled ? 'bg-success-subtle border-success-subtle' : 'bg-danger-subtle border-danger-subtle' }}">
                                <div class="sec-icon-circle mx-auto mb-2" style="width: 48px; height: 48px; font-size: 22px; background: {{ $flag->is_enabled ? 'linear-gradient(135deg, #059669, #10b981)' : 'linear-gradient(135deg, #e11d48, #f43f5e)' }};">
                                    <em class="icon ni {{ $flag->is_enabled ? 'ni-check-circle' : 'ni-cross-circle' }}"></em>
                                </div>
                                <h4 class="fw-bold mb-1 {{ $flag->is_enabled ? 'text-success' : 'text-danger' }}">
                                    STATUS: {{ $flag->is_enabled ? 'ON (AKTIF)' : 'OFF (NON-AKTIF)' }}
                                </h4>
                                <p class="small text-muted mb-0" style="font-size: 12px;">
                                    Fitur ini saat ini <strong class="{{ $flag->is_enabled ? 'text-success' : 'text-danger' }}">{{ $flag->is_enabled ? 'terbuka' : 'ditutup' }}</strong> secara global bagi seluruh pengguna yang memiliki permission terkait.
                                </p>
                            </div>

                            <!-- Description -->
                            @if($flag->description)
                                <div class="mb-3 p-3 rounded-12 bg-light bg-opacity-60 border border-light-subtle">
                                    <span class="text-muted small fw-bold text-uppercase d-block mb-1" style="font-size: 10.5px;">Deskripsi Fungsional</span>
                                    <p class="text-dark small mb-0" style="font-size: 12.5px; line-height: 1.5;">
                                        {{ $flag->description }}
                                    </p>
                                </div>
                            @endif

                            <!-- Meta Key-Values -->
                            <ul class="list-group list-group-flush border rounded-12 mb-3" style="font-size: 12.5px;">
                                <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                    <span class="text-muted">Key Identitas</span>
                                    <code class="text-primary font-monospace">{{ $flag->key }}</code>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                    <span class="text-muted">Kategori Modul</span>
                                    <span class="badge bg-light text-dark border">{{ Str::ucfirst($flag->category) }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                    <span class="text-muted">Aturan Target</span>
                                    <span class="badge bg-indigo-dim text-indigo rounded-pill px-2 py-0.5 fw-bold">{{ $flag->targets->count() }} Aturan</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                    <span class="text-muted">Dibuat Pada</span>
                                    <span class="text-dark">{{ $flag->created_at?->format('d M Y, H:i') ?? '-' }}</span>
                                </li>
                            </ul>
                        </div>

                        <!-- Action Button to Toggle -->
                        <div class="pt-2 border-top border-light-subtle">
                            <button type="button" 
                                    class="btn w-100 rounded-pill fw-bold shadow-xs py-2 {{ $flag->is_enabled ? 'btn-danger' : 'btn-success' }}"
                                    @click.prevent="$confirmAction($wire, 'toggleGlobal', null, 'Yakin ingin mengubah status global feature flag menjadi {{ $flag->is_enabled ? 'OFF' : 'ON' }}?', {{ $flag->is_enabled ? 'true' : 'false' }})"
                                    wire:loading.attr="disabled"
                                    wire:target="toggleGlobal"
                                    data-bs-toggle="tooltip"
                                    data-bs-title="Ubah saklar utama fitur ini untuk seluruh pengguna umum">
                                <span wire:loading.remove wire:target="toggleGlobal">
                                    <em class="icon ni {{ $flag->is_enabled ? 'ni-power' : 'ni-check' }} me-1"></em>
                                    <span>Alihkan Status Global ke {{ $flag->is_enabled ? 'OFF (Matikan)' : 'ON (Aktifkan)' }}</span>
                                </span>
                                <span wire:loading wire:target="toggleGlobal" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1"></span>Memperbarui...
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Target Overrides Card -->
            <div class="col-lg-8">
                <div class="sec-section-card h-100">
                    <div class="sec-card-header sec-header-indigo p-3 p-md-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2.5">
                            <div class="sec-icon-circle" style="background: linear-gradient(135deg, #4f46e5, #6366f1); width: 36px; height: 36px; font-size: 16px;">
                                <em class="icon ni ni-target"></em>
                            </div>
                            <div>
                                <h6 class="fw-bold text-dark mb-0 fs-6 d-inline-flex align-items-center gap-1">
                                    <span>Aturan Pengecualian Target (Target Overrides)</span>
                                    <x-custom.tooltip-hint text="Target Override mendahului Status Global: Anda bisa mengaktifkan fitur khusus tim penguji (beta) meski Status Global masih OFF." />
                                </h6>
                                <span class="small text-muted d-block" style="font-size: 11.5px;">Paksa status ON atau OFF khusus untuk Peran atau Pengguna tertentu</span>
                            </div>
                        </div>

                        <div>
                            <span class="d-inline-flex"
                                data-bs-toggle="tooltip"
                                data-bs-title="Tambahkan pengecualian status fitur untuk peran atau pengguna tertentu">
                                <x-custom.button variant="primary" icon="ni-plus" data-bs-toggle="modal" data-bs-target="#modalAddTarget">
                                    Tambah Target
                                </x-custom.button>
                            </span>
                        </div>
                    </div>

                    <!-- Targets Table -->
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3" style="min-width: 120px;">Tipe Target</th>
                                    <th style="min-width: 220px;">Subjek Target</th>
                                    <th style="min-width: 140px;">Status Paksa</th>
                                    <th style="min-width: 180px;">Alasan Kebijakan</th>
                                    <th class="text-end pe-3" style="min-width: 80px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($flag->targets as $target)
                                    <tr wire:key="target-row-{{ $target->id }}">
                                        <!-- Target Type -->
                                        <td class="ps-3">
                                            @if($target->target_type === 'role')
                                                <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 small fw-semibold">
                                                    <em class="icon ni ni-shield-check me-1"></em>ROLE
                                                </span>
                                            @else
                                                <span class="badge rounded-pill bg-info-subtle text-info border border-info-subtle px-2.5 py-1 small fw-semibold">
                                                    <em class="icon ni ni-user me-1"></em>USER
                                                </span>
                                            @endif
                                        </td>

                                        <!-- Target Subject Name -->
                                        <td>
                                            <div class="fw-bold text-dark">
                                                {{ $target->target_name }}
                                            </div>
                                            <span class="text-muted font-monospace small" style="font-size: 11px;">
                                                ID: #{{ $target->target_id }}
                                            </span>
                                        </td>

                                        <!-- Forced Status -->
                                        <td>
                                            @if($target->is_enabled)
                                                <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2.5 py-1 small fw-bold">
                                                    <em class="icon ni ni-check-circle me-1"></em>PAKSA ON
                                                </span>
                                            @else
                                                <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1 small fw-bold">
                                                    <em class="icon ni ni-cross-circle me-1"></em>PAKSA OFF
                                                </span>
                                            @endif
                                        </td>

                                        <!-- Reason -->
                                        <td>
                                            @if($target->reason)
                                                <span class="text-muted small">
                                                    {{ $target->reason }}
                                                </span>
                                            @else
                                                <span class="text-muted small fst-italic">Tanpa catatan</span>
                                            @endif
                                        </td>

                                        <!-- Action -->
                                        <td class="text-end pe-3">
                                            <button type="button" 
                                                    class="btn btn-xs btn-icon btn-outline-danger rounded-circle" 
                                                    @click.prevent="$confirmAction($wire, 'removeTarget', {{ $target->id }}, 'Hapus aturan pengecualian target ini?', true)"
                                                    wire:loading.attr="disabled"
                                                    wire:target="removeTarget({{ $target->id }})"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-title="Hapus aturan pengecualian target ini agar kembali mengikuti status global"
                                                    aria-label="Hapus Aturan">
                                                <span wire:loading.remove wire:target="removeTarget({{ $target->id }})">
                                                    <em class="icon ni ni-trash"></em>
                                                </span>
                                                <span wire:loading wire:target="removeTarget({{ $target->id }})" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm"></span>
                                                </span>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <x-custom.table.empty-state
                                        colspan="5"
                                        icon="ni-target"
                                        title="Belum Ada Aturan Target Khusus"
                                        description="Feature flag ini mengikuti pengaturan status global secara penuh untuk seluruh pengguna.">
                                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 shadow-xs" data-bs-toggle="modal" data-bs-target="#modalAddTarget">
                                            <em class="icon ni ni-plus me-1"></em>Tambah Aturan Pertama
                                        </button>
                                    </x-custom.table.empty-state>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- 4. MODAL TAMBAH TARGET                                                    -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="modalAddTarget" wire:ignore.self tabindex="-1" aria-labelledby="modalAddTargetLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content ff-detail-modal-content rounded-16 border-0 shadow-lg">
                <div class="modal-header border-bottom border-light-subtle p-3 p-md-4">
                    <div class="d-flex align-items-center gap-2.5">
                        <div class="sec-icon-circle" style="width: 36px; height: 36px; font-size: 16px; background: linear-gradient(135deg, #4f46e5, #6366f1);">
                            <em class="icon ni ni-target"></em>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-dark mb-0 fs-6" id="modalAddTargetLabel">Tambah Target Override</h5>
                            <span class="small text-muted" style="font-size: 11.5px;">Atur pengecualian saklar khusus per peran atau user spesifik</span>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form wire:submit.prevent="addTarget">
                    <div class="modal-body p-3 p-md-4">
                        <!-- Target Type -->
                        <div class="form-group mb-3">
                            <label class="form-label fw-bold small text-dark" for="targetType">
                                Tipe Target Sasaran <span class="text-danger">*</span>
                            </label>
                            <x-custom.forms.select2
                                model="targetType"
                                label="Tipe Target Sasaran"
                                placeholder="Pilih Tipe Target..."
                                :required="true"
                                :allow-clear="false"
                                :is-live="true"
                                :data="[
                                    ['value' => 'role', 'label' => 'Peran (Role Global)'],
                                    ['value' => 'user', 'label' => 'Pengguna Khusus (Specific User)'],
                                ]" />
                        </div>

                        <!-- Target ID Selection -->
                        @if ($targetType === 'role')
                            <div class="form-group mb-3">
                                <label class="form-label fw-bold small text-dark" for="targetRoleId">
                                    Pilih Peran (Role) <span class="text-danger">*</span>
                                </label>
                                @php
                                    $ffRoleOptions = collect($roles)->map(fn ($r) => ['value' => (string) $r['id'], 'label' => $r['name']])->values()->all();
                                @endphp
                                <x-custom.forms.select2
                                    model="targetId"
                                    label="Pilih Peran (Role)"
                                    placeholder="-- Pilih Role Sasaran --"
                                    :required="true"
                                    :allow-clear="true"
                                    :data="$ffRoleOptions" />
                                @error('targetId')
                                    <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                                @enderror
                            </div>
                        @else
                            <div class="form-group mb-3">
                                <label class="form-label fw-bold small text-dark" for="targetUserId">
                                    Pilih Pengguna (User) <span class="text-danger">*</span>
                                </label>
                                @php
                                    $ffUserOptions = collect($users)->map(fn ($u) => ['value' => (string) $u['id'], 'label' => $u['name'] . ' (' . $u['email'] . ')'])->values()->all();
                                @endphp
                                <x-custom.forms.select2
                                    model="targetId"
                                    label="Pilih Pengguna (User)"
                                    placeholder="-- Pilih Pengguna Sasaran --"
                                    :required="true"
                                    :allow-clear="true"
                                    :data="$ffUserOptions" />
                                @error('targetId')
                                    <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                                @enderror
                            </div>
                        @endif

                        <!-- Forced Status -->
                        <div class="form-group mb-3">
                            <label class="form-label fw-bold small text-dark" for="targetForcedStatus">
                                Paksakan Status Menjadi <span class="text-danger">*</span>
                            </label>
                            <x-custom.forms.select2
                                model="targetIsEnabled"
                                label="Paksakan Status Menjadi"
                                placeholder="Pilih Status..."
                                :required="true"
                                :allow-clear="false"
                                :data="[
                                    ['value' => '1', 'label' => 'ON (Paksa Aktifkan Fitur)'],
                                    ['value' => '0', 'label' => 'OFF (Paksa Matikan Fitur)'],
                                ]" />
                            <span class="form-text text-muted small" style="font-size: 11px;">
                                Aturan ini akan mengesampingkan status global saklar untuk target yang dipilih.
                            </span>
                        </div>

                        <!-- Reason -->
                        <div class="form-group mb-2">
                            <label class="form-label fw-bold small text-dark" for="targetReasonInput">
                                Alasan / Justifikasi Kebijakan (Opsional)
                            </label>
                            <div class="form-control-wrap">
                                <input type="text" 
                                       class="form-control sec-input @error('targetReason') is-invalid @enderror" 
                                       id="targetReasonInput" 
                                       wire:model="targetReason" 
                                       placeholder="contoh: Partisipan beta testing internal, evaluasi rilis">
                            </div>
                            @error('targetReason')
                                <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="modal-footer border-top border-light-subtle p-3 p-md-4 d-flex justify-content-between">
                        <button type="button" class="btn btn-outline-light rounded-pill px-3" data-bs-dismiss="modal">
                            Batal
                        </button>
                        <x-custom.button variant="primary" icon="ni-check" type="submit" loading="addTarget">
                            Simpan Aturan Target
                        </x-custom.button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        .ff-detail-modal-content {
            background: #ffffff;
        }
        .dark-mode .ff-detail-modal-content,
        [data-theme="dark"] .ff-detail-modal-content,
        [data-bs-theme="dark"] .ff-detail-modal-content,
        html.dark-mode .ff-detail-modal-content,
        body.dark-mode .ff-detail-modal-content {
            background: #141c26 !important;
            border-color: #203247 !important;
            color: #cbd5e1 !important;
        }
    </style>
</div>
