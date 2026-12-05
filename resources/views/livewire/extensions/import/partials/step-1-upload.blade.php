<div class="d-flex flex-column gap-3">
    <x-custom.import.dropzone
        wire-model="uploadedFiles"
        accept=".xlsx,.xlsm,.xls,.csv"
        :multiple="true"
        title="Seret & Lepaskan Berkas Excel / CSV di Sini, atau Pilih File"
        subtitle="Unggah 1–5 berkas spreadsheet (.xlsx, .xlsm, .xls, .csv). Semua berkas disimpan pada penyimpanan privat terproteksi."
        :badges="[
            ['label' => '.xlsx / .xlsm', 'icon' => 'ni-file-xls', 'color' => 'emerald'],
            ['label' => '.xls / .csv', 'icon' => 'ni-file-text', 'color' => 'cyan'],
            ['label' => 'Multi-file (1–5 berkas)', 'icon' => 'ni-layers', 'color' => 'indigo'],
            ['label' => 'Maks. 50 MB / berkas', 'icon' => 'ni-shield-check', 'color' => 'soft'],
        ]"
        max-size-label="Maksimal 50 MB per berkas"
        upload-stage-label="Tahap Transfer: Mengunggah berkas ke penyimpanan privat server"
    >
        <x-slot:actions>
            <div class="d-flex flex-wrap align-items-center justify-content-center gap-2">
                <button type="button"
                    wire:click="downloadDynamicTemplate"
                    wire:loading.attr="disabled"
                    wire:target="downloadDynamicTemplate"
                    class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                    <span wire:loading.remove wire:target="downloadDynamicTemplate">
                        <em class="icon ni ni-download me-1"></em>Unduh Template Dinamis (.xlsx)
                    </span>
                    <span style="display: none;" wire:loading wire:target="downloadDynamicTemplate">
                        <span class="spinner-border spinner-border-sm me-1"></span>Menyiapkan Template...
                    </span>
                </button>
            </div>
        </x-slot:actions>
    </x-custom.import.dropzone>

    @if ($files->isNotEmpty())
        <div class="import-surface-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="fw-bold mb-0 small text-uppercase text-muted">
                    <em class="icon ni ni-folder-check text-success me-1"></em>Berkas Terunggah ({{ $files->count() }})
                </h6>
                <button type="button"
                    wire:click="goToStep(2)"
                    wire:loading.attr="disabled"
                    wire:target="goToStep(2)"
                    class="btn btn-xs btn-primary rounded-pill px-3 fw-semibold">
                    <span wire:loading.remove wire:target="goToStep(2)">
                        Lanjut ke Struktur <em class="icon ni ni-arrow-right ms-1"></em>
                    </span>
                    <span wire:loading wire:target="goToStep(2)" style="display: none;">
                        <span class="spinner-border spinner-border-sm me-1"></span>Membuka...
                    </span>
                </button>
            </div>
            <div class="list-group list-group-flush">
                @foreach ($files as $file)
                    <div class="list-group-item d-flex align-items-center justify-content-between px-0 bg-transparent">
                        <div class="d-flex align-items-center gap-2.5">
                            <div class="iw-hero-icon" style="width: 36px; height: 36px; font-size: 1rem;">
                                <em class="icon ni ni-file-xls"></em>
                            </div>
                            <div>
                                <div class="fw-semibold small">{{ $file->original_name }}</div>
                                <div class="text-soft" style="font-size: 0.75rem;">
                                    {{ strtoupper($file->extension) }} · {{ number_format((int) $file->row_count) }} baris perkiraan
                                </div>
                            </div>
                        </div>
                        <button type="button"
                            wire:click="removeUploadedFile({{ $file->id }})"
                            wire:loading.attr="disabled"
                            wire:target="removeUploadedFile({{ $file->id }})"
                            class="btn btn-sm btn-outline-danger rounded-pill px-2.5"
                            title="Hapus berkas">
                            <span wire:loading.remove wire:target="removeUploadedFile({{ $file->id }})"><em class="icon ni ni-trash"></em></span>
                            <span style="display: none;" wire:loading wire:target="removeUploadedFile({{ $file->id }})"><span class="spinner-border spinner-border-sm"></span></span>
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
