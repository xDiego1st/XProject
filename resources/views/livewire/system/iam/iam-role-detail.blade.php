<div wire:init="loadDataInit">
    <div class="nk-content ">
        <div class="container-fluid">
            <div class="nk-content-inner">
                <div class="nk-content-body">
                    @php
                        $isSystemRole = (bool) $role->is_system;
                    @endphp

                    <x-custom.table.executive-header
                        theme="emerald"
                        title="Role: {{ $display_name }}"
                        badge="IAM ROLE DETAIL"
                        icon="ni-shield-check"
                        tooltip="Kelola hak akses modul, lihat daftar akun yang memegang peran ini, dan atur tingkat wewenang (Level 1–100)."
                        description="Konfigurasi izin akses modul, daftar anggota aktif, dan parameter hirarki wewenang peran.">
                        <x-slot:badges>
                            <span class="badge exec-hero-pill"
                                data-bs-toggle="tooltip"
                                data-bs-placement="bottom"
                                data-bs-title="Tingkat hirarki wewenang role ini pada skala 1 sampai 100">
                                <em class="icon ni ni-layers"></em>
                                <span>Level: {{ $level }}</span>
                            </span>
                            <x-custom.badge.live-status
                                theme="light"
                                :status="$isSystemRole ? 'rose' : 'emerald'"
                                :pulse="false"
                                :label="$isSystemRole ? 'System Role: Ya' : 'System Role: Tidak'"
                                data-bs-toggle="tooltip"
                                data-bs-placement="bottom"
                                data-bs-title="{{ $isSystemRole ? 'Peran inti sistem yang dilindungi dari penghapusan' : 'Peran kustom yang dapat disesuaikan' }}" />
                        </x-slot:badges>

                        <x-slot:actions>
                            <x-custom.table.header-action-button
                                href="/system/iam/roles"
                                wire:navigate
                                icon="ni-arrow-left"
                                label="Kembali"
                                tooltip="Kembali ke daftar seluruh role sistem" />
                        </x-slot:actions>
                    </x-custom.table.executive-header>

                    @if (! $readyToLoad)
                        <x-custom.shimmer.table :rows="7" :cols="4" />
                    @else
                    <div class="nk-block">
                        <x-custom.tabs.scrollable-nav id="iamRoleDetailTabs" card-class="mb-3">
                            <x-custom.tabs.tab-pill
                                :active="$activeTab === 'permissions'"
                                icon="ni-shield-check"
                                title="Permissions"
                                theme="emerald"
                                data-bs-toggle="tooltip"
                                data-bs-placement="bottom"
                                data-bs-title="Centang daftar fitur yang boleh diakses oleh pengguna dengan role ini"
                                wire:click="switchTab('permissions')"
                                wireTarget="switchTab('permissions')" />
                            <x-custom.tabs.tab-pill
                                :active="$activeTab === 'users'"
                                icon="ni-users"
                                icon-color="text-info"
                                title="Users"
                                :count="$role->users->count()"
                                theme="cyan"
                                data-bs-toggle="tooltip"
                                data-bs-placement="bottom"
                                data-bs-title="Lihat daftar akun pengguna yang saat ini ditugaskan pada role ini"
                                wire:click="switchTab('users')"
                                wireTarget="switchTab('users')" />
                            <x-custom.tabs.tab-pill
                                :active="$activeTab === 'settings'"
                                icon="ni-setting"
                                icon-color="text-purple"
                                title="Pengaturan Role"
                                theme="purple"
                                data-bs-toggle="tooltip"
                                data-bs-placement="bottom"
                                data-bs-title="Ubah nama tampilan, level hirarki wewenang, warna label, dan deskripsi role"
                                wire:click="switchTab('settings')"
                                wireTarget="switchTab('settings')" />
                        </x-custom.tabs.scrollable-nav>

                        <div class="card card-bordered rounded-4 shadow-sm">

                            <div class="card-inner">
                                @if ((strtoupper((string) $role->name) === 'SUPER-ADMIN' || (int) $level >= 100) && ! app(\App\Platform\Iam\SudoModeService::class)->isActive())
                                    <div class="alert alert-warning mb-4 rounded-3">
                                        <div class="fw-bold mb-1 d-flex align-items-center gap-1">
                                            <em class="icon ni ni-shield-alert me-1"></em>
                                            <span>Verifikasi Sudo Mode Diperlukan</span>
                                            <x-custom.tooltip-hint text="Sudo Mode adalah konfirmasi kata sandi ulang untuk melindungi perubahan pada peran tertinggi (SUPER-ADMIN / Level 100) agar aman jika layar ditinggalkan." />
                                        </div>
                                        <p class="small mb-2">Memodifikasi role <strong>{{ $role->name }}</strong> atau level &ge; 100 memerlukan konfirmasi kata sandi aktif Anda (berlaku 10 menit).</p>
                                        <div class="row g-2 align-items-center">
                                            <div class="col-md-5">
                                                <input type="password" wire:model="sudoPassword" class="form-control form-control-sm" placeholder="Masukkan kata sandi Anda..." autocomplete="current-password">
                                            </div>
                                        </div>
                                        @error('sudoPassword')
                                            <span class="text-danger small d-block mt-1">{{ $message }}</span>
                                        @enderror
                                    </div>
                                @endif
                                @if ($activeTab == 'permissions')
                                    <div class="row g-4 mb-4">
                                        <div class="col-12">
                                            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center p-4 rounded-3 border shadow-sm">
                                                <div>
                                                    <h4 class="title text-dark mb-1">Hak Akses Role (Permissions)</h4>
                                                    <p class="text-muted mb-0 fs-14px">Pilih permission yang berhak diakses oleh role <strong>{{ $display_name }}</strong>. Aktifkan checkbox untuk memberikan akses.</p>
                                                </div>
                                                <div class="mt-3 mt-sm-0">
                                                    <button type="button"
                                                        class="btn btn-primary rounded-pill px-4 d-inline-flex align-items-center gap-2"
                                                        wire:click="updateRole"
                                                        wire:loading.attr="disabled"
                                                        wire:target="updateRole"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-title="Simpan daftar hak akses yang dicentang untuk role {{ $display_name }}">
                                                        <span wire:loading.remove wire:target="updateRole">
                                                            <em class="icon ni ni-save me-1"></em><span>Simpan Perubahan</span>
                                                        </span>
                                                        <span wire:loading wire:target="updateRole" style="display: none;">
                                                            <span class="spinner-border spinner-border-sm me-1"></span><span>Menyimpan...</span>
                                                        </span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        @foreach ($groupedPermissions as $groupName => $perms)
                                            <div class="col-md-6 col-xl-4">
                                                <div class="perm-group-card">
                                                    <div class="perm-group-header">
                                                        <h6 class="perm-group-title">
                                                            <em class="icon ni ni-shield-check"></em>
                                                            {{ $groupName }}
                                                        </h6>
                                                        <div class="group-switch-wrapper">
                                                            <div class="custom-control custom-switch custom-control-sm"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Centang atau batalkan semua izin pada grup {{ $groupName }}">
                                                                <input type="checkbox" class="custom-control-input"
                                                                    id="group-{{ Str::slug($groupName) }}"
                                                                    wire:click="togglePermissionGroup('{{ $groupName }}')">
                                                                <label class="custom-control-label"
                                                                    for="group-{{ Str::slug($groupName) }}"></label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="perm-group-body">
                                                        <div class="d-flex flex-column">
                                                            @foreach ($perms as $p)
                                                                <label
                                                                    class="perm-item {{ in_array($p['name'], $selectedPermissions) ? 'checked' : '' }}"
                                                                    wire:key="perm-{{ $p['id'] }}">
                                                                    <input type="checkbox"
                                                                        wire:model.live="selectedPermissions"
                                                                        value="{{ $p['name'] }}">
                                                                    <div class="perm-checkbox"></div>
                                                                    <span
                                                                        class="perm-label">{{ Str::headline(str_replace(['_', '-'], ' ', $p['name'])) }}</span>
                                                                </label>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    <div class="mt-4 text-center">
                                        <button type="button"
                                            class="btn btn-primary btn-lg rounded-pill d-inline-flex align-items-center gap-2 px-5"
                                            wire:click="updateRole"
                                            wire:loading.attr="disabled"
                                            wire:target="updateRole">
                                            <span wire:loading.remove wire:target="updateRole">
                                                <em class="icon ni ni-check-circle-cut me-1"></em><span>Simpan Semua Perubahan</span>
                                            </span>
                                            <span wire:loading wire:target="updateRole" style="display: none;">
                                                <span class="spinner-border spinner-border-sm me-1"></span><span>Menyimpan...</span>
                                            </span>
                                        </button>
                                    </div>
                                @elseif($activeTab == 'users')
                                    <h5 class="title mb-3">Daftar Pengguna</h5>
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="table-light small text-uppercase text-muted">
                                                <tr>
                                                    <th>Nama</th>
                                                    <th>Email</th>
                                                    <th>Bergabung</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($role->users as $user)
                                                    <tr wire:key="role-user-{{ $user->id }}">
                                                        <td class="fw-semibold text-dark">{{ $user->name }}</td>
                                                        <td>{{ $user->email }}</td>
                                                        <td>{{ $user->created_at->format('d M Y') }}</td>
                                                    </tr>
                                                @empty
                                                    <x-custom.table.empty-state
                                                        colspan="3"
                                                        icon="ni-users"
                                                        title="Belum ada pengguna di role ini"
                                                        description="Saat ini belum ada akun pengguna yang ditugaskan ke peran {{ $display_name }}." />
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                @elseif($activeTab == 'settings')
                                    <h5 class="title mb-3">Pengaturan Role</h5>
                                    <div class="row g-4">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label class="form-label" for="display_name">Nama Tampilan</label>
                                                <div class="form-control-wrap">
                                                    <input type="text" class="form-control" id="display_name"
                                                        wire:model="display_name">
                                                </div>
                                                @error('display_name')
                                                    <span class="text-danger small">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label class="form-label d-inline-flex align-items-center gap-1" for="level">
                                                    <span>Level Role (1-100)</span>
                                                    <x-custom.tooltip-hint text="Role Hierarchy Level: angka 1 adalah level paling dasar (pengguna umum) dan 100 adalah level tertinggi (SUPER-ADMIN). Menentukan siapa yang boleh mengelola akun siapa." />
                                                </label>
                                                <div class="form-control-wrap">
                                                    <input type="number" class="form-control" id="level"
                                                        wire:model="level" min="1" max="100">
                                                </div>
                                                @error('level')
                                                    <span class="text-danger small">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label class="form-label" for="color">Warna Badge</label>
                                                <x-custom.forms.select2
                                                    model="color"
                                                    label="Warna Badge"
                                                    placeholder="Pilih Warna Badge..."
                                                    :required="true"
                                                    :allow-clear="false"
                                                    :data="[
                                                        ['value' => 'primary', 'label' => 'Primary (Ungu)'],
                                                        ['value' => 'success', 'label' => 'Success (Hijau)'],
                                                        ['value' => 'warning', 'label' => 'Warning (Kuning)'],
                                                        ['value' => 'danger', 'label' => 'Danger (Merah)'],
                                                        ['value' => 'info', 'label' => 'Info (Biru Muda)'],
                                                        ['value' => 'secondary', 'label' => 'Secondary (Abu-abu)'],
                                                        ['value' => 'dark', 'label' => 'Dark (Hitam)'],
                                                    ]" />
                                                @error('color')
                                                    <span class="text-danger small">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-lg-12">
                                            <div class="form-group">
                                                <label class="form-label" for="description">Deskripsi Role</label>
                                                <div class="form-control-wrap">
                                                    <textarea class="form-control" id="description" wire:model="description" rows="3"></textarea>
                                                </div>
                                                @error('description')
                                                    <span class="text-danger small">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <button type="button"
                                                class="btn btn-primary rounded-pill px-4"
                                                wire:click="updateRole"
                                                wire:loading.attr="disabled"
                                                wire:target="updateRole"
                                                data-bs-toggle="tooltip"
                                                data-bs-title="Simpan perubahan nama, level, dan warna role">
                                                <span wire:loading.remove wire:target="updateRole">
                                                    <em class="icon ni ni-save me-1"></em>Simpan Pengaturan
                                                </span>
                                                <span wire:loading wire:target="updateRole" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...
                                                </span>
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
