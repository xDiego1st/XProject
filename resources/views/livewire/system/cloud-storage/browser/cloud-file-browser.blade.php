<div class="container-fluid" wire:init="loadDataInit">
    <div class="nk-content-inner">
        <div class="nk-content-body">
            <x-custom.table.executive-header
                theme="sky"
                status-label="Sandboxed Explorer"
                title="Cloud File Browser"
                badge="Root-Folder Confined"
                icon="ni-folder-list"
                tooltip="Penjelajah isi folder penyimpanan awan secara aman di dalam batas Root Folder. Pilih koneksi penyimpanan untuk menelusuri direktori dan membuka tautan berkas (Presigned URL / Web Link)."
                description="Telusuri struktur direktori dan berkas pada koneksi penyimpanan awan aktif secara aman.">
                <x-slot:actions>
                    <x-custom.table.header-action-button
                        href="{{ route('admin.system.storage.providers.index') }}"
                        wire:navigate
                        variant="ghost"
                        icon="ni-cloud"
                        label="Connections"
                        tooltip="Kelola daftar koneksi penyedia penyimpanan awan"
                        data-bs-title="Kelola daftar koneksi penyedia penyimpanan awan" />
                </x-slot:actions>
            </x-custom.table.executive-header>

            @if (session()->has('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            @if (! $readyToLoad)
                <x-custom.shimmer.table :rows="6" :cols="5" />
            @else
            <div class="nk-block">
                <div class="card card-bordered card-stretch">
                    <div class="card-inner-group">
                        <div class="card-inner border-bottom py-3">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                                <nav aria-label="breadcrumb">
                                    <ol class="breadcrumb breadcrumb-arrow mb-0">
                                        @foreach ($breadcrumbs as $crumb)
                                            @if ($loop->last)
                                                <li class="breadcrumb-item active" aria-current="page">{{ $crumb['name'] }}</li>
                                            @else
                                                <li class="breadcrumb-item">
                                                    <a href="#" wire:click.prevent="loadDirectory({{ json_encode($crumb['id']) }}, {{ json_encode($crumb['name']) }})">{{ $crumb['name'] }}</a>
                                                </li>
                                            @endif
                                        @endforeach
                                    </ol>
                                </nav>

                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="fs-12px fw-semibold text-soft d-inline-flex align-items-center gap-1">
                                        <em class="icon ni ni-cloud text-primary"></em>
                                        <span>Koneksi Aktif:</span>
                                        <x-custom.tooltip-hint text="Pilih penyedia penyimpanan awan (S3/GCS Bucket, Google Drive, atau Disk Privat) yang ingin ditelusuri isi foldernya." />
                                    </span>
                                    <div style="min-width: min(260px, 100%); max-width: 100%; flex: 1 1 240px;">
                                        @php
                                            $connectionOptions = collect($connections)->map(fn ($conn) => [
                                                'value' => (string) $conn->id,
                                                'label' => $conn->name . ' (' . $conn->driver_label . ')',
                                            ])->values()->all();
                                        @endphp
                                        <x-custom.forms.select2
                                            model="connectionId"
                                            label="Koneksi Penyimpanan"
                                            placeholder="Pilih Koneksi Penyimpanan"
                                            :allow-clear="true"
                                            :is-live="true"
                                            :data="$connectionOptions" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="p-0 card-inner table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="user-table-head text-muted small text-uppercase">
                                    <tr>
                                        <th class="ps-4">Name</th>
                                        <th>Size</th>
                                        <th>Last Modified</th>
                                        <th class="text-end pe-4">
                                            <span class="d-inline-flex align-items-center gap-1">
                                                <span>Actions</span>
                                                <x-custom.tooltip-hint text="Membuka berkas melalui tautan aman penyedia cloud atau tautan sementara berbatas waktu (Presigned URL)." />
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if (empty($connectionId))
                                        <x-custom.table.empty-state
                                            colspan="4"
                                            icon="ni-cloud"
                                            title="Silakan pilih koneksi penyimpanan aktif di atas."
                                            description="Pilih salah satu koneksi cloud storage untuk menelusuri berkas dan direktori." />
                                    @elseif (count($files) === 0)
                                        <x-custom.table.empty-state
                                            colspan="4"
                                            icon="ni-folder"
                                            title="Direktori kosong."
                                            description="Belum ada berkas atau sub-direktori pada lokasi ini." />
                                    @else
                                        @foreach ($files as $file)
                                            @php
                                                $isFolder = ! empty($file['is_folder']) || (($file['mimeType'] ?? '') === 'application/vnd.google-apps.folder');
                                            @endphp
                                            <tr wire:key="file-{{ md5((string) ($file['id'] ?? $file['name'])) }}">
                                                <td class="ps-4">
                                                    <div class="user-card" @if ($isFolder) wire:click="loadDirectory({{ json_encode((string) $file['id']) }}, {{ json_encode((string) $file['name']) }})" style="cursor: pointer;" @endif>
                                                        <div class="user-avatar bg-transparent sm">
                                                            @if ($isFolder)
                                                                <em class="icon ni ni-folder-fill text-warning fs-4"></em>
                                                            @else
                                                                <em class="icon ni ni-file-docs text-primary fs-4"></em>
                                                            @endif
                                                        </div>
                                                        <div class="user-info ms-2">
                                                            <span class="tb-lead @if ($isFolder) text-primary @endif">{{ $file['name'] }}</span>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span>{{ ! empty($file['size']) ? number_format((float) $file['size'] / 1024, 2).' KB' : '-' }}</span>
                                                </td>
                                                <td>
                                                    <span>{{ ! empty($file['modifiedTime']) ? \Carbon\Carbon::parse($file['modifiedTime'])->format('d M Y H:i') : '-' }}</span>
                                                </td>
                                                <td class="text-end pe-4">
                                                    @if (! $isFolder && ! empty($file['webViewLink']))
                                                        <a href="{{ $file['webViewLink'] }}" target="_blank" rel="noopener noreferrer"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-title="Buka berkas melalui tautan pratinjau aman / Presigned URL"
                                                            class="btn btn-xs btn-outline-primary rounded-pill px-2.5 fw-semibold">
                                                            <em class="icon ni ni-eye me-1"></em>View
                                                        </a>
                                                    @else
                                                        <span class="text-soft fs-12px">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
