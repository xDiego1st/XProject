@props([
    'wireModel' => 'uploadedFiles',
    'accept' => '.xlsx,.xlsm,.xls,.csv',
    'multiple' => true,
    'title' => 'Seret & Lepaskan Berkas di Sini, atau Pilih File',
    'subtitle' => 'Unggah berkas spreadsheet Anda untuk dianalisis struktur sheet, header, dan pemetaan kolomnya secara otomatis.',
    'icon' => 'ni-upload-cloud',
    'badges' => [
        ['label' => '.xlsx / .xlsm', 'icon' => 'ni-file-xls', 'color' => 'emerald'],
        ['label' => '.xls / .csv', 'icon' => 'ni-file-text', 'color' => 'cyan'],
        ['label' => 'Maks. 50 MB / berkas', 'icon' => 'ni-shield-check', 'color' => 'indigo'],
    ],
    'maxSizeLabel' => 'Maksimal 50 MB per berkas (hingga 5 berkas)',
    'uploadStageLabel' => 'Tahap Transfer: Mengirim berkas ke penyimpanan privat server',
    'errorField' => null,
    'inputId' => null,
])

@php
    $resolvedErrorField = $errorField ?: $wireModel;
    $resolvedInputId = $inputId ?: 'iw-input-' . str_replace(['.', '[', ']'], '-', $wireModel) . '-' . substr(md5((string) $title), 0, 6);
@endphp

<div
    x-data="importWizardDropzone()"
    x-on:livewire-upload-start="onUploadStart()"
    x-on:livewire-upload-progress="onUploadProgress($event)"
    x-on:livewire-upload-finish="onUploadFinish()"
    x-on:livewire-upload-error="onUploadError()"
    @dragover.prevent="isDragging = true"
    @dragleave.prevent="isDragging = false"
    @drop.prevent="handleDrop($event)"
    :class="{ 'is-dragging': isDragging }"
    {{ $attributes->merge(['class' => 'iw-dropzone p-4 p-md-5 text-center w-100 d-block']) }}
>
    <div class="w-100" x-show="!isUploading" wire:loading.remove wire:target="{{ $wireModel }}">
        <div class="iw-dropzone-icon mb-3">
            <em class="icon ni {{ $icon }}"></em>
        </div>

        <h6 class="fw-bold mb-1 fs-15px">{{ $title }}</h6>

        @if (! empty($subtitle))
            <p class="text-soft small mb-3 mx-auto" style="max-width: 560px;">
                {{ $subtitle }}
            </p>
        @endif

        @if (! empty($badges))
            <div class="d-flex flex-wrap align-items-center justify-content-center gap-2 mb-3">
                @foreach ($badges as $b)
                    @php
                        $chipColor = in_array($b['color'] ?? 'soft', ['soft', 'indigo', 'emerald', 'cyan', 'amber', 'rose'], true)
                            ? ($b['color'] ?? 'soft')
                            : 'soft';
                    @endphp
                    <span class="badge iw-chip-{{ $chipColor }} rounded-pill px-2.5 py-1 fs-11px d-inline-flex align-items-center gap-1">
                        @if (! empty($b['icon']))
                            <em class="icon ni {{ $b['icon'] }}"></em>
                        @endif
                        <span>{{ $b['label'] ?? '' }}</span>
                    </span>
                @endforeach
            </div>
        @endif

        <div class="d-inline-block w-100" style="max-width: 440px;">
            <input
                id="{{ $resolvedInputId }}"
                x-ref="fileInput"
                type="file"
                wire:model="{{ $wireModel }}"
                @if ($multiple) multiple @endif
                @if (! empty($accept)) accept="{{ $accept }}" @endif
                @change="handleFiles($event.target.files)"
                class="form-control form-control-sm shadow-sm"
            >
        </div>

        @error($resolvedErrorField)
            <div class="text-danger fs-12px fw-semibold mt-2">
                <em class="icon ni ni-alert-circle me-1"></em>{{ $message }}
            </div>
        @enderror
        @error($resolvedErrorField . '.*')
            <div class="text-danger fs-12px fw-semibold mt-2">
                <em class="icon ni ni-alert-circle me-1"></em>{{ $message }}
            </div>
        @enderror

        <template x-if="selectedFiles.length > 0">
            <div class="mt-3 d-flex flex-wrap justify-content-center gap-2">
                <template x-for="(f, idx) in selectedFiles" :key="idx">
                    <span class="badge iw-chip-indigo rounded-pill px-3 py-1.5 fs-11px d-inline-flex align-items-center gap-1.5">
                        <em class="icon ni ni-file-check"></em>
                        <span x-text="f.name"></span>
                        <span class="opacity-75" x-text="'(' + f.sizeLabel + ')'"></span>
                    </span>
                </template>
            </div>
        </template>

        @isset($actions)
            <div class="mt-4">
                {{ $actions }}
            </div>
        @endisset
    </div>

    <template x-if="isUploading">
        <div class="iw-scanner-box text-start shadow-sm my-2">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="iw-scanner-doc">
                        <em class="icon ni ni-upload-cloud"></em>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0 text-primary fs-14px">Mengunggah Berkas ke Server...</h6>
                        <div class="text-soft fs-12px mt-0.5"
                            x-text="typeof selectedFileNamesLabel === 'function' ? selectedFileNamesLabel() : 'Mengirim data berkas ke penyimpanan server...'">
                        </div>
                    </div>
                </div>
                <div class="text-end">
                    <span class="badge bg-primary rounded-pill font-monospace fs-12px px-3 py-1 shadow-sm" x-text="uploadProgress + '%'"></span>
                </div>
            </div>

            <div class="iw-shimmer-bar my-3" style="height: 9px;">
                <div class="iw-shimmer-fill" :style="'width: ' + uploadProgress + '%'"></div>
            </div>

            <div class="d-flex align-items-center justify-content-between text-soft fs-11px pt-1 flex-wrap gap-2">
                <div class="d-flex align-items-center gap-1.5">
                    <span class="spinner-grow text-primary" style="width: 8px; height: 8px;"></span>
                    <span>{{ $uploadStageLabel }}</span>
                </div>
                @if (! empty($maxSizeLabel))
                    <span>{{ $maxSizeLabel }}</span>
                @endif
            </div>
        </div>
    </template>

    @isset($scanner)
        {{ $scanner }}
    @endisset
</div>
