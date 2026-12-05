<div class="container-fluid" wire:init="loadDataInit">
    <div class="nk-content-inner">
        <div class="nk-content-body">

            <x-custom.table.executive-header
                theme="cyan"
                title="Application Log Viewer"
                badge="Path-Confined · 256 KB Tail"
                icon="ni-file-text"
                tooltip="Pembaca catatan kejadian dan error teknis langsung dari folder storage/logs dengan penyensoran data rahasia otomatis."
                description="Penampil log aplikasi yang terkunci aman di storage/logs dengan tail streaming (maks 256 KB) dan redaksi kredensial otomatis.">
                <x-slot:actions>
                    <x-custom.table.header-action-button
                        wire-click="refreshTail"
                        loading-label="Memuat..."
                        variant="primary"
                        icon="ni-reload"
                        label="Refresh Log"
                        tooltip="Muat ulang baris log terbaru dari berkas yang dipilih" />
                    <x-custom.table.header-action-button
                        href="{{ route('admin.system.overview') }}"
                        wire:navigate
                        variant="ghost"
                        icon="ni-arrow-left"
                        label="System Overview"
                        tooltip="Kembali ke ringkasan utama System Management Center" />
                </x-slot:actions>
            </x-custom.table.executive-header>

            <x-custom.table.card :ready="$readyToLoad" :shimmer-rows="6" :shimmer-cols="4"
                loading-target="refreshTail, selectedFile, tailLines, levelFilter, keyword">

                <div class="card-inner border-bottom py-3">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label fs-12px fw-bold text-uppercase text-muted mb-1 d-inline-flex align-items-center gap-1">
                                <span>Berkas Log (.log)</span>
                                <x-custom.tooltip-hint text="Pilih berkas catatan harian aplikasi di dalam folder storage/logs (dikunci aman agar tidak dapat mengakses berkas di luar folder log)." />
                            </label>
                            <x-custom.forms.select2
                                model="selectedFile"
                                label="Berkas Log"
                                :data="$fileOptions"
                                placeholder="Pilih berkas log..."
                                :allow-clear="false"
                                :is-live="true" />
                        </div>

                        <div class="col-md-2 col-sm-6">
                            <label class="form-label fs-12px fw-bold text-uppercase text-muted mb-1 d-inline-flex align-items-center gap-1">
                                <span>Level</span>
                                <x-custom.tooltip-hint text="Saring tingkat keparahan catatan: ERROR/CRITICAL untuk gangguan serius, WARNING untuk peringatan, dan INFO/DEBUG untuk catatan aktivitas biasa." />
                            </label>
                            <x-custom.forms.select2
                                model="levelFilter"
                                label="Level Log"
                                :data="[
                                    ['value' => 'ALL', 'label' => 'Semua Level'],
                                    ['value' => 'ERROR', 'label' => 'ERROR'],
                                    ['value' => 'CRITICAL', 'label' => 'CRITICAL'],
                                    ['value' => 'WARNING', 'label' => 'WARNING'],
                                    ['value' => 'INFO', 'label' => 'INFO'],
                                    ['value' => 'DEBUG', 'label' => 'DEBUG'],
                                ]"
                                :allow-clear="false"
                                :is-live="true" />
                        </div>

                        <div class="col-md-2 col-sm-6">
                            <label class="form-label fs-12px fw-bold text-uppercase text-muted mb-1 d-inline-flex align-items-center gap-1">
                                <span>Baris Tail</span>
                                <x-custom.tooltip-hint text="Jumlah baris paling akhir yang ditampilkan dari berkas log (dibatasi maksimal 256 KB terakhir agar halaman tetap cepat)." />
                            </label>
                            <x-custom.forms.select2
                                model="tailLines"
                                label="Jumlah Baris"
                                :data="[
                                    ['value' => '50', 'label' => '50 Baris'],
                                    ['value' => '100', 'label' => '100 Baris'],
                                    ['value' => '250', 'label' => '250 Baris'],
                                    ['value' => '500', 'label' => '500 Baris'],
                                    ['value' => '1000', 'label' => '1000 Baris'],
                                ]"
                                :allow-clear="false"
                                :is-live="true" />
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fs-12px fw-bold text-uppercase text-muted mb-1">Filter Kata Kunci</label>
                            <div class="form-control-wrap position-relative">
                                <input type="text"
                                    wire:model.live.debounce.350ms="keyword"
                                    class="form-control"
                                    placeholder="Cari pesan error, correlation_id, dll...">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-inner py-2 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="font-monospace fs-12px fw-bold text-dark">
                            storage/logs/{{ $selectedFile }}
                        </span>
                        <x-custom.badge.live-status status="info" label="Credential Masking Active" size="xs" />
                        <x-custom.tooltip-hint text="Kata sandi, kunci rahasia, dan token otorisasi disensor otomatis menjadi [REDACTED] sebelum ditampilkan di layar." />
                        @if ($isTruncated)
                            <x-custom.badge.live-status status="warning" label="Tail 256 KB Terakhir" size="xs" />
                        @endif
                    </div>
                    <span class="fs-12px text-muted">
                        Ukuran file: <strong>{{ number_format($totalBytes / 1024, 1) }} KB</strong>
                    </span>
                </div>

                @if ($errorMessage !== '')
                    <div class="card-inner">
                        <div class="alert alert-warning mb-0">
                            <em class="icon ni ni-alert-circle me-1"></em>{{ $errorMessage }}
                        </div>
                    </div>
                @else
                    <div class="bg-black p-4 position-relative rounded-bottom" style="min-height: 420px; max-height: 70vh; overflow: auto;">
                        <pre class="text-success mb-0 font-monospace" style="white-space: pre-wrap; font-size: 12.5px; line-height: 1.6;"
                            wire:loading.class="opacity-50" wire:target="refreshTail, selectedFile, tailLines, levelFilter, keyword">{{ $logContent !== '' ? $logContent : '> Tidak ada entri log yang cocok atau berkas masih kosong.' }}</pre>
                    </div>
                @endif
            </x-custom.table.card>

        </div>
    </div>
</div>
