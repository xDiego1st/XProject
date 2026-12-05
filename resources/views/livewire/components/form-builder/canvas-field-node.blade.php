@php
    $level = $level ?? 0;
    $fType = (string) ($field['input_type'] ?? 'text');
    $isLayoutField = \App\Extensions\DynamicForms\FieldTypes\CoreFieldCatalog::isLayoutType($fType);
    $isRepeaterField = in_array($fType, ['repeater', 'json'], true) || ! empty($field['is_repeatable']);
    $isOptionsField = in_array($fType, ['select', 'select2', 'multi_select', 'radio', 'checkbox'], true);
    $isFileField = in_array($fType, ['file', 'image', 'photo', 'camera'], true);
    $isDateField = in_array($fType, ['date', 'datetime', 'time'], true);
    $isNumericOrText = in_array($fType, ['text', 'textarea', 'number', 'email', 'phone', 'url'], true);

    $isRequired = ! empty($field['validation']['required']) || str_contains((string) ($field['rules'] ?? ''), 'required');
    $fieldLabel = $field['input_name'] ?: ($field['field_key'] ?: 'Field Ini');
    $children = is_array($field['children'] ?? null) ? $field['children'] : [];
    $condCount = count($field['custom_conditions'] ?? []);
    $pathHash = md5($path);
    $nodeId = $field['field_uuid'] ?? $pathHash;
    $isAdvancedOpen = ! empty($openAdvancedPanels[$nodeId]);

    $indentClasses = [
        0 => 'fbs-field-level-0',
        1 => 'fbs-field-level-nested ms-md-3',
        2 => 'fbs-field-level-nested ms-md-4',
        3 => 'fbs-field-level-nested ms-md-4',
    ];
    $cardClass = $indentClasses[$level] ?? 'fbs-field-level-nested ms-md-4';

    $dependsOnOptions = [];
    if ($isOptionsField) {
        $currentKey = (string) ($field['field_key'] ?? '');
        $allKeysSource = ! empty($cachedAllFieldKeys) ? $cachedAllFieldKeys : $this->allFieldKeys;
        foreach ($allKeysSource as $fk) {
            if ($fk['value'] !== $currentKey) {
                $dependsOnOptions[] = $fk;
            }
        }
    }

    $hasAdvancedActive = $condCount > 0
        || ! empty($field['is_sensitive'])
        || ! empty($field['is_searchable'])
        || ! empty($field['placeholder'])
        || ! empty($field['input_desc'])
        || (is_string($field['rules'] ?? null) && ! in_array(trim((string) $field['rules']), ['', 'nullable', 'required'], true));
@endphp

