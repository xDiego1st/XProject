@props([
    'fields' => [],
    'fieldDetails' => [],
    'formdata' => [],
    'ids' => null,
    'lockedHide' => [],
    'lockedDisable' => [],
    'showSubmit' => true,
])

@php
    $errors = (isset($errors) && $errors instanceof \Illuminate\Support\ViewErrorBag)
        ? $errors
        : new \Illuminate\Support\ViewErrorBag();
@endphp

<form class="is-alter" data-csp-prevent-submit>
    @csrf

    @if ($errors->any())
        @php
            $groupedErrors = [];
            foreach ($errors->messages() as $field => $messages) {
                $parts = explode('.', $field);
                $section = 'Umum';
                $fieldName = $field;

                if (count($parts) >= 3 && strtolower($parts[0]) === 'formdata') {
                    $section = ucwords(str_replace('_', ' ', $parts[1]));
                    $fieldName = ucwords(str_replace('_', ' ', $parts[2]));
                } elseif (count($parts) >= 2) {
                    $section = ucwords(str_replace('_', ' ', $parts[0]));
                    $fieldName = ucwords(str_replace('_', ' ', $parts[1]));
                }

                foreach ($messages as $msg) {
                    // Clean default Laravel messages
                    $cleanMsg = str_ireplace($field, $fieldName, $msg);
                    $cleanMsg = str_ireplace(['formdata.', 'formdata '], '', $cleanMsg);
                    // Hapus awalan nama section jika muncul dengan titik (misal: "Informasi bangunan.sub jenis bangunan..." -> "Sub jenis bangunan...")
                    $cleanMsg = preg_replace('/^' . preg_quote($section, '/') . '[\.\s]+/i', '', $cleanMsg);
                    $cleanMsg = preg_replace('/^[a-zA-Z0-9_\s]+\./', '', $cleanMsg);
                    $cleanMsg = str_replace('_', ' ', $cleanMsg);
                    $cleanMsg = rtrim($cleanMsg, ' -.');
                    $cleanMsg = ucfirst(trim($cleanMsg));

                    $groupedErrors[$section][] = $cleanMsg;
                }
            }

            // Remove exact duplicate messages within the same section
            $totalUniqueErrors = 0;
            foreach ($groupedErrors as $sec => $msgs) {
                $groupedErrors[$sec] = array_unique($msgs);
                $totalUniqueErrors += count($groupedErrors[$sec]);
            }

            // Build grouped rich HTML output with dual-theme semantic classes
            $textMsg = '<div class="validation-toast-box df-toast-box">';
            $errorCount = 0;
            $maxErrors = 4;
            $stop = false;

            foreach ($groupedErrors as $section => $msgs) {
                if ($stop) {
                    break;
                }

                $textMsg .= '<div class="mb-2 pb-1">';
                $textMsg .= '<span class="badge df-toast-sec-badge"><em class="icon ni ni-layers"></em>' . e($section) . '</span>';
                $textMsg .= '<ul class="list-unstyled mb-0 ps-1 pt-1 df-toast-list">';
                foreach ($msgs as $msg) {
                    if ($errorCount >= $maxErrors) {
                        $sisa = $totalUniqueErrors - $errorCount;
                        if ($sisa > 0) {
                            $textMsg .= '<li class="df-toast-more"><em class="icon ni ni-more-h me-1"></em>...dan ' . $sisa . ' kolom lainnya</li>';
                        }
                        $stop = true;
                        break;
                    }
                    $textMsg .= '<li class="df-toast-item"><span class="df-toast-bullet">•</span><span class="df-toast-text">' . e($msg) . '</span></li>';
                    $errorCount++;
                }
                $textMsg .= '</ul></div>';
            }
            $textMsg .= '</div>';
        @endphp
        

        <!-- Top In-Form Validation Alert Card (Self-Contained, Zero DashLite Cascade Collision) -->
        <div class="df-validation-banner mb-4" role="alert">
            <div class="df-val-header">
                <div class="df-val-icon" aria-hidden="true">
                    <em class="icon ni ni-alert-circle"></em>
                </div>
                <div class="df-val-content">
                    <div class="df-val-title-row">
                        <h6 class="df-val-title">Validasi Formulir Belum Lengkap</h6>
                        <span class="badge df-val-count-badge">
                            {{ $totalUniqueErrors }} data perlu dilengkapi
                        </span>
                    </div>
                    <p class="df-val-subtitle">
                        Silakan lengkapi kolom bertanda merah di bawah sebelum melanjutkan penyimpanan.
                    </p>
                </div>
                <div class="df-val-sections">
                    @foreach (array_keys($groupedErrors) as $secName)
                        <span class="badge df-val-sec-chip">
                            <em class="icon ni ni-layers"></em>
                            <span>{{ $secName }}</span>
                        </span>
                    @endforeach
                </div>
            </div>

            @if ($totalUniqueErrors > 0)
                <div class="df-val-body">
                    <ul class="df-val-list">
                        @php
                            $shownBannerErrors = 0;
                            $maxBannerErrors = 5;
                        @endphp
                        @foreach ($groupedErrors as $secName => $secMsgs)
                            @foreach ($secMsgs as $secMsg)
                                @if ($shownBannerErrors < $maxBannerErrors)
                                    <li class="df-val-item">
                                        <span class="df-val-dot" aria-hidden="true"></span>
                                        <span class="df-val-item-sec">{{ $secName }}:</span>
                                        <span class="df-val-item-msg">{{ $secMsg }}</span>
                                    </li>
                                    @php $shownBannerErrors++; @endphp
                                @endif
                            @endforeach
                        @endforeach
                        @if ($totalUniqueErrors > $maxBannerErrors)
                            <li class="df-val-more">
                                <em class="icon ni ni-more-h me-1"></em>
                                dan {{ $totalUniqueErrors - $maxBannerErrors }} kolom lainnya perlu dilengkapi.
                            </li>
                        @endif
                    </ul>
                </div>
            @endif
        </div>

        <div wire:key="error-toast-{{ \Illuminate\Support\Str::random(10) }}"
            x-data="dinamisErrorToast"
            @trigger-validation-toast.window="showToast()">
            <template x-ref="toastMsg">{!! $textMsg !!}</template>
        </div>
    @endif


    @if (app()->environment('local') && isset($this) && method_exists($this, 'autoFillAll'))
        <div class="df-dev-banner mb-3">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge df-dev-badge">
                    <em class="icon ni ni-spark"></em>
                    <span>DEV LOCAL</span>
                </span>
                <span class="df-dev-text">
                    Testing Mode: Isi otomatis dummy data &amp; repeater bersarang.
                </span>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" class="btn btn-xs df-dev-btn rounded-pill px-3 fw-bold"
                    wire:click="autoFillAll(false)"
                    wire:loading.attr="disabled"
                    wire:target="autoFillAll(false)"
                    title="Isi seluruh seksi form dengan data dummy">
                    <span wire:loading.remove wire:target="autoFillAll(false)"><em class="icon ni ni-spark me-1 text-warning"></em>Isi Semua Form</span>
                    <span wire:loading wire:target="autoFillAll(false)" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Mengisi...</span>
                </button>
                @if ($showSubmit && isset($this) && method_exists($this, 'submit'))
                    <button type="button" class="btn btn-xs df-dev-btn-primary rounded-pill px-3 fw-bold"
                        wire:click="autoFillAll(true)"
                        wire:loading.attr="disabled"
                        wire:target="autoFillAll(true)"
                        title="Isi seluruh form dan langsung simpan/ajukan">
                        <span wire:loading.remove wire:target="autoFillAll(true)"><em class="icon ni ni-send me-1"></em>Isi &amp; Langsung Submit</span>
                        <span wire:loading wire:target="autoFillAll(true)" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Mengirim...</span>
                    </button>
                @endif
            </div>
        </div>
    @endif

    @foreach ($fields as $section_name => $section_data)
        @php
            // snake_case key aligned with FormSchemaService & FormBuilder
            $sectionSlug = \Illuminate\Support\Str::snake((string) $section_name);

            $secId = 'sec_' . $sectionSlug . '_' . $loop->index;
            $isRepeatableSection = $section_data['repeatable'] ?? false;

            // ✅ FIX: AUTO HYDRATION SECTION (WAJIB)
            $rawSectionData = data_get($formdata, $sectionSlug);

            if ($isRepeatableSection) {
                if (!is_array($rawSectionData) || empty($rawSectionData)) {
                    $sectionModels = [[]];
                } elseif (array_is_list($rawSectionData)) {
                    $sectionModels = $rawSectionData;
                } else {
                    $first = reset($rawSectionData);
                    if (is_array($first)) {
                        $sectionModels = array_values($rawSectionData);
                    } else {
                        $sectionModels = [$rawSectionData];
                    }
                }
            } else {
                $sectionModels = [$rawSectionData ?? []];
            }
        @endphp

        @if ((!isset($this) || !method_exists($this, 'shouldDisplaySection') || $this->shouldDisplaySection($section_name)) && !empty($section_data['fields']))
            <div class="df-sec" x-data="{ open: true }" :class="open ? 'is-open' : ''"
                wire:key="dfsec-{{ $secId }}" @expand-me="open = true">

                {{-- HEADER --}}
                <div class="nk-block-head nk-block-head-sm df-sec-head" @click="open = !open">
                    <div class="nk-block-between align-items-center">
                    <div class="nk-block-head-content w-100">
                            <div class="d-flex align-items-center justify-content-between">
                                <h5 class="mb-1 nk-block-title d-flex align-items-center df-sec-title">
                                    <em class="icon ni ni-file-text me-2" style="font-size:18px;color:#6366f1;"></em>
                                    {{ $section_name }}
                                </h5>

                                <div class="gap-2 d-flex align-items-center">
                                    <span class="badge rounded-pill df-sec-badge">
                                        {{ count($section_data['fields'] ?? []) }} Data
                                    </span>

                                    @if (app()->environment('local') && isset($this) && method_exists($this, 'autoFillSection'))
                                        <button type="button" class="df-sec-autofill"
                                            wire:click="autoFillSection('{{ $sectionSlug }}')"
                                            wire:loading.attr="disabled"
                                            wire:target="autoFillSection('{{ $sectionSlug }}')"
                                            title="Auto-fill dummy data untuk seksi {{ $section_name }}"
                                            @click.stop>
                                            <span wire:loading.remove wire:target="autoFillSection('{{ $sectionSlug }}')"><em class="icon ni ni-spark"></em></span>
                                            <span wire:loading wire:target="autoFillSection('{{ $sectionSlug }}')" style="display: none;"><span class="spinner-border spinner-border-sm" style="width: 12px; height: 12px;"></span></span>
                                        </button>
                                    @endif

                                    <span class="df-sec-chevron">
                                        <em class="icon ni ni-chevron-down"></em>
                                    </span>
                                </div>
                            </div>

                            <p class="mb-0 text-muted small">
                                {{ $section_data['description'] ?? '' }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- BODY --}}
                <div x-show="open" x-collapse>
                    <div class="@if ($isRepeatableSection) df-sec-body nk-block @endif">

                        @foreach ($sectionModels as $i => $modelRow)
                            <div @if ($isRepeatableSection) x-data="sectionRow('{{ $sectionSlug }}', {{ is_numeric($i) ? (int)$i : json_encode($i) }})"
                         x-init="init()" @endif
                                wire:key="section-{{ $sectionSlug }}-row-{{ $i }}"
                                class="card shadow-sm transition-all duration-300"
                                @if ($isRepeatableSection) :class="highlight ? 'border border-warning shadow-lg' : ''" @endif>

                                {{-- HEADER --}}
                                @if ($isRepeatableSection)
                                    <div class="card-header d-flex justify-content-between align-items-center"
                                        @click="toggle" style="cursor:pointer">

                                        <strong>{{ $section_name }} #{{ is_numeric($i) ? ((int) $i + 1) : $loop->iteration }}</strong>

                                        <div class="d-flex align-items-center gap-2" @click.stop>

                                            <button type="button" class="btn btn-sm btn-outline-danger"
                                                wire:loading.attr="disabled"
                                                wire:target="removeSectionRow('{{ $sectionSlug }}', {{ is_numeric($i) ? (int)$i : json_encode($i) }})"
                                                @click.prevent.stop="$confirmActionArgs($wire, 'removeSectionRow', 'Yakin ingin menghapus data ini?', true, '{{ $sectionSlug }}', {{ is_numeric($i) ? (int)$i : json_encode($i) }})">
                                                <span wire:loading.remove wire:target="removeSectionRow('{{ $sectionSlug }}', {{ is_numeric($i) ? (int)$i : json_encode($i) }})"><em class="icon ni ni-trash"></em></span>
                                                <span wire:loading wire:target="removeSectionRow('{{ $sectionSlug }}', {{ is_numeric($i) ? (int)$i : json_encode($i) }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                            </button>

                                            <em class="icon ni ni-chevron-down"
                                                :style="open ? 'transform: rotate(180deg)' : ''"
                                                style="transition:.2s"></em>

                                        </div>

                                    </div>
                                @endif

                                {{-- BODY --}}
                                <div
                                    @if ($isRepeatableSection) x-show="open"
                        x-collapse @endif>
                                    <div class="card-body">

                                        <div class="row">

                                            @foreach ($section_data['fields'] ?? [] as $field_name => $validation)
                                                @php
                                                    $isHidden = in_array($field_name, $lockedHide ?? [], true);
                                                    $isDisable = in_array($field_name, $lockedDisable ?? [], true);

                                                    if ($isHidden) {
                                                        continue;
                                                    }

                                                    $field = (object) ($fieldDetails[$field_name] ?? []);

                                                    $fullModel = $isRepeatableSection
                                                        ? "formdata.$sectionSlug.$i.$field_name"
                                                        : "formdata.$sectionSlug.$field_name";
                                                @endphp

                                                @if (isset($fieldDetails[$field_name]) &&
                                                        (!isset($this) || !method_exists($this, 'shouldDisplayField') || $this->shouldDisplayField($field_name, $fullModel)))
                                                    <x-custom.forms.dinamis-field :field="$field" :fieldName="$field_name"
                                                        :rule="$validation" :model="$fullModel" :isDisable="$isDisable" />
                                                @endif
                                            @endforeach

                                        </div>

                                    </div>
                                </div>

                            </div>
                        @endforeach

                        @if ($isRepeatableSection && count($sectionModels) === 0)
                            <div class="alert df-sec-empty-alert border text-center py-3 text-muted mb-2">
                                <em class="icon ni ni-info me-1"></em> Belum ada data {{ $section_name }}. Klik tombol di bawah untuk menambahkan.
                            </div>
                        @endif

                        {{-- ADD BUTTON --}}
                        @if ($isRepeatableSection)
                            <div class="mt-2">
                                <button type="button" class="btn btn-block btn-sm btn-outline-primary"
                                    wire:click="addSectionRow('{{ $sectionSlug }}')" wire:loading.attr="disabled"
                                    wire:target="addSectionRow('{{ $sectionSlug }}')"
                                    x-on:click="prepareNewFormSection('{{ $sectionSlug }}')">
                                    <span wire:loading.remove wire:target="addSectionRow('{{ $sectionSlug }}')">
                                        <em class="icon ni ni-plus"></em> Tambah {{ $section_name }}
                                    </span>
                                    <span wire:loading wire:target="addSectionRow('{{ $sectionSlug }}')" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-1" role="status"
                                            aria-hidden="true"></span> Menambahkan...
                                    </span>
                                </button>
                            </div>
                        @endif

                    </div>
                </div>
            </div>
        @endif
    @endforeach

    {{-- SUBMIT --}}
    @if ($showSubmit && isset($this) && method_exists($this, 'submit'))
        <div class="col-12 mt-3">
            <div class="form-group d-flex align-items-center gap-2 flex-wrap">
                @if (isset($this) && method_exists($this, 'hasDraft') && $this->hasDraft())
                    <button wire:click.prevent="resetDraftAndReload"
                        wire:loading.attr="disabled"
                        wire:target="resetDraftAndReload"
                        type="button"
                        class="btn btn-outline-danger btn-lg" title="Bersihkan Draft" data-bs-toggle="tooltip">
                        <span wire:loading.remove wire:target="resetDraftAndReload"><em class="icon ni ni-trash"></em></span>
                        <span wire:loading wire:target="resetDraftAndReload" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                    </button>
                @endif

                @if (isset($this) && method_exists($this, 'saveSubmissionDraft') && ! $ids)
                    <button wire:click.prevent="saveSubmissionDraft"
                        wire:loading.attr="disabled"
                        wire:target="saveSubmissionDraft"
                        type="button"
                        class="btn btn-outline-primary btn-lg">
                        <span wire:loading.remove wire:target="saveSubmissionDraft"><em class="icon ni ni-save me-1"></em>Simpan Draft</span>
                        <span wire:loading wire:target="saveSubmissionDraft" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...</span>
                    </button>
                @endif

                <button wire:click.prevent="submit" wire:loading.attr="disabled" wire:target="submit" type="button"
                    class="btn btn-primary btn-lg flex-grow-1 d-flex justify-content-center align-items-center">

                    <span wire:loading.remove wire:target="submit">
                        {{ $ids ? 'Simpan Perubahan' : 'Submit' }}
                    </span>

                    <span wire:loading wire:target="submit" style="display: none;">
                        <i class="spinner-border spinner-border-sm me-2"></i> Memproses...
                    </span>

                </button>
            </div>
        </div>
    @endif

    @once
        <style>
            /* Validation Banner Card (Self-Contained, Crisp Light & Dark Mode) */
            .df-validation-banner {
                background: linear-gradient(135deg, #fff5f5 0%, #ffffff 100%) !important;
                border: 1px solid #fecdd3 !important;
                border-left: 4px solid #e11d48 !important;
                border-radius: 14px !important;
                padding: 1rem 1.25rem !important;
                box-shadow: 0 6px 20px rgba(225, 29, 72, 0.08) !important;
                color: #0f172a !important;
            }
            .df-val-header {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 0.85rem;
            }
            .df-val-icon {
                width: 42px;
                height: 42px;
                border-radius: 12px;
                background: #ffe4e6;
                color: #e11d48;
                border: 1px solid #fecdd3;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 1.35rem;
                flex-shrink: 0;
            }
            .df-val-content {
                flex: 1 1 240px;
                min-width: 0;
            }
            .df-val-title-row {
                display: flex;
                align-items: center;
                flex-wrap: wrap;
                gap: 0.5rem;
                margin-bottom: 0.25rem;
            }
            .df-val-title {
                margin: 0 !important;
                font-size: 0.95rem !important;
                font-weight: 700 !important;
                color: #be123c !important;
                line-height: 1.3;
            }
            .badge.df-val-count-badge {
                --bs-badge-color: #ffffff;
                background-color: #e11d48 !important;
                color: #ffffff !important;
                border-radius: 9999px !important;
                padding: 3px 10px !important;
                font-size: 11px !important;
                font-weight: 700 !important;
                line-height: 1.2 !important;
            }
            .df-val-subtitle {
                margin: 0 !important;
                font-size: 12.5px !important;
                color: #475569 !important;
                line-height: 1.45;
            }
            .df-val-sections {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 0.4rem;
            }
            .badge.df-val-sec-chip {
                --bs-badge-color: #be123c;
                background-color: #fff1f2 !important;
                color: #be123c !important;
                border: 1px solid #fda4af !important;
                border-radius: 9999px !important;
                padding: 4px 10px !important;
                font-size: 11px !important;
                font-weight: 600 !important;
                display: inline-flex !important;
                align-items: center !important;
                gap: 5px !important;
                line-height: 1.2 !important;
            }
            .df-val-body {
                margin-top: 0.85rem;
                padding-top: 0.75rem;
                border-top: 1px dashed #fecdd3;
            }
            .df-val-list {
                list-style: none;
                margin: 0;
                padding: 0;
                display: flex;
                flex-direction: column;
                gap: 0.35rem;
            }
            .df-val-item {
                display: flex;
                align-items: baseline;
                flex-wrap: wrap;
                gap: 0.4rem;
                font-size: 12.5px;
                line-height: 1.45;
                color: #334155;
            }
            .df-val-dot {
                width: 6px;
                height: 6px;
                border-radius: 50%;
                background-color: #e11d48;
                flex-shrink: 0;
                display: inline-block;
                transform: translateY(-1px);
            }
            .df-val-item-sec {
                font-weight: 700;
                color: #9f1239;
            }
            .df-val-item-msg {
                color: #334155;
            }
            .df-val-more {
                font-size: 12px;
                font-style: italic;
                color: #64748b;
                padding-left: 14px;
            }

            /* SweetAlert Validation Toast Box */
            .df-toast-box,
            .df-toast-list,
            .df-toast-text {
                color: #1e293b;
            }
            .df-toast-list {
                font-size: 12px;
                line-height: 1.5;
            }
            .badge.df-toast-sec-badge {
                --bs-badge-color: #991b1b;
                background-color: #fee2e2 !important;
                color: #991b1b !important;
                border: 1px solid #fca5a5 !important;
                font-weight: 700;
                font-size: 11px;
                border-radius: 9999px;
                padding: 3px 9px;
                display: inline-flex;
                align-items: center;
                gap: 4px;
            }
            .df-toast-item {
                font-weight: 500;
                display: flex;
                align-items: flex-start;
                gap: 6px;
                padding: 2px 0;
            }
            .df-toast-bullet {
                color: #e11d48;
                font-weight: bold;
                font-size: 14px;
                line-height: 1;
            }
            .df-toast-more {
                color: #64748b;
                font-style: italic;
                padding-top: 2px;
            }

            /* DEV LOCAL Testing Mode Bar */
            .df-dev-banner {
                background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%) !important;
                border: 1px solid #fcd34d !important;
                border-left: 4px solid #d97706 !important;
                border-radius: 12px !important;
                padding: 0.7rem 1rem !important;
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 0.75rem;
                box-shadow: 0 3px 10px rgba(217, 119, 6, 0.08);
            }
            .badge.df-dev-badge {
                --bs-badge-color: #78350f;
                background-color: #fde68a !important;
                color: #78350f !important;
                border: 1px solid #f59e0b !important;
                border-radius: 9999px !important;
                padding: 4px 10px !important;
                font-size: 11px !important;
                font-weight: 800 !important;
                display: inline-flex !important;
                align-items: center !important;
                gap: 4px !important;
                line-height: 1.2 !important;
            }
            .df-dev-text {
                font-size: 12.5px;
                font-weight: 600;
                color: #78350f !important;
            }
            .df-dev-btn {
                background: #ffffff !important;
                color: #1e293b !important;
                border: 1px solid #e2e8f0 !important;
            }
            .df-dev-btn:hover {
                background: #f8fafc !important;
                border-color: #cbd5e1 !important;
            }
            .df-dev-btn-primary {
                background: #f59e0b !important;
                color: #1e293b !important;
                border: 1px solid #d97706 !important;
            }
            .df-dev-btn-primary:hover {
                background: #d97706 !important;
                color: #ffffff !important;
            }

            .df-sec-body {
                background: #ffffff;
            }
            .df-sec-empty-alert {
                background: #f8fafc;
                border-color: #e2e8f0 !important;
            }

            /* 5 Quad-Ancestor Dark Mode Overrides */
            .dark-mode .df-sec-body,
            [data-theme="dark"] .df-sec-body,
            [data-bs-theme="dark"] .df-sec-body,
            html.dark-mode .df-sec-body,
            body.dark-mode .df-sec-body,
            .dark-mode .df-sec .card,
            [data-theme="dark"] .df-sec .card,
            [data-bs-theme="dark"] .df-sec .card,
            html.dark-mode .df-sec .card,
            body.dark-mode .df-sec .card {
                background: #141c26 !important;
                border-color: #203247 !important;
                color: #cbd5e1 !important;
            }
            .dark-mode .df-sec .card-header,
            [data-theme="dark"] .df-sec .card-header,
            [data-bs-theme="dark"] .df-sec .card-header,
            html.dark-mode .df-sec .card-header,
            body.dark-mode .df-sec .card-header,
            .dark-mode .df-sec-empty-alert,
            [data-theme="dark"] .df-sec-empty-alert,
            [data-bs-theme="dark"] .df-sec-empty-alert,
            html.dark-mode .df-sec-empty-alert,
            body.dark-mode .df-sec-empty-alert {
                background: #192534 !important;
                border-color: #203247 !important;
                color: #e2e8f0 !important;
            }
            .dark-mode .df-validation-banner,
            [data-theme="dark"] .df-validation-banner,
            [data-bs-theme="dark"] .df-validation-banner,
            html.dark-mode .df-validation-banner,
            body.dark-mode .df-validation-banner {
                background: linear-gradient(135deg, #2b141a 0%, #1d151d 100%) !important;
                border-color: #7f1d1d !important;
                border-left-color: #f43f5e !important;
                color: #f1f5f9 !important;
            }
            .dark-mode .df-val-icon,
            [data-theme="dark"] .df-val-icon,
            [data-bs-theme="dark"] .df-val-icon,
            html.dark-mode .df-val-icon,
            body.dark-mode .df-val-icon {
                background: rgba(244, 63, 94, 0.18) !important;
                color: #fb7185 !important;
                border-color: rgba(244, 63, 94, 0.35) !important;
            }
            .dark-mode .df-val-title,
            [data-theme="dark"] .df-val-title,
            [data-bs-theme="dark"] .df-val-title,
            html.dark-mode .df-val-title,
            body.dark-mode .df-val-title {
                color: #fda4af !important;
            }
            .dark-mode .df-val-subtitle,
            [data-theme="dark"] .df-val-subtitle,
            [data-bs-theme="dark"] .df-val-subtitle,
            html.dark-mode .df-val-subtitle,
            body.dark-mode .df-val-subtitle,
            .dark-mode .df-val-item-msg,
            [data-theme="dark"] .df-val-item-msg,
            [data-bs-theme="dark"] .df-val-item-msg,
            html.dark-mode .df-val-item-msg,
            body.dark-mode .df-val-item-msg {
                color: #cbd5e1 !important;
            }
            .dark-mode .df-val-item-sec,
            [data-theme="dark"] .df-val-item-sec,
            [data-bs-theme="dark"] .df-val-item-sec,
            html.dark-mode .df-val-item-sec,
            body.dark-mode .df-val-item-sec {
                color: #fda4af !important;
            }
            .dark-mode .df-val-body,
            [data-theme="dark"] .df-val-body,
            [data-bs-theme="dark"] .df-val-body,
            html.dark-mode .df-val-body,
            body.dark-mode .df-val-body {
                border-top-color: rgba(244, 63, 94, 0.25) !important;
            }
            .dark-mode .badge.df-val-sec-chip,
            [data-theme="dark"] .badge.df-val-sec-chip,
            [data-bs-theme="dark"] .badge.df-val-sec-chip,
            html.dark-mode .badge.df-val-sec-chip,
            body.dark-mode .badge.df-val-sec-chip {
                --bs-badge-color: #fda4af;
                background-color: rgba(244, 63, 94, 0.18) !important;
                color: #fda4af !important;
                border-color: rgba(244, 63, 94, 0.38) !important;
            }
            .dark-mode .df-toast-box,
            [data-theme="dark"] .df-toast-box,
            [data-bs-theme="dark"] .df-toast-box,
            html.dark-mode .df-toast-box,
            body.dark-mode .df-toast-box,
            .dark-mode .df-toast-list,
            [data-theme="dark"] .df-toast-list,
            [data-bs-theme="dark"] .df-toast-list,
            html.dark-mode .df-toast-list,
            body.dark-mode .df-toast-list,
            .dark-mode .df-toast-text,
            [data-theme="dark"] .df-toast-text,
            [data-bs-theme="dark"] .df-toast-text,
            html.dark-mode .df-toast-text,
            body.dark-mode .df-toast-text {
                color: #e2e8f0 !important;
            }
            .dark-mode .badge.df-toast-sec-badge,
            [data-theme="dark"] .badge.df-toast-sec-badge,
            [data-bs-theme="dark"] .badge.df-toast-sec-badge,
            html.dark-mode .badge.df-toast-sec-badge,
            body.dark-mode .badge.df-toast-sec-badge {
                --bs-badge-color: #fca5a5;
                background-color: rgba(239, 68, 68, 0.2) !important;
                color: #fca5a5 !important;
                border-color: rgba(248, 113, 113, 0.4) !important;
            }
            .dark-mode .df-toast-bullet,
            [data-theme="dark"] .df-toast-bullet,
            [data-bs-theme="dark"] .df-toast-bullet,
            html.dark-mode .df-toast-bullet,
            body.dark-mode .df-toast-bullet {
                color: #fb7185 !important;
            }
            .dark-mode .df-toast-more,
            [data-theme="dark"] .df-toast-more,
            [data-bs-theme="dark"] .df-toast-more,
            html.dark-mode .df-toast-more,
            body.dark-mode .df-toast-more {
                color: #94a3b8 !important;
            }
            .dark-mode .df-dev-banner,
            [data-theme="dark"] .df-dev-banner,
            [data-bs-theme="dark"] .df-dev-banner,
            html.dark-mode .df-dev-banner,
            body.dark-mode .df-dev-banner {
                background: linear-gradient(135deg, #272012 0%, #1d1a14 100%) !important;
                border-color: #78350f !important;
                border-left-color: #f59e0b !important;
            }
            .dark-mode .badge.df-dev-badge,
            [data-theme="dark"] .badge.df-dev-badge,
            [data-bs-theme="dark"] .badge.df-dev-badge,
            html.dark-mode .badge.df-dev-badge,
            body.dark-mode .badge.df-dev-badge {
                --bs-badge-color: #fde68a;
                background-color: rgba(245, 158, 11, 0.22) !important;
                color: #fde68a !important;
                border-color: rgba(245, 158, 11, 0.45) !important;
            }
            .dark-mode .df-dev-text,
            [data-theme="dark"] .df-dev-text,
            [data-bs-theme="dark"] .df-dev-text,
            html.dark-mode .df-dev-text,
            body.dark-mode .df-dev-text {
                color: #fde68a !important;
            }
            .dark-mode .df-dev-btn,
            [data-theme="dark"] .df-dev-btn,
            [data-bs-theme="dark"] .df-dev-btn,
            html.dark-mode .df-dev-btn,
            body.dark-mode .df-dev-btn {
                background: #192534 !important;
                border-color: #334155 !important;
                color: #f1f5f9 !important;
            }
        </style>
    @endonce
</form>
