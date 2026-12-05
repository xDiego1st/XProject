@props(['model', 'label' => 'Berkas'])

@php
    $value = data_get($this, $model);
    $id = str_replace(['.', '[', ']'], '_', $model);
    $isUploadedFile = $value instanceof \Illuminate\Http\UploadedFile;
    $fileName = $isUploadedFile ? $value->getClientOriginalName() : (is_string($value) ? basename($value) : null);
@endphp

<div class="custom-file-upload-wrap position-relative"
    x-data="{
        uploading: false,
        progress: 0,
        isDragging: false,
        fileName: {{ json_encode($fileName) }}
    }"
    x-on:livewire-upload-start="uploading = true"
    x-on:livewire-upload-finish="uploading = false; progress = 0"
    x-on:livewire-upload-error="uploading = false"
    x-on:livewire-upload-progress="progress = $event.detail.progress">

    <!-- Hidden native file input -->
    <input wire:model="{{ $model }}"
        type="file"
        accept=".pdf,.jpg,.jpeg,.png,.webp"
        class="d-none"
        id="upload_{{ $id }}"
        x-ref="fileInput_{{ $id }}"
        x-on:change="fileName = ($event.target.files && $event.target.files[0]) ? $event.target.files[0].name : fileName">

    @if (!empty($value))
        <!-- File Selected / Uploaded Preview Card -->
        <div class="bk-file-item-card d-flex align-items-center justify-content-between p-3 rounded-3 border bg-white shadow-2xs">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                    style="width: 38px; height: 38px; background: #e0f2fe; color: #0284c7;">
                    <i class="fas fa-file-alt fs-6"></i>
                </div>
                <div class="min-w-0">
                    <div class="fw-bold text-dark text-truncate" style="font-size: 13px;" title="{{ $fileName }}">
                        {{ $fileName ?: 'Berkas Telah Diunggah' }}
                    </div>
                    <small class="text-success d-flex align-items-center gap-1" style="font-size: 11px;">
                        <i class="fas fa-check-circle"></i> Berkas siap dikirim
                    </small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <button type="button"
                    class="btn btn-sm btn-light border px-3 py-1 rounded-pill"
                    style="font-size: 11.5px; font-weight: 600;"
                    @click="$refs.fileInput_{{ $id }}.click()">
                    <i class="fas fa-sync-alt me-1 text-muted"></i> Ganti
                </button>
            </div>
        </div>
    @else
        <!-- Modern Dropzone Card -->
        <div class="bk-multi-dropzone text-center p-3 rounded-3 position-relative cursor-pointer"
            :class="{ 'dragover': isDragging }"
            @dragover.prevent="isDragging = true"
            @dragleave.prevent="isDragging = false"
            @drop.prevent="isDragging = false; $refs.fileInput_{{ $id }}.files = $event.dataTransfer.files; $refs.fileInput_{{ $id }}.dispatchEvent(new Event('change'))"
            @click="$refs.fileInput_{{ $id }}.click()"
            style="border: 2px dashed #cbd5e1; background: #f8fafc; border-radius: 12px; transition: all 0.2s ease;">

            <div class="d-flex flex-column align-items-center justify-content-center py-1">
                <div class="rounded-circle d-flex align-items-center justify-content-center mb-2"
                    style="width: 42px; height: 42px; background: #e0f2fe; color: #0284c7;">
                    <i class="fas fa-upload fs-5"></i>
                </div>
                <div class="fw-bold text-dark mb-1" style="font-size: 13px;">
                    Pilih Berkas atau Seret ke Sini
                </div>
                <p class="text-muted mb-2" style="font-size: 11.5px; max-width: 360px;">
                    Mendukung format JPG, PNG, WEBP, atau PDF (Maks. 5 MB).
                </p>
                <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill shadow-xs"
                    style="background: #ffffff; border: 1.5px solid #cbd5e1; font-size: 11.5px; font-weight: 600; color: #334155;">
                    <i class="fas fa-folder-open text-primary"></i>
                    <span>Cari Berkas...</span>
                </div>
            </div>
        </div>
    @endif

    <!-- Upload Progress Indicator -->
    <div x-show="uploading" class="mt-2" style="display: none;">
        <div class="d-flex align-items-center justify-content-between mb-1" style="font-size: 11px; font-weight: 600; color: #0284c7;">
            <span><i class="fas fa-spinner fa-spin me-1"></i> Sedang mengunggah...</span>
            <span x-text="progress + '%'"></span>
        </div>
        <div class="progress" style="height: 6px; border-radius: 4px;">
            <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                role="progressbar"
                :style="'width: ' + progress + '%'"></div>
        </div>
    </div>
</div>
