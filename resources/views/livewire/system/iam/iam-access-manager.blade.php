<div class="nk-content-body">
    @include('livewire.system.iam.partials.iam-styles')

    <style>
        .perm-card-compact {
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            transition: all 0.2s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
            overflow: hidden;
        }
        .perm-card-compact:hover {
            border-color: #cbd5e1;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }
        .perm-header-compact {
            padding: 8px 12px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .perm-item-row {
            padding: 5px 8px;
            border-radius: 6px;
            margin-bottom: 2px;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: all 0.12s ease;
            user-select: none;
        }
        .perm-item-row:hover {
            background: #f8fafc;
        }
        .perm-item-row.is-checked {
            background: rgba(99, 102, 241, 0.08);
        }
        .perm-item-row.is-checked .perm-label {
            font-weight: 600;
            color: #1e293b;
        }
        .perm-check-input {
            width: 15px;
            height: 15px;
            cursor: pointer;
            margin: 0;
            flex-shrink: 0;
        }
        .perm-label {
            font-size: 11.5px;
            line-height: 1.3;
            color: #334155;
            transition: color 0.12s ease;
        }
        .perm-code {
            font-size: 10px;
            color: #64748b;
            font-family: var(--bs-font-monospace, monospace);
        }
        .perm-btn-quick {
            padding: 2px 7px;
            font-size: 10px;
            font-weight: 600;
            border-radius: 4px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #475569;
            transition: all 0.15s ease;
            line-height: 1.4;
        }
        .perm-btn-quick:hover {
            background: #f1f5f9;
            color: #0f172a;
        }
        .perm-save-bar-floating {
            position: fixed;
            bottom: 24px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1045;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            background: rgba(15, 23, 42, 0.94);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 9999px;
            box-shadow: 0 20px 45px -10px rgba(0, 0, 0, 0.5), 0 0 0 1px rgba(255, 255, 255, 0.08);
            padding: 8px 12px 8px 18px;
            display: inline-flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            max-width: min(720px, calc(100vw - 32px));
            width: max-content;
            white-space: nowrap;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .save-bar-status-icon {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: rgba(245, 158, 11, 0.16);
            border: 1px solid rgba(245, 158, 11, 0.35);
            color: #fbbf24;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
        }
        .save-bar-title {
            color: #ffffff;
            font-weight: 700;
            font-size: 12px;
            letter-spacing: 0.3px;
        }
        .save-bar-role-badge {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: #cbd5e1;
            padding: 3px 10px;
            font-size: 11px;
            font-weight: 500;
        }
        .save-bar-btn-cancel {
            border: 1px solid rgba(255, 255, 255, 0.22);
            background: rgba(255, 255, 255, 0.04);
            color: #e2e8f0;
            transition: all 0.15s ease;
        }
        .save-bar-btn-cancel:hover {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
            border-color: rgba(255, 255, 255, 0.35);
        }
        .save-bar-btn-save {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            border: 1px solid rgba(99, 102, 241, 0.4);
            box-shadow: 0 4px 14px rgba(79, 70, 229, 0.4);
            transition: all 0.2s ease;
        }
        .save-bar-btn-save:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(79, 70, 229, 0.5);
        }
        @media (max-width: 576px) {
            .perm-save-bar-floating {
                border-radius: 16px;
                flex-direction: column;
                align-items: stretch;
                gap: 12px;
                padding: 12px 14px;
                width: calc(100vw - 32px);
                white-space: normal;
            }
            .perm-save-bar-floating .save-bar-btn-cancel,
            .perm-save-bar-floating .save-bar-btn-save {
                flex: 1;
                justify-content: center;
            }
        }

        /* ═══════════════════════════════════════════════════════════════
           DARK MODE STYLES FOR PERMISSION EDITOR (Quad-Ancestor Rule)
           ═══════════════════════════════════════════════════════════════ */
        .dark-mode .perm-card-compact,
        [data-theme="dark"] .perm-card-compact,
        [data-bs-theme="dark"] .perm-card-compact,
        html.dark-mode .perm-card-compact,
        body.dark-mode .perm-card-compact {
            background: #141c26 !important;
            border-color: #253347 !important;
            color: #cbd5e1 !important;
            box-shadow: 0 4px 15px -3px rgba(0, 0, 0, 0.3) !important;
        }
        .dark-mode .perm-card-compact:hover,
        body.dark-mode .perm-card-compact:hover {
            border-color: #3b82f6 !important;
        }
        .dark-mode .perm-header-compact,
        [data-theme="dark"] .perm-header-compact,
        [data-bs-theme="dark"] .perm-header-compact,
        html.dark-mode .perm-header-compact,
        body.dark-mode .perm-header-compact {
            border-bottom-color: #253347 !important;
            background: #192534 !important;
        }
        .dark-mode .perm-item-row:hover,
        body.dark-mode .perm-item-row:hover {
            background: #1f2c3d !important;
        }
        .dark-mode .perm-item-row.is-checked,
        body.dark-mode .perm-item-row.is-checked {
            background: rgba(99, 102, 241, 0.22) !important;
        }
        .dark-mode .perm-item-row.is-checked .perm-label,
        body.dark-mode .perm-item-row.is-checked .perm-label {
            color: #ffffff !important;
        }
        .dark-mode .perm-label,
        body.dark-mode .perm-label {
            color: #cbd5e1 !important;
        }
        .dark-mode .perm-code,
        body.dark-mode .perm-code {
            color: #818cf8 !important;
        }
        .dark-mode .perm-btn-quick,
        body.dark-mode .perm-btn-quick {
            background: #192534 !important;
            border-color: #253347 !important;
            color: #94a3b8 !important;
        }
        .dark-mode .perm-btn-quick:hover,
        body.dark-mode .perm-btn-quick:hover {
            background: #253347 !important;
            color: #ffffff !important;
        }
    </style>

    <div class="sec-main-content-wrap">
        <!-- ========================================================================= -->
        <!-- 1. TOP HERO BANNER                                                        -->
        <!-- ========================================================================= -->
        <div class="sec-hero-banner p-3 p-md-4 mb-4 text-white position-relative">
            <div class="sec-hero-glow" aria-hidden="true"></div>
            <div class="row align-items-center g-3 position-relative" style="z-index: 2;">
                <div class="col-lg-7">
                    <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                        <x-custom.badge.live-status theme="light" color="emerald" label="LIVE IAM MATRIX • HYBRID RBAC ACTIVE" />
                        @if($hasUnsavedChanges)
                            <span class="badge bg-warning text-dark px-2-5 py-1 rounded-pill small fw-bold shadow-sm animate__animated animate__pulse animate__infinite">
                                <em class="icon ni ni-alert-circle me-1"></em>Perubahan Belum Disimpan
                            </span>
                        @else
                            <span class="badge bg-dark bg-opacity-50 text-white-50 border border-white border-opacity-10 px-2-5 py-1 rounded-pill small">
                                <em class="icon ni ni-check-circle me-1 text-success"></em>Konfigurasi Tersinkronisasi
                            </span>
                        @endif
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <h2 class="text-white fw-bold mb-0" style="font-size: clamp(1.3rem, 2.8vw, 1.85rem);">
                            Pengaturan Akses Role &amp; Permission
                        </h2>
                        <x-custom.tooltip-hint light text="Atur hak akses berdasarkan peran jabatan. Semua akun yang memiliki peran sama akan otomatis mewarisi izin yang dicentang di halaman ini." />
                    </div>
                    <p class="text-white-50 mb-0 small" style="line-height: 1.5;">
                        Pusat kendali hak akses global berbasis peran (Role). Konfigurasi di sini berlaku ke seluruh pengguna dengan role terkait kecuali terdapat pengecualian (Deny Override).
                    </p>
                </div>
                <div class="col-lg-5 text-lg-end">
                    <div class="d-flex align-items-center justify-content-lg-end gap-2 flex-wrap">
                        <a href="{{ route('admin.iam.simulator.index') }}" wire:navigate
                           data-bs-toggle="tooltip" data-bs-placement="bottom"
                           data-bs-title="Uji hasil akhir hak akses seorang pengguna sebelum menerapkan perubahan"
                           class="btn btn-sm btn-white btn-outline-light rounded-pill px-3 shadow-sm">
                            <em class="icon ni ni-cpu text-info me-1"></em>
                            <span>Access Simulator</span>
                        </a>
                        @if ($selectedRole && $selectedRole->name !== 'SUPER-ADMIN')
                            <button type="button" 
                                    class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm d-inline-flex align-items-center gap-1-5 fw-bold"
                                    style="background: linear-gradient(135deg, #10b981 0%, #047857 100%); border: 1px solid rgba(255,255,255,0.22);"
                                    @click="dispatchDomEvent('request-iam-save')"
                                    data-bs-toggle="tooltip" data-bs-placement="bottom"
                                    data-bs-title="Simpan seluruh perubahan centang izin untuk peran yang sedang dibuka"
                                    wire:loading.attr="disabled"
                                    wire:target="savePermissions">
                                <span wire:loading wire:target="savePermissions" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                </span>
                                <span wire:loading.remove wire:target="savePermissions">
                                    <em class="icon ni ni-save"></em>
                                </span>
                                <span>Simpan Konfigurasi</span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- 2. QUICK NAVIGATION TABS                                                  -->
        <!-- ========================================================================= -->
        @include('livewire.system.iam.partials.iam-navigation', ['active' => 'access'])

        <!-- ========================================================================= -->
        <!-- 3. TOP METRIC STATS                                                       -->
        <!-- ========================================================================= -->
        <div class="row g-3 mb-4">
            <!-- Metric 1: Total Roles -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-emerald p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Total Role Terdaftar</span>
                            <div class="d-flex align-items-baseline gap-2 mt-1">
                                <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.4rem, 2.5vw, 1.85rem);">
                                    {{ $totalRoles }}
                                </h3>
                                <span class="badge bg-success-dim text-success rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;">
                                    Aktif
                                </span>
                            </div>
                        </div>
                        <div class="sec-icon-circle" style="background: linear-gradient(135deg, #059669, #10b981);">
                            <em class="icon ni ni-shield-check"></em>
                        </div>
                    </div>
                    <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                        Tingkat Role: <strong class="text-dark">SUPER-ADMIN s/d USER</strong>
                    </div>
                </div>
            </div>

            <!-- Metric 2: Total Permissions -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-indigo p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Katalog Izin (Permissions)</span>
                            <div class="d-flex align-items-baseline gap-2 mt-1">
                                <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.4rem, 2.5vw, 1.85rem);">
                                    {{ $totalPermissions }}
                                </h3>
                                <span class="badge bg-indigo-dim text-indigo rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;">
                                    Terdaftar
                                </span>
                            </div>
                        </div>
                        <div class="sec-icon-circle" style="background: linear-gradient(135deg, #4f46e5, #6366f1);">
                            <em class="icon ni ni-lock-alt"></em>
                        </div>
                    </div>
                    <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                        Total Modul: <strong class="text-dark">{{ $groups->count() }} Kelompok Modul</strong>
                    </div>
                </div>
            </div>

            <!-- Metric 3: Active Role Managed -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-amber p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Role Sedang Dikelola</span>
                            <h4 class="fw-bold mb-0 mt-1 text-dark" style="font-size: clamp(1.1rem, 2vw, 1.4rem);">
                                {{ $selectedRole ? (($hasMeta ? $selectedRole->metadata?->display_name : null) ?? $selectedRole->name) : '-' }}
                            </h4>
                        </div>
                        <div class="sec-icon-circle" style="background: linear-gradient(135deg, #d97706, #f59e0b);">
                            <em class="icon ni ni-user-check"></em>
                        </div>
                    </div>
                    <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                        Izin Aktif: <strong class="text-amber">{{ $selectedRole?->name === 'SUPER-ADMIN' ? 'Semua (Bypass)' : count($selectedPermissions) . ' Izin' }}</strong>
                    </div>
                </div>
            </div>

            <!-- Metric 4: User Overrides Active -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-rose p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-inline-flex align-items-center gap-1" style="font-size: 11px;">
                                <span>Pengecualian Izin (Overrides)</span>
                                <x-custom.tooltip-hint text="Jumlah pembatasan khusus pada akun individu yang mengesampingkan izin peran umum." />
                            </span>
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
                        Status: <strong class="text-danger">Pengecualian Individual</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- 4. ROLE CARDS SECTION                                                     -->
        <!-- ========================================================================= -->
        <div class="sec-section-card mb-4">
            <div class="sec-card-header sec-header-indigo">
                <div class="d-flex align-items-center gap-2">
                    <div class="sec-icon-circle" style="width: 32px; height: 32px; font-size: 15px; background: linear-gradient(135deg, #4f46e5, #6366f1);">
                        <em class="icon ni ni-shield-half"></em>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-0 fs-15px">Pilih Peran (Role) untuk Dikelola</h5>
                        <div class="small text-muted fs-11px">Klik salah satu kartu peran di bawah untuk mengonfigurasi izinnya</div>
                    </div>
                </div>
                <span class="badge bg-light text-muted border px-2-5 py-1 rounded-pill small">
                    {{ count($roleCards) }} Role Tersedia
                </span>
            </div>

            <div class="p-3 p-md-4">
                <div class="row g-3">
                    @foreach ($roleCards as $card)
                        @php
                            $isSelected = ($selectedRoleId === $card['model']->id);
                            $accentGradient = match($card['name']) {
                                'SUPER-ADMIN' => 'linear-gradient(135deg, #4f46e5, #6366f1)',
                                'ADMINISTRATOR', 'ADMIN' => 'linear-gradient(135deg, #059669, #10b981)',
                                'USER' => 'linear-gradient(135deg, #475569, #64748b)',
                                default => 'linear-gradient(135deg, #d97706, #f59e0b)',
                            };
                            $accentClass = match($card['name']) {
                                'SUPER-ADMIN' => 'sec-card-indigo',
                                'ADMINISTRATOR', 'ADMIN' => 'sec-card-emerald',
                                'USER' => 'sec-card-purple',
                                default => 'sec-card-amber',
                            };
                        @endphp
                        <div class="col-md-6 col-xl-4">
                            <div class="sec-stat-card {{ $accentClass }} p-3 h-100 cursor-pointer transition-all {{ $isSelected ? 'border-primary ring-2 ring-primary ring-opacity-50 shadow-md' : 'hover-shadow-sm' }}"
                                 wire:click="selectRole({{ $card['model']->id }})"
                                 style="cursor: pointer;">
                                <div class="d-flex flex-column justify-content-between h-100">
                                    <div>
                                        <div class="d-flex align-items-start justify-content-between mb-2">
                                            <div class="d-flex align-items-center gap-2-5">
                                                <div class="sec-icon-circle" style="width: 38px; height: 38px; font-size: 17px; background: {{ $accentGradient }};">
                                                    <em class="icon {{ $card['style']['icon'] }}"></em>
                                                </div>
                                                <div>
                                                    <h5 class="fs-15px fw-bold mb-0 text-dark">
                                                        {{ $card['display_name'] }}
                                                    </h5>
                                                    <span class="fs-11px text-muted font-monospace">{{ $card['name'] }}</span>
                                                </div>
                                            </div>

                                            <div class="d-flex flex-column align-items-end gap-1">
                                                @if ($card['is_system'])
                                                    <span class="badge bg-light text-muted border fs-10px px-2 py-0-5 rounded-pill">
                                                        System Role
                                                    </span>
                                                @else
                                                    <span class="badge bg-light text-muted border fs-10px px-2 py-0-5 rounded-pill">
                                                        Custom
                                                    </span>
                                                @endif

                                                @if ($isSelected)
                                                    <span class="badge bg-primary text-white fs-10px px-2 py-0-5 rounded-pill shadow-xs">
                                                        <em class="icon ni ni-check me-0-5"></em> Sedang Diedit
                                                    </span>
                                                @endif
                                            </div>
                                        </div>

                                        <p class="fs-12px text-muted mb-2-5 line-clamp-2" style="min-height: 32px;">
                                            {{ $card['style']['desc'] }}
                                        </p>
                                    </div>

                                    <div class="pt-2 border-top d-flex align-items-center justify-content-between">
                                        <div class="d-flex align-items-center gap-3 fs-11px text-muted">
                                            <span title="Pengguna Aktif">
                                                <em class="icon ni ni-users text-primary me-1"></em>
                                                <strong class="text-dark">{{ $card['users_count'] }}</strong> Akun
                                            </span>
                                            <span title="Jumlah Izin">
                                                <em class="icon ni ni-lock text-success me-1"></em>
                                                <strong class="text-dark">{{ $card['permissions_count'] }}</strong> Izin
                                            </span>
                                        </div>

                                        <button type="button" class="btn btn-xs {{ $isSelected ? 'btn-primary' : 'btn-outline-light text-dark' }} rounded-pill px-2-5">
                                            <span>{{ $isSelected ? 'Mengatur...' : 'Pilih Role' }}</span>
                                            <em class="icon ni ni-arrow-right ms-1"></em>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- 5. ROLE PERMISSION EDITOR (COMPACT, MINI & COLORFUL)                      -->
        <!-- ========================================================================= -->
        @if ($selectedRole)
            <div class="sec-section-card mb-5 position-relative"
                 wire:key="role-editor-{{ $selectedRole->id }}"
                 x-data="iamAccessEditor({
                     selected: {{ json_encode($selectedPermissions) }},
                     isSuperAdmin: {{ $selectedRole->name === 'SUPER-ADMIN' ? 'true' : 'false' }},
                     isUserRole: {{ $selectedRole->name === 'USER' ? 'true' : 'false' }},
                     roleName: '{{ $selectedRole->name }}'
                 })"
                 @request-iam-save.window="save()"
                 @permissions-saved.window="onSaved($event.detail.permissions)">
                <!-- Editor Header WITH VISIBLE & PROMINENT SAVE BUTTONS -->
                <div class="sec-card-header sec-header-emerald">
                    <div class="d-flex align-items-center gap-2-5 flex-wrap">
                        <div class="sec-icon-circle" style="width: 36px; height: 36px; font-size: 17px; background: linear-gradient(135deg, #059669, #10b981);">
                            <em class="icon ni ni-setting"></em>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h4 class="title fs-15px fw-bold text-dark mb-0">
                                    Konfigurasi Izin: {{ \Illuminate\Support\Facades\Schema::hasTable('iam_role_metadata') ? ($selectedRole->metadata?->display_name ?? $selectedRole->name) : $selectedRole->name }}
                                </h4>
                                @if ($selectedRole->name === 'SUPER-ADMIN')
                                    <span class="badge bg-indigo-dim text-indigo border border-indigo-subtle fs-10px rounded-pill"
                                          data-bs-toggle="tooltip"
                                          data-bs-title="SUPER-ADMIN otomatis mendapatkan seluruh izin sistem dan tidak dapat dimatikan agar tidak terjadi penguncian sistem.">
                                        Hardcoded Bypass
                                    </span>
                                @else
                                    <span class="badge bg-emerald-dim text-emerald border border-emerald-subtle fs-10px rounded-pill">
                                        <span x-text="selected.length"></span> Izin Terpilih
                                    </span>
                                    <span x-show="isDirty" x-cloak class="badge bg-warning text-dark border border-warning-subtle fs-10px rounded-pill animate__animated animate__pulse animate__infinite">
                                        <em class="icon ni ni-alert-circle me-1"></em>Belum Disimpan
                                    </span>
                                @endif
                            </div>
                            <div class="fs-11px text-muted">
                                Centang izin modul untuk peran <strong class="text-dark">{{ $selectedRole->name }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Right Controls: Search & DIRECT SAVE BUTTON -->
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <!-- Search Box (Client-side 0ms instant filtering) -->
                        <div class="form-control-wrap" style="width: 220px;">
                            <div class="form-icon form-icon-left" style="height: 34px;">
                                <em class="icon ni ni-search text-muted fs-12px"></em>
                            </div>
                            <input type="text"
                                   class="form-control form-control-sm rounded-pill sec-input"
                                   style="height: 34px; font-size: 12px; padding-left: 30px;"
                                   placeholder="Cari izin..."
                                   x-model="search">
                        </div>

                        <!-- Reset / Discard Button if dirty -->
                        @if ($selectedRole->name !== 'SUPER-ADMIN')
                            <button type="button" 
                                    x-show="isDirty"
                                    x-cloak
                                    class="btn btn-sm btn-outline-light text-dark rounded-pill px-3" 
                                    style="height: 34px; font-size: 12px;"
                                    @click="discard()"
                                    title="Kembalikan ke konfigurasi awal">
                                <em class="icon ni ni-undo me-1"></em>
                                <span>Batalkan</span>
                            </button>
                        @endif

                        <!-- PROMINENT SAVE BUTTON IN HEADER -->
                        @if ($selectedRole->name !== 'SUPER-ADMIN')
                            <button type="button"
                                    class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm d-inline-flex align-items-center gap-1"
                                    style="height: 34px; font-size: 12px;"
                                    @click="save()"
                                    :disabled="saving">
                                <span x-show="saving" class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                <em x-show="!saving" class="icon ni ni-save"></em>
                                <span>Simpan Konfigurasi</span>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Editor Body -->
                <div class="p-3 p-md-4">
                    @if ($selectedRole->name === 'SUPER-ADMIN')
                        <!-- Super Admin Alert -->
                        <div class="alert alert-indigo alert-icon bg-indigo-50 border-indigo-200 text-indigo-900 mb-3 p-2-5 rounded-10 fs-12px">
                            <em class="icon ni ni-shield-check fs-20px text-indigo-600 me-2"></em>
                            <div>
                                <strong>Akses Penuh Tanpa Batas (Bypass Terlindungi):</strong> Role SUPER-ADMIN memiliki seluruh izin secara otomatis (ALLOW) dan tidak dapat dikurangi demi keamanan sistem.
                            </div>
                        </div>
                    @elseif ($selectedRole->name === 'USER')
                        <!-- Regular User Policy Alert -->
                        <div class="alert alert-light alert-icon border border-slate-200 text-slate-800 mb-3 p-2-5 rounded-10 fs-12px">
                            <em class="icon ni ni-info fs-20px text-primary me-2"></em>
                            <div>
                                <strong>Kebijakan Khusus Role USER:</strong> Izin penandatanganan elektronik (<code>signature.*</code>) dilarang dan dinonaktifkan untuk role USER.
                            </div>
                        </div>
                    @endif

                    <!-- Module Cards Grid (Compact & Colorful) -->
                    <div class="row g-3">
                        @forelse ($groups as $group)
                            @php
                                $groupPerms = $group->relationLoaded('items')
                                    ? $group->items->pluck('permission')->filter()
                                    : ($group->relationLoaded('permissions') ? $group->permissions : collect());
                                $totalInGroup = $groupPerms->count();
                                $groupPermNames = $groupPerms->pluck('name')->values()->all();
                                $groupItemPayload = $groupPerms->map(fn($p) => [
                                    'name' => $p->name,
                                    'label' => $p->human_label ?? $p->name,
                                ])->values()->all();

                                // Distinctive colorful accents per module
                                $modTheme = match($group->name) {
                                    'dashboard' => ['color' => '#4f46e5', 'bg' => 'linear-gradient(135deg, rgba(99,102,241,0.08) 0%, rgba(79,70,229,0.02) 100%)', 'border' => '#e0e7ff', 'badge' => 'bg-indigo-dim text-indigo'],
                                    'layanan_sop' => ['color' => '#059669', 'bg' => 'linear-gradient(135deg, rgba(16,185,129,0.08) 0%, rgba(5,150,105,0.02) 100%)', 'border' => '#d1fae5', 'badge' => 'bg-emerald-dim text-emerald'],
                                    'surveys' => ['color' => '#0284c7', 'bg' => 'linear-gradient(135deg, rgba(6,182,212,0.08) 0%, rgba(2,132,199,0.02) 100%)', 'border' => '#cffafe', 'badge' => 'bg-info-dim text-info'],
                                    'cms_public' => ['color' => '#d97706', 'bg' => 'linear-gradient(135deg, rgba(245,158,11,0.08) 0%, rgba(217,119,6,0.02) 100%)', 'border' => '#fef3c7', 'badge' => 'bg-amber-dim text-amber'],
                                    'user_management' => ['color' => '#7c3aed', 'bg' => 'linear-gradient(135deg, rgba(168,85,247,0.08) 0%, rgba(124,58,237,0.02) 100%)', 'border' => '#f3e8ff', 'badge' => 'bg-purple-dim text-purple'],
                                    'iam_governance' => ['color' => '#e11d48', 'bg' => 'linear-gradient(135deg, rgba(244,63,94,0.08) 0%, rgba(225,29,72,0.02) 100%)', 'border' => '#ffe4e6', 'badge' => 'bg-danger-dim text-danger'],
                                    'system_infrastructure' => ['color' => '#0d9488', 'bg' => 'linear-gradient(135deg, rgba(20,184,166,0.08) 0%, rgba(13,148,136,0.02) 100%)', 'border' => '#ccfbf1', 'badge' => 'bg-teal-dim text-teal'],
                                    default => ['color' => '#475569', 'bg' => 'linear-gradient(135deg, rgba(100,116,139,0.08) 0%, rgba(71,85,105,0.02) 100%)', 'border' => '#f1f5f9', 'badge' => 'bg-light text-muted'],
                                };
                            @endphp

                            <div class="col-md-6 col-xl-4 col-xxl-3" 
                                 wire:key="module-group-{{ $group->id }}"
                                 x-show="isGroupVisible({{ json_encode($groupItemPayload) }})">
                                <div class="perm-card-compact h-100 d-flex flex-column justify-content-between" style="border-top: 3px solid {{ $modTheme['color'] }};">
                                    <div>
                                        <!-- Header Compact -->
                                        <div class="perm-header-compact" style="background: {{ $modTheme['bg'] }};">
                                            <div class="d-flex align-items-center gap-1-5 text-truncate pe-1">
                                                <em class="icon {{ $group->icon ?? 'ni ni-box' }} fs-14px flex-shrink-0" style="color: {{ $modTheme['color'] }};"></em>
                                                <span class="fw-bold fs-12px text-dark text-truncate" title="{{ $group->display_name }}">
                                                    {{ $group->display_name }}
                                                </span>
                                            </div>

                                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                <span class="badge {{ $modTheme['badge'] }} fs-10px px-1-5 py-0 rounded-pill">
                                                    <span x-text="countInGroup({{ json_encode($groupPermNames) }})"></span>/{{ $totalInGroup }}
                                                </span>

                                                @if ($selectedRole->name !== 'SUPER-ADMIN')
                                                    <button type="button" 
                                                            class="perm-btn-quick" 
                                                            @click.prevent="selectAllInGroup({{ json_encode($groupPermNames) }})" 
                                                            data-bs-toggle="tooltip"
                                                            data-bs-title="Centang seluruh izin pada kelompok modul {{ $group->display_name }}">
                                                        Semua
                                                    </button>
                                                    <button type="button" 
                                                            class="perm-btn-quick text-danger" 
                                                            @click.prevent="deselectAllInGroup({{ json_encode($groupPermNames) }})" 
                                                            data-bs-toggle="tooltip"
                                                            data-bs-title="Hapus semua centang izin pada kelompok modul {{ $group->display_name }}">
                                                        Batal
                                                    </button>
                                                @endif
                                            </div>
                                        </div>

                                        <!-- Items List Compact -->
                                        <div class="p-1-5">
                                            @foreach ($groupPerms as $perm)
                                                @php
                                                    $isSuperAdmin = ($selectedRole->name === 'SUPER-ADMIN');
                                                    $isTtdBlocked = ($selectedRole->name === 'USER' && str_starts_with($perm->name, 'signature.'));
                                                    $isDisabled = $isSuperAdmin || $isTtdBlocked;
                                                @endphp
                                                <div class="perm-item-row"
                                                     :class="{ 'is-checked': hasPerm('{{ $perm->name }}'), 'opacity-60': {{ $isDisabled ? 'true' : 'false' }} }"
                                                     style="{{ $isDisabled ? 'cursor: not-allowed;' : '' }}"
                                                     x-show="isItemVisible('{{ $perm->name }}', '{{ addslashes($perm->human_label ?? $perm->name) }}')"
                                                     @click="togglePerm('{{ $perm->name }}')"
                                                     wire:key="perm-item-{{ $perm->id }}">
                                                    <input type="checkbox"
                                                           class="form-check-input perm-check-input"
                                                           id="perm_check_{{ $perm->id }}"
                                                           :checked="hasPerm('{{ $perm->name }}')"
                                                           {{ $isDisabled ? 'disabled' : '' }}
                                                           @click.stop="togglePerm('{{ $perm->name }}')">

                                                    <div class="flex-grow-1 min-w-0">
                                                        <div class="d-flex align-items-center justify-content-between gap-1">
                                                            <span class="perm-label text-truncate" title="{{ $perm->human_label }}">
                                                                {{ $perm->human_label }}
                                                            </span>

                                                            @if ($perm->is_dangerous)
                                                                <span class="badge bg-danger-dim text-danger fs-9px px-1 py-0 rounded flex-shrink-0">
                                                                    Sensitif
                                                                </span>
                                                            @elseif ($isTtdBlocked)
                                                                <span class="badge bg-warning-dim text-warning fs-9px px-1 py-0 rounded flex-shrink-0">
                                                                    Dilarang
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <div class="perm-code text-truncate">
                                                            {{ $perm->name }}
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12 text-center py-4">
                                <em class="icon ni ni-search fs-32px text-muted mb-1 d-block"></em>
                                <h6 class="text-dark fs-14px">Tidak ada permission yang sesuai</h6>
                                <p class="text-muted fs-11px">Coba gunakan kata kunci pencarian yang lain.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- FLOATING STICKY SAVE BAR (ALWAYS VISIBLE & BEAUTIFUL) -->
                @if ($selectedRole->name !== 'SUPER-ADMIN')
                    <div class="perm-save-bar-floating" 
                         x-show="isDirty"
                         x-cloak
                         x-transition:enter="transition ease-out duration-300"
                         x-transition:enter-start="opacity-0 translate-y-6 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-200"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-6 scale-95">
                        <div class="d-flex align-items-center gap-2-5 flex-shrink-0">
                            <span class="save-bar-status-icon" aria-hidden="true">
                                <em class="icon ni ni-alert-circle"></em>
                            </span>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="save-bar-title">Ada perubahan izin belum disimpan</span>
                                <span class="badge rounded-pill save-bar-role-badge">
                                    Peran: <strong class="text-white ms-1">{{ $selectedRole->name }}</strong>
                                </span>
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-auto">
                            <button type="button" 
                                    class="btn btn-xs save-bar-btn-cancel rounded-pill px-3 py-1 fs-12px" 
                                    @click="discard()"
                                    title="Kembalikan ke konfigurasi awal">
                                <em class="icon ni ni-undo me-1"></em>
                                <span>Batalkan</span>
                            </button>

                            <button type="button"
                                    class="btn btn-xs btn-primary shadow-sm rounded-pill px-3-5 py-1 fs-12px fw-bold d-inline-flex align-items-center gap-1-5 save-bar-btn-save"
                                    @click="save()"
                                    :disabled="saving">
                                <span x-show="saving" class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                <em x-show="!saving" class="icon ni ni-save"></em>
                                <span>Simpan Konfigurasi</span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
    </div>
</div>
