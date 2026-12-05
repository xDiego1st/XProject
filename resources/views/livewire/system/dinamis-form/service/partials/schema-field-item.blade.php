@php
    $level = $level ?? 0;
    $borderClasses = [
        0 => 'border-start border-4 border-primary',
        1 => 'border-start border-4 border-info ms-md-3',
        2 => 'border-start border-4 border-warning ms-md-4',
        3 => 'border-start border-4 border-indigo ms-md-4',
        4 => 'border-start border-4 border-teal ms-md-4',
    ];
    $cardClass = $borderClasses[$level] ?? 'border-start border-4 border-secondary ms-md-4';
    $surfaceClass = $level === 1 ? 'schema-panel-soft' : 'schema-field-card';
@endphp

<div class="card card-bordered {{ $surfaceClass }} {{ $cardClass }} p-3 p-md-4 rounded mb-3 shadow-xs position-relative"
    wire:key="field-node-{{ $path }}-{{ $field['id'] ?? uniqid() }}">

    {{-- Header Controls: Level Badge, Required Switch, Delete --}}
    <div class="d-flex align-items-center justify-content-between pb-2 mb-3 border-bottom flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if ($level === 0)
                <span class="badge badge-dim bg-primary rounded-pill px-2 py-1 fs-11px">
                    <em class="icon ni ni-property me-1"></em>Field Utama
                </span>
            @else
                <span class="badge badge-dim bg-info rounded-pill px-2 py-1 fs-11px">
                    <em class="icon ni ni-curve-down-right me-1"></em>Sub-Field Level {{ $level }}
                </span>
            @endif

            @if (! empty($field['required']))
                <span class="badge bg-danger text-white rounded-pill px-2 py-0 fs-10px">Wajib Diisi</span>
            @else
                <span class="badge bg-secondary-dim text-secondary rounded-pill px-2 py-0 fs-10px">Opsional</span>
            @endif

            @if (($field['type'] ?? '') === 'json')
                <span class="badge badge-dim bg-purple rounded-pill px-2 py-0 fs-10px">Nested Container ({{ count($field['children'] ?? []) }} Sub)</span>
            @endif
        </div>

        <div class="d-flex align-items-center gap-3">
            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input"
                    id="req-{{ str_replace('.', '-', $path) }}"
                    wire:model.live="sections.{{ $path }}.required">
                <label class="custom-control-label fw-bold text-soft fs-12px"
                    for="req-{{ str_replace('.', '-', $path) }}">Wajib</label>
            </div>
            <button type="button"
                class="btn btn-icon btn-sm btn-outline-danger rounded-circle"
                wire:click="removeFieldByPath('{{ $path }}')"
                wire:loading.attr="disabled"
                wire:target="removeFieldByPath('{{ $path }}')"
                title="Hapus Field">
                <em class="icon ni ni-trash"></em>
            </button>
        </div>
    </div>

    {{-- Field Configuration Form Grid --}}
    <div class="row g-3">
        <div class="col-md-6">
            <div class="form-group mb-0">
                <label class="form-label text-soft fs-12px mb-1">Key / Nama Variabel <span class="text-danger">*</span></label>
                <div class="form-control-wrap">
                    <input type="text" class="form-control form-control-sm font-monospace"
                        wire:model.live.debounce.500ms="sections.{{ $path }}.name"
                        placeholder="misal: nama_lengkap atau data_pekerjaan" required>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group mb-0">
                <label class="form-label text-soft fs-12px mb-1">Label Pertanyaan <span class="text-danger">*</span></label>
                <div class="form-control-wrap">
                    <input type="text" class="form-control form-control-sm"
                        wire:model.live.debounce.500ms="sections.{{ $path }}.label"
                        placeholder="misal: Nama Lengkap Pemohon" required>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group mb-0">
                <label class="form-label text-soft fs-12px mb-1">Tipe Input Field</label>
                <x-custom.forms.select2
                    model="sections.{{ $path }}.type"
                    label="Tipe Input Field"
                    :data="$tipeFieldOptions"
                    :allowClear="false" />
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group mb-0">
                <label class="form-label text-soft fs-12px mb-1">Lebar Kolom Layout</label>
                <x-custom.forms.select2
                    model="sections.{{ $path }}.class"
                    label="Lebar Kolom Layout"
                    :data="$lebarKolomOptions"
                    :allowClear="false" />
            </div>
        </div>

        @if (in_array($field['type'] ?? '', ['select', 'select2', 'multi_select', 'checkbox', 'radio'], true))
            <div class="col-12">
                <div class="form-group mb-0">
                    <label class="form-label text-soft fs-12px mb-1">
                        Pilihan Dropdown / Opsi (Pisahkan dengan koma)
                    </label>
                    <div class="form-control-wrap">
                        <input type="text" class="form-control form-control-sm schema-input-surface"
                            wire:model.live.debounce.500ms="sections.{{ $path }}.options"
                            placeholder="misal: Ya, Tidak atau Opsi A, Opsi B">
                    </div>
                </div>
            </div>
        @endif

        @if (in_array($field['type'] ?? '', ['file', 'photo', 'camera', 'image'], true))
            <div class="col-md-6">
                <div class="form-group mb-0">
                    <label class="form-label text-soft fs-12px mb-1">
                        Batas Maksimal Jumlah Berkas (Upload Limit) <span class="text-danger">*</span>
                    </label>
                    <div class="form-control-wrap">
                        <div class="input-group input-group-sm">
                            <input type="number" min="1" max="10" class="form-control form-control-sm"
                                wire:model.live.debounce.500ms="sections.{{ $path }}.max_files"
                                placeholder="1">
                            <span class="input-group-text fs-12px">Berkas</span>
                        </div>
                        <span class="fs-11px text-muted">Contoh: 1 (hanya 1 file), 2 (bisa 2 file), dst.</span>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Recursive Nested Sub-Fields Section --}}
    @if (($field['type'] ?? '') === 'json' || ! empty($field['children']))
        <div class="mt-4 p-3 rounded-3 border border-dashed schema-nested-box">
            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <div class="p-1 rounded bg-primary-dim text-primary">
                        <em class="icon ni ni-git-commit fs-5"></em>
                    </div>
                    <div>
                        <strong class="text-primary fs-13px d-block">Sub-Field Bersarang di "{{ $field['label'] ?: ($field['name'] ?: 'Field Ini') }}"</strong>
                        <span class="fs-11px text-muted">Field anak ini akan berulang (repeater) atau tersimpan sebagai sub-objek/array</span>
                    </div>
                </div>
                <div>
                    <button type="button"
                        class="btn btn-xs btn-primary shadow-xs d-inline-flex align-items-center gap-1"
                        wire:click="addChildField('{{ $path }}')"
                        wire:loading.attr="disabled"
                        wire:target="addChildField('{{ $path }}')">
                        <span wire:loading.remove wire:target="addChildField('{{ $path }}')">
                            <em class="icon ni ni-plus me-1"></em>Tambah Sub-Field
                        </span>
                        <span wire:loading wire:target="addChildField('{{ $path }}')" style="display: none;">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menambah...
                        </span>
                    </button>
                </div>
            </div>

            @forelse ($field['children'] ?? [] as $cIdx => $child)
                @include('livewire.system.dinamis-form.service.partials.schema-field-item', [
                    'field' => $child,
                    'path' => "{$path}.children.{$cIdx}",
                    'level' => $level + 1,
                    'tipeFieldOptions' => $tipeFieldOptions,
                    'lebarKolomOptions' => $lebarKolomOptions,
                ])
            @empty
                <div class="text-center text-muted p-4 schema-field-card rounded border border-dashed">
                    <em class="icon ni ni-layers fs-2 text-soft d-block mb-1"></em>
                    <span class="fs-12px">Belum ada sub-field bersarang di dalam <strong>{{ $field['label'] ?: 'field ini' }}</strong>.</span>
                    <div class="mt-2">
                        <button type="button"
                            class="btn btn-xs btn-outline-primary d-inline-flex align-items-center gap-1"
                            wire:click="addChildField('{{ $path }}')"
                            wire:loading.attr="disabled"
                            wire:target="addChildField('{{ $path }}')">
                            <span wire:loading.remove wire:target="addChildField('{{ $path }}')">
                                <em class="icon ni ni-plus me-1"></em>Tambah Sub-Field Pertama
                            </span>
                            <span wire:loading wire:target="addChildField('{{ $path }}')" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menambah...
                            </span>
                        </button>
                    </div>
                </div>
            @endforelse
        </div>
    @else
        <div class="mt-3 pt-2 border-top d-flex justify-content-end">
            <button type="button"
                class="btn btn-xs btn-outline-secondary d-inline-flex align-items-center gap-1"
                wire:click="addChildField('{{ $path }}')"
                wire:loading.attr="disabled"
                wire:target="addChildField('{{ $path }}')"
                title="Jadikan field ini sebagai repeater / JSON yang memiliki kolom-kolom anak di dalamnya">
                <span wire:loading.remove wire:target="addChildField('{{ $path }}')">
                    <em class="icon ni ni-plus-circle me-1"></em>Jadikan Nested (Tambah Sub-Field)
                </span>
                <span wire:loading wire:target="addChildField('{{ $path }}')" style="display: none;">
                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                </span>
            </button>
        </div>
    @endif
</div>
