<div class="nk-content-body" wire:init="loadDataInit">
    @include('livewire.system.iam.partials.iam-styles')

    <div class="sec-main-content-wrap">
        <!-- ========================================================================= -->
        <!-- 1. TOP HERO BANNER                                                        -->
        <!-- ========================================================================= -->
        <div class="sec-hero-banner p-3 p-md-4 mb-4 text-white position-relative">
            <div class="sec-hero-glow" aria-hidden="true"></div>
            <div class="row align-items-center g-3 position-relative" style="z-index: 2;">
                <div class="col-lg-7">
                    <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                        <x-custom.badge.live-status color="emerald" theme="light" label="ACCESS SIMULATOR • REAL-TIME EVALUATION ENGINE" />
                        <span class="badge bg-dark bg-opacity-50 text-white-50 border border-white border-opacity-10 px-2-5 py-1 rounded-pill small">
                            <em class="icon ni ni-shield-check me-1 text-success"></em>Transparent Trace Active
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <h2 class="text-white fw-bold mb-0" style="font-size: clamp(1.3rem, 2.8vw, 1.85rem);">
                            Access Simulator &amp; Permission Debugger
                        </h2>
                        <x-custom.tooltip-hint light text="Uji coba apakah seorang pengguna boleh mengakses suatu fitur beserta penjelasan urutan pemeriksaannya tanpa harus login sebagai pengguna tersebut." />
                    </div>
                    <p class="text-white-50 mb-0 small" style="line-height: 1.5;">
                        Uji dan telusuri hierarki evaluasi hak akses suatu pengguna secara transparan tanpa perlu melakukan impersonasi login.
                    </p>
                </div>
                <div class="col-lg-5 text-lg-end">
                    <div class="d-flex align-items-center justify-content-lg-end gap-2 flex-wrap">
                        <a href="{{ route('admin.iam.access.index') }}" wire:navigate
                            data-bs-toggle="tooltip" data-bs-placement="bottom"
                            data-bs-title="Buka matriks pengaturan hak akses berdasarkan peran (Role)"
                            class="btn btn-sm btn-white btn-outline-light rounded-pill px-3 shadow-sm">
                            <em class="icon ni ni-shield-check text-primary me-1"></em>
                            <span>Role Matrix</span>
                        </a>
                        <a href="{{ route('admin.iam.overrides.index') }}" wire:navigate
                            data-bs-toggle="tooltip" data-bs-placement="bottom"
                            data-bs-title="Kelola pengecualian hak akses khusus per akun pengguna"
                            class="btn btn-sm btn-outline-light text-white rounded-pill px-3">
                            <em class="icon ni ni-user-cross text-warning me-1"></em>
                            <span>Overrides</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- 2. QUICK NAVIGATION TABS                                                  -->
        <!-- ========================================================================= -->
        @include('livewire.system.iam.partials.iam-navigation', ['active' => 'simulator'])

        @if (! $readyToLoad)
            <x-custom.shimmer.metric-cards :count="4" class="mb-4" />
            <x-custom.shimmer.cards-grid :count="2" />
        @else
        <!-- ========================================================================= -->
        <!-- 3. TOP METRIC STATS                                                       -->
        <!-- ========================================================================= -->
        <div class="row g-3 mb-4">
            <!-- Metric 1: Engine Status -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-indigo p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Mesin Evaluasi</span>
                            <div class="d-flex align-items-baseline gap-2 mt-1">
                                <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.2rem, 2vw, 1.6rem);">
                                    Hybrid RBAC
                                </h3>
                            </div>
                        </div>
                        <div class="sec-icon-circle" style="background: linear-gradient(135deg, #4f46e5, #6366f1);">
                            <em class="icon ni ni-cpu"></em>
                        </div>
                    </div>
                    <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                        Resolusi: <strong class="text-dark">Level 1 s/d Level 3</strong>
                    </div>
                </div>
            </div>

            <!-- Metric 2: Total Users -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-emerald p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Pengguna Terdaftar</span>
                            <div class="d-flex align-items-baseline gap-2 mt-1">
                                <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.4rem, 2.5vw, 1.85rem);">
                                    {{ $totalUsers }}
                                </h3>
                                <span class="badge bg-success-dim text-success rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;">
                                    Akun
                                </span>
                            </div>
                        </div>
                        <div class="sec-icon-circle" style="background: linear-gradient(135deg, #059669, #10b981);">
                            <em class="icon ni ni-users"></em>
                        </div>
                    </div>
                    <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                        Role Terdaftar: <strong class="text-dark">{{ $totalRoles }} Role</strong>
                    </div>
                </div>
            </div>

            <!-- Metric 3: Total Permissions -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-cyan p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Katalog Izin Sistem</span>
                            <div class="d-flex align-items-baseline gap-2 mt-1">
                                <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.4rem, 2.5vw, 1.85rem);">
                                    {{ $totalPermissions }}
                                </h3>
                                <span class="badge bg-info-dim text-info rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;">
                                    Item
                                </span>
                            </div>
                        </div>
                        <div class="sec-icon-circle" style="background: linear-gradient(135deg, #0284c7, #06b6d4);">
                            <em class="icon ni ni-lock-alt"></em>
                        </div>
                    </div>
                    <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                        Cakupan: <strong class="text-dark">Seluruh Modul Aplikasi</strong>
                    </div>
                </div>
            </div>

            <!-- Metric 4: Active Overrides -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-rose p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Pengecualian Izin Aktif</span>
                            <div class="d-flex align-items-baseline gap-2 mt-1">
                                <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.4rem, 2.5vw, 1.85rem);">
                                    {{ $totalOverrides }}
                                </h3>
                                <span class="badge bg-danger-dim text-danger rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;">
                                    Deny
                                </span>
                            </div>
                        </div>
                        <div class="sec-icon-circle" style="background: linear-gradient(135deg, #e11d48, #ea580c);">
                            <em class="icon ni ni-shield-alert"></em>
                        </div>
                    </div>
                    <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                        Tipe: <strong class="text-danger">Role-Scoped Deny</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- 4. SIMULATOR PARAMETER & RESULT PANELS                                    -->
        <!-- ========================================================================= -->
        <div class="row g-4">
            <!-- Left Parameter Panel -->
            <div class="col-lg-4">
                <div class="sec-section-card h-100">
                    <div class="sec-card-header sec-header-indigo">
                        <div class="d-flex align-items-center gap-2">
                            <div class="sec-icon-circle" style="width: 32px; height: 32px; font-size: 15px; background: linear-gradient(135deg, #4f46e5, #6366f1);">
                                <em class="icon ni ni-cpu"></em>
                            </div>
                            <div>
                                <h5 class="fw-bold text-dark mb-0 fs-15px">Parameter Pengujian</h5>
                                <div class="small text-muted fs-11px">Pilih subjek pengguna dan permission target</div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 p-md-4">
                        <form wire:submit="simulate">
                            <!-- User Selector -->
                            <div class="form-group mb-3">
                                <label class="form-label fs-12px fw-bold text-dark d-inline-flex align-items-center gap-1">
                                    <span>Pilih Pengguna <span class="text-danger">*</span></span>
                                    <x-custom.tooltip-hint text="Pilih akun pengguna yang ingin Anda periksa status perizinannya." />
                                </label>
                                @php
                                    $simUserOptions = collect($users)->map(fn ($u) => [
                                        'value' => (string) $u->id,
                                        'label' => $u->name . ' (' . ($u->roles->pluck('name')->join(', ') ?: 'USER') . ')',
                                    ])->values()->all();
                                @endphp
                                <x-custom.forms.select2
                                    model="selectedUserId"
                                    label="Pilih Pengguna"
                                    placeholder="Pilih Pengguna..."
                                    :required="true"
                                    :allow-clear="true"
                                    :is-live="true"
                                    :data="$simUserOptions" />
                                <div class="form-note fs-11px text-muted mt-1">Akun yang akan diuji hak aksesnya.</div>
                            </div>

                            <!-- Permission Selector -->
                            <div class="form-group mb-4">
                                <label class="form-label fs-12px fw-bold text-dark d-inline-flex align-items-center gap-1">
                                    <span>Pilih Permission / Izin <span class="text-danger">*</span></span>
                                    <x-custom.tooltip-hint text="Pilih kode fitur atau tindakan yang ingin diuji apakah diizinkan atau ditolak bagi pengguna tersebut." />
                                </label>
                                @php
                                    $simPermOptions = collect($permissions)->map(fn ($p) => [
                                        'value' => (string) $p->name,
                                        'label' => $p->human_label . ' [' . $p->name . ']',
                                    ])->values()->all();
                                @endphp
                                <x-custom.forms.select2
                                    model="selectedPermission"
                                    label="Pilih Permission / Izin"
                                    placeholder="Pilih Permission..."
                                    :required="true"
                                    :allow-clear="true"
                                    :is-live="true"
                                    :data="$simPermOptions" />
                                <div class="form-note fs-11px text-muted mt-1">Permission spesifik yang ingin disimulasikan.</div>
                            </div>

                            <!-- Action Button -->
                            <x-custom.button type="submit" variant="primary" icon="ni-play-circle" loading="simulate" class="w-100 justify-content-center py-2-5" wire:click="simulate">
                                Jalankan Simulasi Akses
                            </x-custom.button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right Result Panel -->
            <div class="col-lg-8">
                @if ($simulationRun && !empty($simulationResult))
                    @php
                        $isAllowed = ($simulationResult['effective_result'] === 'ALLOW');
                    @endphp
                    <div class="sec-section-card">
                        <!-- Result Header Banner -->
                        <div class="p-4 border-bottom {{ $isAllowed ? 'bg-success-subtle text-success-emphasis border-success-subtle' : 'bg-danger-subtle text-danger-emphasis border-danger-subtle' }}">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="sec-icon-circle" style="width: 50px; height: 50px; font-size: 24px; background: {{ $isAllowed ? 'linear-gradient(135deg, #059669, #10b981)' : 'linear-gradient(135deg, #e11d48, #ea580c)' }};">
                                        <em class="icon {{ $isAllowed ? 'ni ni-check-circle' : 'ni ni-cross-circle' }}"></em>
                                    </div>
                                    <div>
                                        <div class="fs-11px fw-bold text-uppercase letter-spacing-1">Status Keputusan Otorisasi</div>
                                        <h3 class="fs-22px fw-bold mb-0">
                                            {{ $isAllowed ? 'DISETUJUI (ALLOWED)' : 'DITOLAK (DENIED)' }}
                                        </h3>
                                    </div>
                                </div>

                                <span class="badge {{ $isAllowed ? 'bg-success text-white' : 'bg-danger text-white' }} fs-12px px-3 py-1-5 rounded-pill shadow-xs">
                                    Effective: {{ $simulationResult['effective_result'] }}
                                </span>
                            </div>
                        </div>

                        <!-- Target Details -->
                        <div class="p-3 bg-light-subtle border-bottom">
                            <div class="row g-3 fs-12px">
                                <div class="col-md-6">
                                    <div class="text-muted fs-11px fw-semibold text-uppercase">Subjek Pengguna:</div>
                                    <div class="fw-bold text-dark fs-14px">{{ $simulationResult['user']['name'] }}</div>
                                    <div class="text-muted">{{ $simulationResult['user']['email'] }}</div>
                                    <div class="mt-1 d-flex flex-wrap gap-1">
                                        @foreach ($simulationResult['user']['roles'] as $rName)
                                            <span class="badge bg-primary-dim text-primary border border-primary-subtle fs-10px px-2 py-0-5 rounded-pill">{{ $rName }}</span>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="text-muted fs-11px fw-semibold text-uppercase">Target Permission:</div>
                                    <div class="fw-bold text-dark fs-14px">{{ $simulationResult['permission']['human_label'] }}</div>
                                    <div class="font-monospace fs-11px text-secondary">{{ $simulationResult['permission']['name'] }}</div>
                                    @if ($simulationResult['permission']['is_dangerous'])
                                        <span class="badge bg-danger-dim text-danger border border-danger-subtle fs-10px px-2 py-0-5 rounded-pill mt-1">Sensitif / High-Risk</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Evaluation Trace -->
                        <div class="p-3 p-md-4">
                            <h6 class="title fs-14px fw-bold text-dark mb-3 d-flex align-items-center gap-1">
                                <em class="icon ni ni-timeline text-primary"></em>
                                <span>Rantai Evaluasi Otorisasi (Evaluation Trace)</span>
                                <x-custom.tooltip-hint text="Effective Permission Trace menelusuri 6 tahap penentu keputusan akses: mulai dari bypass SUPER-ADMIN, penolakan individu (Deny Override), izin individu (Allow Override), izin peran (Role), status Feature Flag modul, hingga keputusan akhir." />
                            </h6>

                            <div class="d-flex flex-column gap-2-5">
                                <!-- Step 1: SUPER-ADMIN Check -->
                                <div class="p-3 rounded-12 border {{ $simulationResult['is_super_admin'] ? 'bg-success-subtle border-success' : 'bg-light-subtle border-light' }}">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div class="fw-bold fs-13px text-dark">
                                            Langkah 1: Evaluasi Protected System Role (SUPER-ADMIN)
                                        </div>
                                        @if ($simulationResult['is_super_admin'])
                                            <span class="badge bg-success fs-11px rounded-pill">MATCH (Bypass Allowed)</span>
                                        @else
                                            <span class="badge bg-light text-muted border fs-11px rounded-pill">PASS (Bukan SUPER-ADMIN)</span>
                                        @endif
                                    </div>
                                    <p class="fs-12px text-muted mb-0 mt-1">
                                        @if ($simulationResult['is_super_admin'])
                                            Pengguna memiliki role <strong>SUPER-ADMIN</strong>. Sesuai kebijakan Level 1, seluruh izin diberikan secara otomatis tanpa memeriksa konfigurasi role lain atau deny override.
                                        @else
                                            Pengguna bukan SUPER-ADMIN. Evaluasi berlanjut ke aturan kebijakan sistem dan role-based grants.
                                        @endif
                                    </p>
                                </div>

                                @if (!$simulationResult['is_super_admin'])
                                    <!-- Step 2: TTD Prohibition Check -->
                                    <div class="p-3 rounded-12 border {{ $simulationResult['is_ttd_blocked'] ? 'bg-danger-subtle border-danger' : 'bg-light-subtle border-light' }}">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="fw-bold fs-13px text-dark">
                                                Langkah 2: Kebijakan Pembatasan TTD (Signature Policy)
                                            </div>
                                            @if ($simulationResult['is_ttd_blocked'])
                                                <span class="badge bg-danger fs-11px rounded-pill">BLOCKED (USER Dilarang TTD)</span>
                                            @else
                                                <span class="badge bg-light text-muted border fs-11px rounded-pill">PASS</span>
                                            @endif
                                        </div>
                                        <p class="fs-12px text-muted mb-0 mt-1">
                                            @if ($simulationResult['is_ttd_blocked'])
                                                Target permission termasuk dalam modul TTD (<code>signature.*</code>) dan pengguna memiliki role <strong>USER</strong>. Sistem secara tegas melarang hak TTD untuk role USER. Akses langsung <strong>DENIED</strong>.
                                            @else
                                                Bukan pembatasan TTD untuk role USER. Evaluasi berlanjut ke role grants.
                                            @endif
                                        </p>
                                    </div>

                                    <!-- Step 3: Role Breakdown & Scoped Deny Overrides -->
                                    <div class="p-3 rounded-12 border bg-light-subtle border-light">
                                        <div class="fw-bold fs-13px text-dark mb-2">
                                            Langkah 3: Evaluasi Hak Akses Role &amp; Pengecualian Khusus (Scoped Deny)
                                        </div>

                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered align-middle mb-0 sec-table-clean rounded-8 overflow-hidden">
                                                <thead class="table-light fs-11px text-muted">
                                                    <tr>
                                                        <th>Role Pengguna</th>
                                                        <th class="text-center">
                                                            <span class="d-inline-flex align-items-center gap-1">
                                                                <span>Grant Global Role</span>
                                                                <x-custom.tooltip-hint text="Menunjukkan apakah peran ini secara bawaan memiliki izin tersebut." />
                                                            </span>
                                                        </th>
                                                        <th class="text-center">
                                                            <span class="d-inline-flex align-items-center gap-1">
                                                                <span>Deny Override</span>
                                                                <x-custom.tooltip-hint text="Menunjukkan apakah ada aturan pemblokiran khusus untuk pengguna ini yang mengalahkan izin peran." />
                                                            </span>
                                                        </th>
                                                        <th class="text-center">Hasil Per Role</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="fs-12px">
                                                    @forelse ($simulationResult['role_breakdown'] as $rb)
                                                        <tr>
                                                            <td class="fw-bold">{{ $rb['role_name'] }}</td>
                                                            <td class="text-center">
                                                                @if ($rb['has_global_grant'])
                                                                    <span class="badge bg-success-dim text-success fs-10px rounded-pill">GRANT</span>
                                                                @else
                                                                    <span class="badge bg-light text-muted fs-10px rounded-pill">NO GRANT</span>
                                                                @endif
                                                            </td>
                                                            <td class="text-center">
                                                                @if ($rb['has_deny_override'])
                                                                    <span class="badge bg-danger text-white fs-10px rounded-pill" title="{{ $rb['override_reason'] }}">
                                                                        DENY ({{ Str::limit($rb['override_reason'], 20) }})
                                                                    </span>
                                                                @else
                                                                    <span class="badge bg-light text-muted fs-10px rounded-pill">TIDAK ADA</span>
                                                                @endif
                                                            </td>
                                                            <td class="text-center">
                                                                @if ($rb['role_result'] === 'ALLOW')
                                                                    <span class="badge bg-success text-white fs-10px px-2 rounded-pill">ALLOW</span>
                                                                @else
                                                                    <span class="badge bg-secondary text-white fs-10px px-2 rounded-pill">DENY</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @empty
                                                        <x-custom.table.empty-state
                                                            colspan="4"
                                                            icon="ni-shield"
                                                            title="Pengguna belum memiliki role aktif"
                                                            description="Tidak ada peran yang saat ini terpasang pada akun pengguna ini." />
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    @if (! empty($simulationResult['trace']))
                                        <div class="p-3 rounded-12 border bg-light-subtle border-light">
                                            <div class="fw-bold fs-13px text-dark mb-2">
                                                Langkah Evaluasi 6-Tahap (Unified Single-Engine IAM)
                                            </div>
                                            <div class="d-flex flex-column gap-2">
                                                @foreach ($simulationResult['trace'] as $traceStep)
                                                    @php
                                                        $status = $traceStep['status'] ?? 'PASS';
                                                        $badgeClass = match ($status) {
                                                            'MATCH' => 'bg-success text-white',
                                                            'BLOCKED' => 'bg-danger text-white',
                                                            'SKIPPED' => 'bg-secondary-subtle text-muted',
                                                            default => 'bg-light text-muted border',
                                                        };
                                                    @endphp
                                                    <div class="d-flex align-items-center justify-content-between gap-2 p-2 rounded-8 border">
                                                        <div>
                                                            <div class="fw-semibold fs-12px text-dark">
                                                                Step {{ $traceStep['step'] ?? '-' }}: {{ $traceStep['label'] ?? $traceStep['layer'] ?? '' }}
                                                            </div>
                                                            <div class="fs-11px text-muted">{{ $traceStep['detail'] ?? '' }}</div>
                                                        </div>
                                                        <span class="badge {{ $badgeClass }} fs-10px rounded-pill flex-shrink-0">{{ $status }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    <!-- Final Conclusion -->
                                    <div class="p-3 rounded-12 border {{ $isAllowed ? 'bg-success-subtle border-success' : 'bg-danger-subtle border-danger' }}">
                                        <div class="fw-bold fs-13px text-dark">
                                            Kesimpulan Akhir (Step {{ $simulationResult['winning_step'] ?? '-' }})
                                        </div>
                                        <p class="fs-12px mb-0 mt-1">
                                            {{ $simulationResult['reason'] ?? ($isAllowed ? 'Pengguna DIIZINKAN mengakses permission ini.' : 'Pengguna DITOLAK mengakses permission ini.') }}
                                        </p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @else
                    <div class="sec-section-card h-100 d-flex align-items-center justify-content-center">
                        <div class="p-5 text-center">
                            <div class="sec-icon-circle mx-auto mb-3" style="width: 56px; height: 56px; font-size: 26px; background: linear-gradient(135deg, #1e293b, #475569);">
                                <em class="icon ni ni-cpu"></em>
                            </div>
                            <h5 class="text-dark fw-bold">Simulator Siap Digunakan</h5>
                            <p class="text-muted fs-13px mb-0" style="max-width: 420px;">
                                Pilih pengguna dan permission pada panel sebelah kiri, lalu klik <strong>Jalankan Simulasi Akses</strong> untuk melihat rincian evaluasi izin secara transparan.
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
        @endif
    </div>
</div>
