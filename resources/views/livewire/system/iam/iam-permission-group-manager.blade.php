<div wire:init="loadDataInit">
    <div class="nk-content ">
        <div class="container-fluid">
            <div class="nk-content-inner">
                <div class="nk-content-body">
                    @if (!($isEmbedded ?? false))
                        <x-custom.table.executive-header
                            theme="emerald"
                            title="Kelompok Izin (Permission Groups)"
                            badge="IAM MODULE REGISTRY"
                            icon="ni-layers"
                            tooltip="Kelompokkan ratusan kode izin ke dalam kategori modul aplikasi agar lebih mudah dicari dan diatur pada matriks peran."
                            description="Atur pengelompokan permission per modul untuk mempermudah pengaturan hak akses.">
                            <x-slot:actions>
                                <x-custom.table.header-action-button
                                    href="{{ route('admin.iam.permissions.index') }}"
                                    wire:navigate
                                    icon="ni-arrow-left"
                                    label="Kembali ke Permissions"
                                    tooltip="Kembali ke halaman katalog izin utama" />
                            </x-slot:actions>
                        </x-custom.table.executive-header>
                    @endif

                    @if (! $readyToLoad)
                        <x-custom.shimmer.table :rows="6" :cols="4" />
                    @else
                    <div class="nk-block row g-gs">
                        <div class="col-lg-4">
                            <div class="card card-bordered rounded-4 shadow-sm">
                                <div class="card-inner">
                                    <h5 class="card-title mb-3">{{ $editId ? 'Edit Group' : 'Tambah Group Baru' }}</h5>
                                    <form wire:submit.prevent="save">
                                        <div class="form-group">
                                            <label class="form-label d-inline-flex align-items-center gap-1" for="name">
                                                <span>Key (Unik)</span>
                                                <x-custom.tooltip-hint text="Kode pengenal internal kelompok modul menggunakan huruf kecil dan garis bawah (contoh: user_management)." />
                                            </label>
                                            <div class="form-control-wrap">
                                                <input type="text" class="form-control font-monospace" id="name"
                                                    wire:model="name" placeholder="contoh: user_management">
                                            </div>
                                            @error('name')
                                                <span class="text-danger small">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label" for="display_name">Nama Tampilan</label>
                                            <div class="form-control-wrap">
                                                <input type="text" class="form-control" id="display_name"
                                                    wire:model="display_name" placeholder="contoh: User Management">
                                            </div>
                                            @error('display_name')
                                                <span class="text-danger small">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label d-inline-flex align-items-center gap-1" for="icon">
                                                <span>Icon Class (NioIcon)</span>
                                                <x-custom.tooltip-hint text="Nama kelas ikon NioIcon yang akan tampil di samping judul modul (contoh: ni ni-users atau ni ni-shield-check)." />
                                            </label>
                                            <div class="form-control-wrap">
                                                <input type="text" class="form-control font-monospace" id="icon"
                                                    wire:model="icon" placeholder="contoh: ni ni-users">
                                            </div>
                                            @error('icon')
                                                <span class="text-danger small">{{ $message }}</span>
                                            @enderror
                                        </div>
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
                                                    ['value' => 'info', 'label' => 'Info (Biru)'],
                                                    ['value' => 'secondary', 'label' => 'Secondary (Abu)'],
                                                ]" />
                                            @error('color')
                                                <span class="text-danger small">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="form-group mt-4 d-flex align-items-center gap-2">
                                            <button type="submit"
                                                class="btn btn-primary rounded-pill px-4"
                                                wire:loading.attr="disabled"
                                                wire:target="save"
                                                data-bs-toggle="tooltip"
                                                data-bs-title="Simpan data kelompok izin ke sistem">
                                                <span wire:loading.remove wire:target="save">
                                                    <em class="icon ni ni-save me-1"></em>{{ $editId ? 'Update Group' : 'Simpan Group' }}
                                                </span>
                                                <span wire:loading wire:target="save" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...
                                                </span>
                                            </button>
                                            @if ($editId)
                                                <button type="button" class="btn btn-outline-secondary rounded-pill px-3"
                                                    wire:click="$set('editId', null)"
                                                    wire:loading.attr="disabled"
                                                    wire:target="$set('editId', null)">
                                                    <span wire:loading.remove wire:target="$set('editId', null)">Batal</span>
                                                    <span wire:loading wire:target="$set('editId', null)" style="display: none;">...</span>
                                                </button>
                                            @endif
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-8">
                            <x-custom.table.card>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light small text-uppercase text-muted">
                                            <tr>
                                                <th class="ps-4">Icon</th>
                                                <th>Nama Group</th>
                                                <th>Key</th>
                                                <th class="text-center">Total Permissions</th>
                                                <th class="text-end pe-4">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($groups as $group)
                                                <tr wire:key="perm-group-{{ $group['id'] }}">
                                                    <td class="ps-4">
                                                        <em class="icon fs-4 text-{{ $group['color'] }} {{ $group['icon'] }}"></em>
                                                    </td>
                                                    <td class="fw-bold text-dark">{{ $group['display_name'] }}</td>
                                                    <td>
                                                        <code class="small text-primary px-2 py-0.5 border rounded">{{ $group['name'] }}</code>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge badge-soft-indigo rounded-pill px-2.5 py-1">{{ $group['permissions_count'] ?? 0 }} Izin</span>
                                                    </td>
                                                    <td class="text-end pe-4">
                                                        <div class="d-inline-flex align-items-center gap-1">
                                                            <button type="button"
                                                                class="btn btn-icon btn-xs btn-outline-primary rounded-circle"
                                                                wire:click="edit({{ $group['id'] }})"
                                                                wire:loading.attr="disabled"
                                                                wire:target="edit({{ $group['id'] }})"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Ubah nama tampilan, ikon, atau warna kelompok ini"
                                                                aria-label="Edit Group">
                                                                <span wire:loading.remove wire:target="edit({{ $group['id'] }})"><em class="icon ni ni-edit"></em></span>
                                                                <span wire:loading wire:target="edit({{ $group['id'] }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                            </button>
                                                            <button type="button"
                                                                class="btn btn-icon btn-xs btn-outline-danger rounded-circle"
                                                                @click.prevent="$confirmAction($wire, 'delete', {{ $group['id'] }}, 'Yakin ingin menghapus group ini?', true)"
                                                                wire:loading.attr="disabled"
                                                                wire:target="delete({{ $group['id'] }})"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Hapus kelompok modul ini (kode izin di dalamnya tidak ikut terhapus)"
                                                                aria-label="Hapus Group">
                                                                <span wire:loading.remove wire:target="delete({{ $group['id'] }})"><em class="icon ni ni-trash"></em></span>
                                                                <span wire:loading wire:target="delete({{ $group['id'] }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <x-custom.table.empty-state
                                                    colspan="5"
                                                    icon="ni-layers"
                                                    title="Belum ada permission group"
                                                    description="Tambahkan kelompok modul baru melalui formulir di sebelah kiri untuk merapikan daftar izin sistem." />
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </x-custom.table.card>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
