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
                        <x-custom.badge.live-status theme="light" color="emerald" label="USER ACCESS • SCOPED DENY OVERRIDES" />
                        <span class="badge bg-dark bg-opacity-50 text-white-50 border border-white border-opacity-10 px-2-5 py-1 rounded-pill small">
                            <em class="icon ni ni-shield-check me-1 text-success"></em>Least Privilege Active
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <h2 class="text-white fw-bold mb-0" style="font-size: clamp(1.3rem, 2.8vw, 1.85rem);">
                            Akses Pengguna &amp; Pengecualian Izin (Override)
                        </h2>
                        <x-custom.tooltip-hint light text="Allow/Deny Override memungkinkan Anda mencabut atau mengatur izin tertentu khusus untuk satu orang tanpa mengubah hak akses pengguna lain yang memiliki peran sama." />
                    </div>
                    <p class="text-white-50 mb-0 small" style="line-height: 1.5;">
                        Kelola hak akses individual dan pengecualian izin (Deny Override) per pengguna. Blokir izin spesifik pada role tertentu tanpa merubah konfigurasi global role pengguna lain.
                    </p>
                </div>
                <div class="col-lg-5 text-lg-end">
                    <div class="d-flex align-items-center justify-content-lg-end gap-2 flex-wrap">
                        <a href="{{ route('admin.iam.access.index') }}" wire:navigate
                           data-bs-toggle="tooltip" data-bs-placement="bottom"
                           data-bs-title="Kembali ke pengaturan hak akses umum berdasarkan peran (Role)"
                           class="btn btn-sm btn-white btn-outline-light rounded-pill px-3 shadow-sm">
                            <em class="icon ni ni-shield-check text-primary me-1"></em>
                            <span>Role Matrix</span>
                        </a>
                        <a href="{{ route('admin.iam.simulator.index') }}" wire:navigate
                           data-bs-toggle="tooltip" data-bs-placement="bottom"
                           data-bs-title="Uji dampak pengecualian izin pengguna pada halaman simulator"
                           class="btn btn-sm btn-outline-light text-white rounded-pill px-3">
                            <em class="icon ni ni-cpu text-info me-1"></em>
                            <span>Simulator</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- 2. QUICK NAVIGATION TABS                                                  -->
        <!-- ========================================================================= -->
        @include('livewire.system.iam.partials.iam-navigation', ['active' => 'overrides'])

        @if (! $readyToLoad)
            <x-custom.shimmer.metric-cards :count="4" class="mb-4" />
            <x-custom.shimmer.table :rows="7" :cols="5" />
        @else
        <!-- ========================================================================= -->
        <!-- 3. TOP METRIC STATS                                                       -->
        <!-- ========================================================================= -->
        <div class="row g-3 mb-4">
            <!-- Metric 1: Total Users -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-emerald p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Total Pengguna</span>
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
                        Status: <strong class="text-dark">Seluruh Akun Terdaftar</strong>
                    </div>
                </div>
            </div>

            <!-- Metric 2: Total Deny Overrides -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-rose p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Izin Dibatasi (Deny)</span>
                            <div class="d-flex align-items-baseline gap-2 mt-1">
                                <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.4rem, 2.5vw, 1.85rem);">
                                    {{ $totalDenyOverrides }}
                                </h3>
                                <span class="badge bg-danger-dim text-danger rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;">
                                    Aktif
                                </span>
                            </div>
                        </div>
                        <div class="sec-icon-circle" style="background: linear-gradient(135deg, #e11d48, #ea580c);">
                            <em class="icon ni ni-shield-alert"></em>
                        </div>
                    </div>
                    <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                        Aturan: <strong class="text-danger">Role-Scoped Deny</strong>
                    </div>
                </div>
            </div>

            <!-- Metric 3: Users with Overrides -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-amber p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Pengguna Terbatas</span>
                            <div class="d-flex align-items-baseline gap-2 mt-1">
                                <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.4rem, 2.5vw, 1.85rem);">
                                    {{ $usersWithOverride }}
                                </h3>
                                <span class="badge bg-amber-dim text-amber rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;">
                                    User
                                </span>
                            </div>
                        </div>
                        <div class="sec-icon-circle" style="background: linear-gradient(135deg, #d97706, #f59e0b);">
                            <em class="icon ni ni-user-cross"></em>
                        </div>
                    </div>
                    <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                        Pengecualian: <strong class="text-amber">Konfigurasi Khusus</strong>
                    </div>
                </div>
            </div>

            <!-- Metric 4: Protected Super Admins -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-indigo p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Akun Super Admin</span>
                            <div class="d-flex align-items-baseline gap-2 mt-1">
                                <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.4rem, 2.5vw, 1.85rem);">
                                    {{ $totalSuperAdmins }}
                                </h3>
                                <span class="badge bg-indigo-dim text-indigo rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;">
                                    Kebal Override
                                </span>
                            </div>
                        </div>
                        <div class="sec-icon-circle" style="background: linear-gradient(135deg, #4f46e5, #6366f1);">
                            <em class="icon ni ni-shield-star"></em>
                        </div>
                    </div>
                    <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                        Status: <strong class="text-dark">Bypass Protected</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- 4. MAIN USERS LIST & OVERRIDE TABLE                                       -->
        <!-- ========================================================================= -->
        <div class="sec-section-card mb-4">
            <!-- Card Header -->
            <div class="sec-card-header sec-header-amber">
                <div class="d-flex align-items-center gap-2">
                    <div class="sec-icon-circle" style="width: 32px; height: 32px; font-size: 15px; background: linear-gradient(135deg, #d97706, #f59e0b);">
                        <em class="icon ni ni-users"></em>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-0 fs-15px">Daftar Hak Akses Pengguna</h5>
                        <div class="small text-muted fs-11px">Kelola izin individual dan deny override per pengguna</div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <!-- Role Filter -->
                    <div style="min-width: 190px;">
                        @php
                            $overrideRoleOptions = collect($rolesList)->map(fn ($roleName) => ['value' => (string) $roleName, 'label' => (string) $roleName])->values()->all();
                        @endphp
                        <x-custom.forms.select2
                            model="filterRole"
                            label="Filter Role"
                            placeholder="Semua Role"
                            :allow-clear="true"
                            :is-live="true"
                            :data="$overrideRoleOptions" />
                    </div>

                    <!-- Search Input -->
                    <div class="form-control-wrap" style="min-width: 240px;">
                        <div class="form-icon form-icon-left">
                            <em class="icon ni ni-search text-muted"></em>
                        </div>
                        <input type="text"
                               class="form-control form-control-sm rounded-pill sec-input"
                               style="height: 38px;"
                               placeholder="Cari nama, email, username..."
                               wire:model.live.debounce.300ms="search">
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead class="table-light fs-11px text-muted text-uppercase">
                            <tr>
                                <th class="ps-3 py-3" style="width: 45px;">No</th>
                                <th class="py-3">Pengguna</th>
                                <th class="py-3">Role Terdaftar</th>
                                <th class="py-3 text-center">
                                    <span class="d-inline-flex align-items-center gap-1">
                                        <span>Status Hak Akses</span>
                                        <x-custom.tooltip-hint text="Menunjukkan apakah akun mengikuti hak akses peran standar atau memiliki pembatasan khusus (Deny Override) yang memblokir izin tertentu." />
                                    </span>
                                </th>
                                <th class="pe-3 py-3 text-end" style="width: 150px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="fs-13px">
                            @forelse ($users as $index => $user)
                                @php
                                    $overrideCount = $user->permissionOverrides->count();
                                    $isSuperAdmin = $user->hasRole('SUPER-ADMIN');
                                @endphp
                                <tr wire:key="user-row-{{ $user->id }}">
                                    <td class="ps-3 text-muted fs-12px">
                                        {{ $users->firstItem() + $index }}
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2-5">
                                            <div class="sec-icon-circle" style="width: 36px; height: 36px; font-size: 14px; background: linear-gradient(135deg, #1e293b, #334155);">
                                                <span>{{ strtoupper(substr($user->name, 0, 2)) }}</span>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark">{{ $user->name }}</div>
                                                <div class="fs-11px text-muted d-flex align-items-center gap-2">
                                                    <span>{{ $user->email }}</span>
                                                    @if ($user->username)
                                                        <span class="text-secondary font-monospace">({{ '@' . $user->username }})</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            @forelse ($user->roles as $role)
                                                @php
                                                    $badgeClass = match($role->name) {
                                                        'SUPER-ADMIN' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                                                        'ADMINISTRATOR', 'ADMIN' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                                        'USER' => 'bg-slate-100 text-slate-800 border-slate-200',
                                                        default => 'bg-amber-100 text-amber-800 border-amber-200',
                                                    };
                                                @endphp
                                                <span class="badge {{ $badgeClass }} border fs-11px px-2 py-0-5 rounded-pill">
                                                    {{ $role->name }}
                                                </span>
                                            @empty
                                                <span class="badge bg-light text-muted border fs-11px rounded-pill">USER</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        @if ($isSuperAdmin)
                                            <span class="badge bg-indigo-dim text-indigo border border-indigo-subtle fs-11px px-2-5 py-1 rounded-pill">
                                                <em class="icon ni ni-shield-star me-1"></em> Bypass Penuh
                                            </span>
                                        @elseif ($overrideCount > 0)
                                            <span class="badge bg-danger-dim text-danger border border-danger-subtle fs-11px px-2-5 py-1 rounded-pill" title="{{ $overrideCount }} izin dibatasi khusus">
                                                <em class="icon ni ni-shield-alert me-1"></em> {{ $overrideCount }} Izin Dibatasi (Deny)
                                            </span>
                                        @else
                                            <span class="badge bg-success-dim text-success border border-success-subtle fs-11px px-2-5 py-1 rounded-pill">
                                                <em class="icon ni ni-check-circle me-1"></em> Standar (Role Global)
                                            </span>
                                        @endif
                                    </td>
                                    <td class="pe-3 text-end">
                                        <button type="button"
                                                class="btn btn-outline-primary btn-xs rounded-pill px-3 shadow-none"
                                                wire:click="openManageModal({{ $user->id }})"
                                                wire:loading.attr="disabled"
                                                wire:target="openManageModal({{ $user->id }})"
                                                data-bs-toggle="tooltip"
                                                data-bs-title="Buka rincian izin efektif dan atur pembatasan khusus untuk {{ $user->name }}">
                                            <span wire:loading.remove wire:target="openManageModal({{ $user->id }})">
                                                <em class="icon ni ni-shield-check me-1"></em><span>Kelola Akses</span>
                                            </span>
                                            <span wire:loading wire:target="openManageModal({{ $user->id }})" style="display: none;">
                                                <span class="spinner-border spinner-border-sm me-1"></span><span>Membuka...</span>
                                            </span>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <x-custom.table.empty-state
                                    colspan="5"
                                    icon="ni-users"
                                    title="Tidak ada data pengguna yang ditemukan"
                                    description="Coba ubah kata kunci pencarian atau pilih filter peran (role) yang berbeda." />
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-custom.table.pagination :paginator="$users" />
            </div>
        </div>
        @endif

        <!-- ========================================================================= -->
        <!-- 5. MODAL KELOLA AKSES & OVERRIDE PENGGUNA                                 -->
        <!-- ========================================================================= -->
        @if ($showManageModal && $selectedUser)
            @php
                $authService = app(\App\Platform\Iam\UnifiedAuthorizationService::class);
                $effectivePermissions = $authService->getEffectivePermissions($selectedUser);
                $isSuperAdmin = $selectedUser->hasRole('SUPER-ADMIN');
            @endphp
            <div class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); z-index: 1050;">
                <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
                    <div class="modal-content shadow-2xl border-0 rounded-16 overflow-hidden">
                        <!-- Modal Header -->
                        <div class="modal-header border-bottom py-3 px-4 bg-light-subtle d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-3">
                                <div class="sec-icon-circle" style="width: 44px; height: 44px; font-size: 16px; background: linear-gradient(135deg, #4f46e5, #6366f1);">
                                    <span>{{ strtoupper(substr($selectedUser->name, 0, 2)) }}</span>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-2">
                                        <h5 class="modal-title fs-16px fw-bold text-dark mb-0">{{ $selectedUser->name }}</h5>
                                        <span class="fs-12px text-muted font-monospace">({{ $selectedUser->email }})</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 mt-1">
                                        <span class="fs-12px text-muted">Role Pengguna:</span>
                                        @foreach ($selectedUser->roles as $r)
                                            <span class="badge bg-primary-dim text-primary border border-primary-subtle fs-11px px-2 py-0 rounded-pill">
                                                {{ $r->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <button type="button" class="btn-close" wire:click="closeManageModal" aria-label="Close"></button>
                        </div>

                        <!-- Modal Body -->
                        <div class="modal-body p-4" x-data="{ tab: 'overrides' }">
                            @if ($isSuperAdmin)
                                <!-- Super Admin Protection Notice -->
                                <div class="alert alert-indigo alert-icon bg-indigo-50 border-indigo-200 text-indigo-900 p-3 rounded-12 mb-0">
                                    <em class="icon ni ni-shield-star fs-24px text-indigo-600 me-2"></em>
                                    <div>
                                        <h6 class="alert-heading fs-14px fw-bold mb-1">Pengguna Terlindungi (SUPER-ADMIN)</h6>
                                        <p class="fs-12px mb-0 leading-relaxed">
                                            Akun ini memiliki peran <strong>SUPER-ADMIN</strong>. Sesuai arsitektur keamanan IAM, pengguna dengan role SUPER-ADMIN selalu memiliki hak akses penuh ke seluruh modul sistem secara bypass, dan <strong>kebal terhadap Deny Override</strong>.
                                        </p>
                                    </div>
                                </div>
                            @else
                                <!-- Modal Navigation Pills -->
                                <x-custom.tabs.scrollable-nav id="iamUserOverrideModalTabs" card-class="mb-4">
                                    <x-custom.tabs.tab-pill
                                        alpine-active="tab === 'overrides'"
                                        @click="tab = 'overrides'"
                                        icon="ni-shield-alert"
                                        icon-color="text-danger"
                                        title="Pengecualian Izin (Deny Override)"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="bottom"
                                        data-bs-title="Matikan izin tertentu khusus untuk pengguna ini beserta catatan alasannya"
                                        :count="$selectedUser->permissionOverrides->count() > 0 ? $selectedUser->permissionOverrides->count() : null"
                                        theme="rose" />
                                    <x-custom.tabs.tab-pill
                                        alpine-active="tab === 'effective'"
                                        @click="tab = 'effective'"
                                        icon="ni-shield-check"
                                        icon-color="text-success"
                                        title="Daftar Izin Efektif"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="bottom"
                                        data-bs-title="Lihat daftar bersih seluruh fitur yang benar-benar bisa diakses pengguna ini sekarang"
                                        :count="count($effectivePermissions)"
                                        theme="emerald" />
                                </x-custom.tabs.scrollable-nav>

                                <!-- TAB 1: DENY OVERRIDES -->
                                <div x-show="tab === 'overrides'">
                                    <div class="alert alert-light border border-slate-200 p-3 mb-4 rounded-12 text-muted fs-12px">
                                        <strong class="text-dark">Prinsip Deny Override:</strong> Anda dapat membatalkan izin tertentu khusus untuk pengguna ini pada role tertentu tanpa mengubah konfigurasi role global. Masukkan alasan sebelum memblokir izin untuk keperluan audit trail.
                                    </div>

                                    <div class="row g-4">
                                        @foreach ($selectedUser->roles as $role)
                                            @php
                                                $rolePerms = $role->permissions()->orderBy('name')->get();
                                            @endphp
                                            <div class="col-12" wire:key="user-role-card-{{ $role->id }}">
                                                <div class="card card-bordered shadow-none border rounded-12">
                                                    <div class="card-header py-2-5 px-3 bg-light-subtle border-bottom d-flex align-items-center justify-content-between">
                                                        <div class="d-flex align-items-center gap-2">
                                                            <em class="icon ni ni-shield-half text-primary fs-16px"></em>
                                                            <h6 class="title fs-13px fw-bold mb-0 text-dark">
                                                                Izin Global Role: {{ $role->name }}
                                                            </h6>
                                                        </div>
                                                        <span class="badge bg-light text-muted border fs-11px rounded-pill">
                                                            {{ $rolePerms->count() }} Izin Diberikan
                                                        </span>
                                                    </div>

                                                    <div class="card-inner p-0">
                                                        <div class="table-responsive">
                                                            <table class="table table-sm table-hover align-middle mb-0">
                                                                <thead class="table-light fs-11px text-muted text-uppercase">
                                                                    <tr>
                                                                        <th class="ps-3 py-2">Nama Izin &amp; Kode</th>
                                                                        <th class="py-2" style="width: 320px;">Alasan Pengecualian</th>
                                                                        <th class="py-2 text-center" style="width: 140px;">Status Hak</th>
                                                                        <th class="pe-3 py-2 text-end" style="width: 130px;">Aksi</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody class="fs-12px">
                                                                    @forelse ($rolePerms as $perm)
                                                                        @php
                                                                            $override = $selectedUser->permissionOverrides->first(function ($ov) use ($perm) {
                                                                                return $ov->permission_id === $perm->id && $ov->effect === 'deny' && $ov->is_active;
                                                                            });
                                                                            $isDenied = ($override !== null);
                                                                        @endphp
                                                                        <tr wire:key="override-item-{{ $role->id }}-{{ $perm->id }}" class="{{ $isDenied ? 'table-danger' : '' }}">
                                                                            <td class="ps-3 py-2">
                                                                                <div class="fw-semibold text-dark">{{ $perm->human_label }}</div>
                                                                                <div class="font-monospace fs-11px text-muted">{{ $perm->name }}</div>
                                                                            </td>
                                                                            <td class="py-2">
                                                                                @if ($isDenied)
                                                                                    <div class="text-danger fs-11px fw-medium">
                                                                                        <em class="icon ni ni-info me-1"></em>{{ $override->reason }}
                                                                                    </div>
                                                                                @else
                                                                                    <input type="text"
                                                                                           class="form-control form-control-sm fs-11px py-1 rounded-8"
                                                                                           placeholder="Tulis alasan jika ingin memblokir..."
                                                                                           wire:model.defer="denyReasons.{{ $perm->id }}">
                                                                                @endif
                                                                            </td>
                                                                            <td class="py-2 text-center">
                                                                                @if ($isDenied)
                                                                                    <span class="badge bg-danger text-white fs-10px px-2 py-0-5 rounded-pill">
                                                                                        <em class="icon ni ni-cross-circle me-0-5"></em> DIBLOKIR
                                                                                    </span>
                                                                                @else
                                                                                    <span class="badge bg-success-dim text-success border border-success-subtle fs-10px px-2 py-0-5 rounded-pill">
                                                                                        <em class="icon ni ni-check-circle me-0-5"></em> Diizinkan
                                                                                    </span>
                                                                                @endif
                                                                            </td>
                                                                            <td class="pe-3 py-2 text-end">
                                                                                @if ($isDenied)
                                                                                    <button type="button"
                                                                                            class="btn btn-outline-success btn-xs rounded-pill px-2-5"
                                                                                            wire:click="toggleDenyOverride({{ $perm->id }})"
                                                                                            wire:loading.attr="disabled"
                                                                                            wire:target="toggleDenyOverride({{ $perm->id }})"
                                                                                            data-bs-toggle="tooltip"
                                                                                            data-bs-title="Cabut pemblokiran dan kembalikan hak akses sesuai peran pengguna">
                                                                                        <span wire:loading.remove wire:target="toggleDenyOverride({{ $perm->id }})">
                                                                                            <em class="icon ni ni-undo me-1"></em> Pulihkan
                                                                                        </span>
                                                                                        <span wire:loading wire:target="toggleDenyOverride({{ $perm->id }})" style="display: none;">
                                                                                            <span class="spinner-border spinner-border-sm"></span>
                                                                                        </span>
                                                                                    </button>
                                                                                @else
                                                                                    <button type="button"
                                                                                            class="btn btn-outline-danger btn-xs rounded-pill px-2-5"
                                                                                            wire:click="toggleDenyOverride({{ $perm->id }})"
                                                                                            wire:loading.attr="disabled"
                                                                                            wire:target="toggleDenyOverride({{ $perm->id }})"
                                                                                            data-bs-toggle="tooltip"
                                                                                            data-bs-title="Blokir izin ini khusus untuk {{ $selectedUser->name }} saja">
                                                                                        <span wire:loading.remove wire:target="toggleDenyOverride({{ $perm->id }})">
                                                                                            <em class="icon ni ni-shield-alert me-1"></em> Blokir
                                                                                        </span>
                                                                                        <span wire:loading wire:target="toggleDenyOverride({{ $perm->id }})" style="display: none;">
                                                                                            <span class="spinner-border spinner-border-sm"></span>
                                                                                        </span>
                                                                                    </button>
                                                                                @endif
                                                                            </td>
                                                                        </tr>
                                                                    @empty
                                                                        <x-custom.table.empty-state
                                                                            colspan="4"
                                                                            icon="ni-shield-off"
                                                                            title="Belum ada izin pada role ini"
                                                                            description="Role ini belum memiliki daftar permission global yang aktif." />
                                                                    @endforelse
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- TAB 2: EFFECTIVE PERMISSIONS BREAKDOWN -->
                                <div x-show="tab === 'effective'" x-cloak>
                                    <div class="alert alert-success-subtle border border-success-subtle p-3 mb-4 rounded-12 text-dark fs-12px">
                                        Berikut adalah daftar seluruh <strong>{{ count($effectivePermissions) }} izin efektif</strong> yang aktif dapat digunakan oleh pengguna <strong>{{ $selectedUser->name }}</strong> setelah dikurangi Deny Override.
                                    </div>

                                    <div class="row g-2">
                                        @forelse ($effectivePermissions as $permName)
                                            @php
                                                $pModel = \App\Models\Permission::where('name', $permName)->first();
                                            @endphp
                                            <div class="col-md-6 col-lg-4" wire:key="eff-perm-{{ $permName }}">
                                                <div class="p-2-5 border rounded-10 bg-light-subtle d-flex align-items-center justify-content-between">
                                                    <div>
                                                        <div class="fs-12px fw-semibold text-dark">{{ $pModel?->human_label ?? $permName }}</div>
                                                        <div class="fs-10px font-monospace text-muted">{{ $permName }}</div>
                                                    </div>
                                                    <em class="icon ni ni-check-circle text-success fs-18px"></em>
                                                </div>
                                            </div>
                                        @empty
                                            <div class="col-12 text-center py-4 text-muted">
                                                Pengguna ini belum memiliki izin aktif sama sekali.
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Modal Footer -->
                        <div class="modal-footer border-top py-2-5 px-4 bg-light-subtle d-flex justify-content-end">
                            <button type="button" class="btn btn-outline-light text-dark btn-sm rounded-pill px-4" wire:click="closeManageModal">
                                <span>Tutup</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