<div class="card fbs-field-node fbs-glossy-field {{ $cardClass }} p-3 p-md-4 mb-3 position-relative"
    @if ($level === 0)
        draggable="{{ $canManage ? 'true' : 'false' }}"
        data-field-uuid="{{ $field['field_uuid'] ?? '' }}"
        data-section-index="{{ $sectionIndex }}"
    @endif
    x-data="{ isReq: {{ $isRequired ? 'true' : 'false' }}, advTab: 'meta' }"
    wire:key="fbs-field-{{ $nodeId }}">

    {{-- Header Controls: Level Badge, Required Switch (0ms Alpine + deferred wire:model), Reorder, Duplicate, Delete --}}
    <div class="d-flex align-items-center justify-content-between pb-2.5 mb-3 border-bottom flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if ($level === 0 && $canManage)
                <span class="fbs-drag-handle text-muted" title="Seret untuk mengurutkan field">
                    <em class="icon ni ni-menu"></em>
                </span>
            @endif

            @if ($level === 0)
                <span class="badge fbs-chip-primary rounded-pill px-2.5 py-1">
                    <em class="icon ni ni-property me-1"></em>Field Utama
                </span>
            @else
                <span class="badge fbs-chip-info rounded-pill px-2.5 py-1">
                    <em class="icon ni ni-curve-down-right me-1"></em>Sub-Field Level {{ $level }}
                </span>
            @endif

            @if (! $isLayoutField)
                <span class="badge fbs-chip-danger rounded-pill px-2 py-1" x-show="isReq">Wajib Diisi</span>
                <span class="badge fbs-chip-muted rounded-pill px-2 py-1" x-show="!isReq">Opsional</span>
            @endif

            @if ($isRepeaterField)
                <span class="badge fbs-chip-info rounded-pill px-2 py-1">Nested Container ({{ count($children) }} Sub)</span>
            @endif

            @if (! empty($field['is_sensitive']))
                <span class="badge fbs-chip-danger rounded-pill px-2 py-1">Sensitif</span>
            @endif

            @if (! empty($field['is_searchable']))
                <span class="badge fbs-chip-success rounded-pill px-2 py-1">Searchable</span>
            @endif

            @if ($condCount > 0)
                <span class="badge fbs-chip-warning rounded-pill px-2 py-1">Kondisional ({{ $condCount }})</span>
            @endif
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if (! $isLayoutField)
                <div class="custom-control custom-switch me-1">
                    <input type="checkbox" class="custom-control-input"
                        id="fbs-req-{{ $pathHash }}"
                        wire:model="sections.{{ $path }}.validation.required"
                        x-model="isReq"
                        @disabled(! $canManage)>
                    <label class="custom-control-label fw-bold text-soft fs-12px"
                        for="fbs-req-{{ $pathHash }}">Wajib</label>
                </div>
            @endif

            @if ($canManage)
                @if ($level === 0)
                    <button type="button" class="btn btn-xs btn-icon fbs-icon-btn"
                        wire:click="moveField({{ $sectionIndex }}, {{ $fieldIndex }}, -1)"
                        wire:loading.attr="disabled"
                        wire:target="moveField({{ $sectionIndex }}, {{ $fieldIndex }}, -1)"
                        title="Naikkan field" @disabled($fieldIndex === 0)>
                        <span wire:loading.remove wire:target="moveField({{ $sectionIndex }}, {{ $fieldIndex }}, -1)"><em class="icon ni ni-chevron-up"></em></span>
                        <span wire:loading wire:target="moveField({{ $sectionIndex }}, {{ $fieldIndex }}, -1)" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                    </button>
                    <button type="button" class="btn btn-xs btn-icon fbs-icon-btn"
                        wire:click="moveField({{ $sectionIndex }}, {{ $fieldIndex }}, 1)"
                        wire:loading.attr="disabled"
                        wire:target="moveField({{ $sectionIndex }}, {{ $fieldIndex }}, 1)"
                        title="Turunkan field" @disabled($fieldIndex === $siblingCount - 1)>
                        <span wire:loading.remove wire:target="moveField({{ $sectionIndex }}, {{ $fieldIndex }}, 1)"><em class="icon ni ni-chevron-down"></em></span>
                        <span wire:loading wire:target="moveField({{ $sectionIndex }}, {{ $fieldIndex }}, 1)" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                    </button>
                @endif

                <button type="button" class="btn btn-xs btn-icon fbs-icon-btn"
                    wire:click="duplicateFieldByPath('{{ $path }}')"
                    wire:loading.attr="disabled"
                    wire:target="duplicateFieldByPath('{{ $path }}')"
                    title="Duplikasi field">
                    <span wire:loading.remove wire:target="duplicateFieldByPath('{{ $path }}')"><em class="icon ni ni-copy"></em></span>
                    <span wire:loading wire:target="duplicateFieldByPath('{{ $path }}')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                </button>

                <button type="button"
                    class="btn btn-icon btn-xs btn-outline-danger rounded-circle"
                    wire:loading.attr="disabled"
                    wire:target="removeFieldByPath('{{ $path }}')"
                    title="Hapus Field"
                    @click.prevent="$confirmAction($wire, 'removeFieldByPath', '{{ $path }}', 'Hapus pertanyaan &quot;{{ addslashes($fieldLabel) }}&quot;?', true)">
                    <span wire:loading.remove wire:target="removeFieldByPath('{{ $path }}')"><em class="icon ni ni-trash"></em></span>
                    <span wire:loading wire:target="removeFieldByPath('{{ $path }}')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                </button>
            @endif
        </div>
    </div>

    {{-- Clean 2-Column Field Configuration Grid (Deferred Zero-Lag Typing) --}}
    <div class="row g-3">
        <div class="col-md-6">
            <div class="form-group mb-0">
                <label class="form-label text-soft fs-12px fw-semibold mb-1 d-inline-flex align-items-center gap-1">
                    <span>Key / Nama Variabel <span class="text-danger">*</span></span>
                    <x-custom.tooltip-hint text="Kode unik huruf kecil tanpa spasi untuk menyimpan jawaban di database (mis. nama_lengkap)." />
                </label>
                <input type="text" class="form-control form-control-sm font-monospace fbs-input-surface"
                    wire:model="sections.{{ $path }}.field_key"
                    placeholder="misal: nama_lengkap atau data_pekerjaan"
                    @disabled(! $canManage)
                    required>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group mb-0">
                <label class="form-label text-soft fs-12px fw-semibold mb-1">
                    Label Pertanyaan <span class="text-danger">*</span>
                </label>
                <input type="text" class="form-control form-control-sm fbs-input-surface"
                    wire:model="sections.{{ $path }}.input_name"
                    placeholder="misal: Nama Lengkap Pemohon"
                    @disabled(! $canManage)
                    required>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group mb-0">
                <label class="form-label text-soft fs-12px fw-semibold mb-1">Tipe Input Field</label>
                <x-custom.forms.select2
                    :model="'sections.' . $path . '.input_type'"
                    label="Tipe Input Field"
                    placeholder="Pilih Tipe Field..."
                    :data="$fieldTypeOptions ?? $this->fieldTypeSelectOptions"
                    :allow-clear="false"
                    :is-live="true"
                    :disabled="! $canManage" />
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group mb-0">
                <label class="form-label text-soft fs-12px fw-semibold mb-1">Lebar Kolom Layout</label>
                <x-custom.forms.select2
                    :model="'sections.' . $path . '.layout_config.width_percentage'"
                    label="Lebar Kolom Layout"
                    placeholder="Pilih Lebar Kolom..."
                    :data="$widthOptions"
                    :allow-clear="false"
                    :is-live="false"
                    :disabled="! $canManage" />
            </div>
        </div>

        {{-- Structured Options + Quick Bulk Paste (Only for select/multi_select/radio/checkbox) --}}
        @if ($isOptionsField)
            <div class="col-12">
                <div class="fbs-subpanel rounded-3 border p-3">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                        <label class="form-label text-dark fs-12px fw-bold mb-0">
                            Daftar Opsi Pilihan
                        </label>
                        @if ($canManage)
                            <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2.5"
                                wire:click="addFieldOption('{{ $path }}')"
                                wire:loading.attr="disabled"
                                wire:target="addFieldOption('{{ $path }}')">
                                <span wire:loading.remove wire:target="addFieldOption('{{ $path }}')"><em class="icon ni ni-plus me-1"></em>Tambah Opsi</span>
                                <span wire:loading wire:target="addFieldOption('{{ $path }}')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                            </button>
                        @endif
                    </div>

                    <div class="row g-2">
                        @foreach ((array) ($field['options'] ?? []) as $oIdx => $opt)
                            @if (is_array($opt))
                                <div class="col-md-6" wire:key="fbs-opt-{{ $nodeId }}-{{ $oIdx }}">
                                    <div class="input-group input-group-sm">
                                        <input type="text" class="form-control fbs-input-surface"
                                            placeholder="Label Opsi"
                                            wire:model="sections.{{ $path }}.options.{{ $oIdx }}.label"
                                            @disabled(! $canManage)>
                                        <input type="text" class="form-control font-monospace fbs-input-surface"
                                            placeholder="value"
                                            wire:model="sections.{{ $path }}.options.{{ $oIdx }}.value"
                                            @disabled(! $canManage)>
                                        @if ($canManage)
                                            <button type="button" class="btn btn-outline-danger"
                                                wire:click="removeFieldOption('{{ $path }}', {{ $oIdx }})"
                                                wire:loading.attr="disabled"
                                                wire:target="removeFieldOption('{{ $path }}', {{ $oIdx }})"
                                                title="Hapus opsi">
                                                <span wire:loading.remove wire:target="removeFieldOption('{{ $path }}', {{ $oIdx }})"><em class="icon ni ni-cross"></em></span>
                                                <span wire:loading wire:target="removeFieldOption('{{ $path }}', {{ $oIdx }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    @if ($canManage)
                        <div class="row g-2 align-items-end mt-2 pt-2 border-top">
                            <div class="col-md-7">
                                <label class="form-label fs-11px text-muted mb-1">Tambah Cepat Banyak Opsi (pisahkan dengan koma)</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" class="form-control fbs-input-surface"
                                        wire:model="bulkOptionsMap.{{ $pathHash }}"
                                        placeholder="misal: Ya, Tidak atau KTP, KK, SIM">
                                    <button type="button" class="btn btn-outline-primary"
                                        wire:click="importBulkOptions('{{ $path }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="importBulkOptions('{{ $path }}')">
                                        <span wire:loading.remove wire:target="importBulkOptions('{{ $path }}')">Tambahkan</span>
                                        <span wire:loading wire:target="importBulkOptions('{{ $path }}')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fs-11px text-muted mb-1 d-inline-flex align-items-center gap-1">
                                    <span>Cascading <code>depends_on</code> (Opsional)</span>
                                    <x-custom.tooltip-hint text="Saring pilihan dropdown ini secara bertingkat mengikuti jawaban pada field lain." />
                                </label>
                                <x-custom.forms.select2
                                    :model="'sections.' . $path . '.depends_on'"
                                    label="Field Induk"
                                    placeholder="Tidak bergantung field lain..."
                                    :data="$dependsOnOptions"
                                    :allow-clear="true"
                                    :is-live="false"
                                    :disabled="! $canManage" />
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- Upload Limit (Only for file/image/photo) --}}
        @if ($isFileField)
            <div class="col-md-6">
                <div class="form-group mb-0">
                    <label class="form-label text-soft fs-12px fw-semibold mb-1">
                        Batas Maksimal Jumlah Berkas <span class="text-danger">*</span>
                    </label>
                    <div class="input-group input-group-sm">
                        <input type="number" min="1" max="10" class="form-control fbs-input-surface"
                            wire:model="sections.{{ $path }}.layout_config.max_files"
                            placeholder="1"
                            @disabled(! $canManage)>
                        <span class="input-group-text fs-12px">Berkas</span>
                    </div>
                    <span class="fs-11px text-muted">Contoh: 1 (hanya 1 file), 2 (bisa 2 file), dst.</span>
                </div>
            </div>
        @endif
    </div>

    {{-- Lazy-Mount Trigger for Pengaturan Lanjutan (0 DOM nodes & 0 Select2 when closed!) --}}
    <div class="mt-3 pt-2.5 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
        <button type="button"
            class="btn btn-xs rounded-pill px-3 {{ ($hasAdvancedActive || $isAdvancedOpen) ? 'btn-outline-primary' : 'btn-outline-secondary' }}"
            wire:click="toggleAdvancedPanel('{{ $nodeId }}')"
            wire:loading.attr="disabled"
            wire:target="toggleAdvancedPanel('{{ $nodeId }}')"
            aria-expanded="{{ $isAdvancedOpen ? 'true' : 'false' }}">
            <span wire:loading.remove wire:target="toggleAdvancedPanel('{{ $nodeId }}')">
                <em class="icon ni {{ $isAdvancedOpen ? 'ni-chevron-up' : 'ni-setting' }}"></em>
                <span class="ms-1">Pengaturan Lanjutan (Validasi, Kondisi &amp; Metadata)</span>
                @if ($hasAdvancedActive)
                    <span class="fbs-tab-dot"></span>
                @endif
            </span>
            <span wire:loading wire:target="toggleAdvancedPanel('{{ $nodeId }}')" style="display: none;">
                <span class="spinner-border spinner-border-sm me-1"></span>Memuat pengaturan...
            </span>
        </button>

        @if (! $isRepeaterField && ! $isLayoutField && $canManage)
            <button type="button"
                class="btn btn-xs btn-outline-secondary rounded-pill px-3"
                wire:click="addChildField('{{ $path }}', 'text')"
                wire:loading.attr="disabled"
                wire:target="addChildField('{{ $path }}', 'text')"
                title="Jadikan field ini sebagai repeater / container yang memiliki sub-field bersarang di dalamnya">
                <span wire:loading.remove wire:target="addChildField('{{ $path }}', 'text')">
                    <em class="icon ni ni-plus-circle me-1"></em>Jadikan Nested (Tambah Sub-Field)
                </span>
                <span wire:loading wire:target="addChildField('{{ $path }}', 'text')" style="display: none;">
                    <span class="spinner-border spinner-border-sm me-1"></span>Memproses...
                </span>
            </button>
        @endif
    </div>

    {{-- Expanded Advanced Settings Panel (Rendered ONLY when open!) --}}
    @if ($isAdvancedOpen)
        <div class="mt-3 p-3 rounded-3 border fbs-subpanel">
            <div class="fbs-inspector-tabs d-inline-flex gap-1 mb-3">
                <button type="button" class="fbs-insp-tab" :class="{ 'is-active': advTab === 'meta' }" @click="advTab = 'meta'">
                    <em class="icon ni ni-info me-1"></em>Metadata &amp; Keamanan
                </button>
                @if (! $isLayoutField)
                    <button type="button" class="fbs-insp-tab" :class="{ 'is-active': advTab === 'validation' }" @click="advTab = 'validation'">
                        <em class="icon ni ni-shield-check me-1"></em>Validasi
                    </button>
                @endif
                <button type="button" class="fbs-insp-tab" :class="{ 'is-active': advTab === 'logic' }" @click="advTab = 'logic'">
                    <em class="icon ni ni-branch me-1"></em>Logika Kondisional
                    @if ($condCount > 0)
                        <span class="fbs-tab-dot"></span>
                    @endif
                </button>
            </div>

            {{-- Adv Tab 1: Metadata & Security --}}
            <div x-show="advTab === 'meta'">
                <div class="row g-3">
                    @if (! $isLayoutField)
                        <div class="col-md-6">
                            <label class="form-label fs-12px fw-semibold text-dark mb-1">Placeholder</label>
                            <input type="text" class="form-control form-control-sm fbs-input-surface"
                                wire:model="sections.{{ $path }}.placeholder"
                                placeholder="Contoh isian di dalam kolom..."
                                @disabled(! $canManage)>
                        </div>
                    @endif
                    <div class="{{ $isLayoutField ? 'col-12' : 'col-md-6' }}">
                        <label class="form-label fs-12px fw-semibold text-dark mb-1">Keterangan / Petunjuk Pengisian</label>
                        <input type="text" class="form-control form-control-sm fbs-input-surface"
                            wire:model="sections.{{ $path }}.input_desc"
                            placeholder="Catatan kecil di bawah input untuk membantu pemohon..."
                            @disabled(! $canManage)>
                    </div>

                    @if (! $isLayoutField)
                        <div class="col-12 d-flex flex-wrap gap-4 pt-1">
                            <div class="form-check form-switch d-inline-flex align-items-center gap-1.5 mb-0">
                                <input class="form-check-input" type="checkbox" id="fbs-srch-{{ $pathHash }}"
                                    wire:model="sections.{{ $path }}.is_searchable"
                                    @disabled(! $canManage)>
                                <label class="form-check-label small" for="fbs-srch-{{ $pathHash }}">Searchable (Terindeks di Pencarian &amp; Laporan)</label>
                            </div>
                            <div class="form-check form-switch d-inline-flex align-items-center gap-1.5 mb-0">
                                <input class="form-check-input" type="checkbox" id="fbs-sens-{{ $pathHash }}"
                                    wire:model="sections.{{ $path }}.is_sensitive"
                                    @disabled(! $canManage)>
                                <label class="form-check-label small text-danger fw-semibold" for="fbs-sens-{{ $pathHash }}">Data Sensitif (Masking PII &amp; Log Audit)</label>
                            </div>
                        </div>
                    @endif

                    <div class="col-12 fs-11px text-muted">
                        <em class="icon ni ni-shield-check text-success me-1"></em>UUID Stabil: <code class="user-select-all">{{ $field['field_uuid'] ?? '-' }}</code>
                    </div>
                </div>
            </div>

            {{-- Adv Tab 2: Contextual Validation Configurator (Deferred Zero-Lag) --}}
            @if (! $isLayoutField)
                <div x-show="advTab === 'validation'" x-cloak>
                    <div class="d-flex flex-wrap gap-3 mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="val-uniq-{{ $pathHash }}"
                                wire:model="sections.{{ $path }}.validation.unique_in_form" @disabled(! $canManage)>
                            <label class="form-check-label small" for="val-uniq-{{ $pathHash }}">Unik di Form</label>
                        </div>
                        @if ($isNumericOrText)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="val-num-{{ $pathHash }}"
                                    wire:model="sections.{{ $path }}.validation.numeric" @disabled(! $canManage)>
                                <label class="form-check-label small" for="val-num-{{ $pathHash }}">Numeric</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="val-int-{{ $pathHash }}"
                                    wire:model="sections.{{ $path }}.validation.integer" @disabled(! $canManage)>
                                <label class="form-check-label small" for="val-int-{{ $pathHash }}">Integer</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="val-dec-{{ $pathHash }}"
                                    wire:model="sections.{{ $path }}.validation.decimal" @disabled(! $canManage)>
                                <label class="form-check-label small" for="val-dec-{{ $pathHash }}">Decimal</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="val-eml-{{ $pathHash }}"
                                    wire:model="sections.{{ $path }}.validation.email" @disabled(! $canManage)>
                                <label class="form-check-label small" for="val-eml-{{ $pathHash }}">Email</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="val-url-{{ $pathHash }}"
                                    wire:model="sections.{{ $path }}.validation.url" @disabled(! $canManage)>
                                <label class="form-check-label small" for="val-url-{{ $pathHash }}">URL</label>
                            </div>
                        @endif
                    </div>

                    <div class="row g-2">
                        @if ($isNumericOrText)
                            <div class="col-6 col-md-3">
                                <label class="form-label fs-11px mb-1">Min</label>
                                <input type="text" class="form-control form-control-sm fbs-input-surface"
                                    wire:model="sections.{{ $path }}.validation.min" placeholder="e.g. 3" @disabled(! $canManage)>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label fs-11px mb-1">Max</label>
                                <input type="text" class="form-control form-control-sm fbs-input-surface"
                                    wire:model="sections.{{ $path }}.validation.max" placeholder="e.g. 100" @disabled(! $canManage)>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label fs-11px mb-1">Digits</label>
                                <input type="number" class="form-control form-control-sm fbs-input-surface"
                                    wire:model="sections.{{ $path }}.validation.digits" placeholder="e.g. 16" @disabled(! $canManage)>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label fs-11px mb-1">Regex</label>
                                <input type="text" class="form-control form-control-sm font-monospace fbs-input-surface"
                                    wire:model="sections.{{ $path }}.validation.regex" placeholder="/^[A-Z0-9]+$/" @disabled(! $canManage)>
                            </div>
                        @endif

                        @if ($isDateField)
                            <div class="col-md-6">
                                <label class="form-label fs-11px mb-1">Date After</label>
                                <input type="text" class="form-control form-control-sm fbs-input-surface"
                                    wire:model="sections.{{ $path }}.validation.date_after" placeholder="today / YYYY-MM-DD" @disabled(! $canManage)>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-11px mb-1">Date Before</label>
                                <input type="text" class="form-control form-control-sm fbs-input-surface"
                                    wire:model="sections.{{ $path }}.validation.date_before" placeholder="today / YYYY-MM-DD" @disabled(! $canManage)>
                            </div>
                        @endif

                        @if ($isFileField)
                            <div class="col-md-6">
                                <label class="form-label fs-11px mb-1">MIME Types</label>
                                <input type="text" class="form-control form-control-sm fbs-input-surface"
                                    wire:model="sections.{{ $path }}.validation.mimes" placeholder="pdf,jpg,png" @disabled(! $canManage)>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-11px mb-1">Max Size (KB)</label>
                                <input type="number" class="form-control form-control-sm fbs-input-surface"
                                    wire:model="sections.{{ $path }}.validation.max_size" placeholder="2048" @disabled(! $canManage)>
                            </div>
                        @endif

                        <div class="col-md-5">
                            <label class="form-label fs-11px mb-1">Whitelist <code>in:</code> (pisahkan koma)</label>
                            <input type="text" class="form-control form-control-sm fbs-input-surface"
                                wire:model="sections.{{ $path }}.validation.in_options" placeholder="Ya,Tidak" @disabled(! $canManage)>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label fs-11px mb-1">Compiled Rules String (Laravel)</label>
                            <input type="text" class="form-control form-control-sm font-monospace fbs-input-surface"
                                wire:model="sections.{{ $path }}.rules" @disabled(! $canManage)>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Adv Tab 3: Conditional Logic --}}
            <div x-show="advTab === 'logic'" x-cloak>
                @include('livewire.components.form-builder.conditional-logic-editor', [
                    'targetPath' => $path,
                    'conditions' => $field['custom_conditions'] ?? [],
                    'fieldKeys' => $cachedAllFieldKeys ?? $this->allFieldKeys,
                    'canManage' => $canManage,
                    'modelPrefix' => "sections.{$path}.custom_conditions",
                ])
            </div>
        </div>
    @endif

    {{-- Recursive Nested Sub-Fields Box (Modern Frosted Container) --}}
    @if ($isRepeaterField || ! empty($children))
        <div class="mt-4 p-3 p-md-3.5 fbs-nested-box">
            <div class="d-flex align-items-center justify-content-between mb-3 pb-2.5 border-bottom flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="fbs-nested-orb">
                        <em class="icon ni ni-git-commit fs-5"></em>
                    </div>
                    <div>
                        <strong class="text-dark fs-13px d-block">Sub-Field Bersarang di "{{ $fieldLabel }}"</strong>
                        <span class="fs-11px text-muted">Field anak ini akan berulang (repeater) atau tersimpan sebagai sub-objek/array</span>
                    </div>
                </div>

                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="d-inline-flex align-items-center gap-1">
                        <input type="number" min="0" class="form-control form-control-xs fbs-input-surface" style="width: 78px;"
                            wire:model="sections.{{ $path }}.min_rows"
                            placeholder="Min"
                            title="Minimal baris"
                            @disabled(! $canManage)>
                        <input type="number" min="1" class="form-control form-control-xs fbs-input-surface" style="width: 78px;"
                            wire:model="sections.{{ $path }}.max_rows"
                            placeholder="Max"
                            title="Maksimal baris"
                            @disabled(! $canManage)>
                    </div>

                    @if ($canManage)
                        <button type="button"
                            class="btn btn-xs btn-primary shadow-xs rounded-pill px-3"
                            wire:click="addChildField('{{ $path }}', 'text')"
                            wire:loading.attr="disabled"
                            wire:target="addChildField('{{ $path }}', 'text')">
                            <span wire:loading.remove wire:target="addChildField('{{ $path }}', 'text')">
                                <em class="icon ni ni-plus me-1"></em>Tambah Sub-Field
                            </span>
                            <span wire:loading wire:target="addChildField('{{ $path }}', 'text')" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1"></span>Menambah...
                            </span>
                        </button>
                    @endif
                </div>
            </div>

            @forelse ($children as $cIdx => $child)
                @include('livewire.components.form-builder.canvas-field-node', [
                    'field' => $child,
                    'path' => "{$path}.children.{$cIdx}",
                    'sectionIndex' => $sectionIndex,
                    'fieldIndex' => $cIdx,
                    'siblingCount' => count($children),
                    'level' => $level + 1,
                    'canManage' => $canManage,
                    'widthOptions' => $widthOptions,
                    'fieldTypeOptions' => $fieldTypeOptions ?? $this->fieldTypeSelectOptions,
                    'cachedAllFieldKeys' => $cachedAllFieldKeys ?? [],
                ])
            @empty
                <div class="text-center text-muted p-4 fbs-field-surface rounded border border-dashed">
                    <em class="icon ni ni-layers fs-2 text-soft d-block mb-1"></em>
                    <span class="fs-12px">Belum ada sub-field bersarang di dalam <strong>{{ $fieldLabel }}</strong>.</span>
                    @if ($canManage)
                        <div class="mt-2">
                            <button type="button"
                                class="btn btn-xs btn-outline-primary rounded-pill px-3"
                                wire:click="addChildField('{{ $path }}', 'text')"
                                wire:loading.attr="disabled"
                                wire:target="addChildField('{{ $path }}', 'text')">
                                <span wire:loading.remove wire:target="addChildField('{{ $path }}', 'text')">
                                    <em class="icon ni ni-plus me-1"></em>Tambah Sub-Field Pertama
                                </span>
                                <span wire:loading wire:target="addChildField('{{ $path }}', 'text')" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1"></span>Menambah...
                                </span>
                            </button>
                        </div>
                    @endif
                </div>
            @endforelse
        </div>
    @endif
</div>
