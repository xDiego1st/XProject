@php
    $depth = $depth ?? 1;
    $colors = ['primary', 'warning', 'info', 'success', 'secondary', 'danger'];
    $colorClass = $colors[$depth % count($colors)];
@endphp

<div class="mt-3 p-3 schema-field-card rounded border border-dashed ms-{{ $depth > 1 ? '3' : '0' }} border-{{ $colorClass }}">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="d-flex align-items-center gap-2">
            <em class="icon ni ni-git-commit text-{{ $colorClass }} fs-5"></em>
            <strong class="text-{{ $colorClass }} fs-13px">Nested Fields (Tingkat {{ $depth }})</strong>
            <span class="badge bg-{{ $colorClass }}-dim fs-11px">{{ count($field['children'] ?? []) }} Kolom</span>
        </div>
        <button type="button"
            class="btn btn-xs btn-outline-{{ $colorClass }} d-inline-flex align-items-center gap-1"
            wire:click="addNestedField('{{ $path }}')"
            wire:loading.attr="disabled"
            wire:target="addNestedField('{{ $path }}')">
            <span wire:loading.remove wire:target="addNestedField('{{ $path }}')">
                <em class="icon ni ni-plus me-1"></em>Tambah Field
            </span>
            <span wire:loading wire:target="addNestedField('{{ $path }}')" style="display: none;">
                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menambah...
            </span>
        </button>
    </div>

    @forelse ($field['children'] ?? [] as $cIdx => $child)
        <div class="schema-panel-soft p-2 rounded border mb-2 position-relative"
            wire:key="child-{{ $path }}-{{ $child['id'] ?? $cIdx }}">
            <div class="row g-2 align-items-center">
                <div class="col-md-3">
                    <label class="form-label fs-11px text-soft mb-1">Key</label>
                    <input type="text" class="form-control form-control-sm"
                        wire:model.live.debounce.500ms="{{ $path }}.children.{{ $cIdx }}.name"
                        placeholder="misal: nama_field" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fs-11px text-soft mb-1">Label</label>
                    <input type="text" class="form-control form-control-sm"
                        wire:model.live.debounce.500ms="{{ $path }}.children.{{ $cIdx }}.label"
                        placeholder="misal: Nama Field" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label fs-11px text-soft mb-1">Tipe</label>
                    <x-custom.forms.select2
                        model="{{ $path }}.children.{{ $cIdx }}.type"
                        label="Tipe"
                        :data="$tipeChildFieldOptions ?? []"
                        :allowClear="false" />
                </div>
                <div class="col-md-3">
                    <label class="form-label fs-11px text-soft mb-1">Pilihan (ops)</label>
                    <input type="text" class="form-control form-control-sm"
                        wire:model.live.debounce.500ms="{{ $path }}.children.{{ $cIdx }}.options"
                        placeholder="misal: Ya, Tidak">
                </div>
                <div class="col-md-1 text-end pt-3">
                    <button type="button"
                        class="btn btn-icon btn-xs btn-outline-danger"
                        wire:click="removeNestedField('{{ $path }}', {{ $cIdx }})"
                        wire:loading.attr="disabled"
                        wire:target="removeNestedField('{{ $path }}', {{ $cIdx }})"
                        title="Hapus Field">
                        <em class="icon ni ni-trash"></em>
                    </button>
                </div>
            </div>

            @if ((isset($child['type']) && in_array($child['type'], ['json', 'repeater'], true)) || ! empty($child['children']))
                @include('livewire.system.dinamis-form.service.partials.field-recursive', [
                    'field' => $child,
                    'path' => $path . '.children.' . $cIdx,
                    'depth' => $depth + 1,
                ])
            @else
                <div class="mt-2">
                    <button type="button"
                        class="btn btn-xs btn-outline-secondary d-inline-flex align-items-center gap-1"
                        wire:click="addNestedField('{{ $path }}.children.{{ $cIdx }}')"
                        wire:loading.attr="disabled"
                        wire:target="addNestedField('{{ $path }}.children.{{ $cIdx }}')">
                        <span wire:loading.remove wire:target="addNestedField('{{ $path }}.children.{{ $cIdx }}')">
                            <em class="icon ni ni-plus-circle me-1"></em>Jadikan Nested
                        </span>
                        <span wire:loading wire:target="addNestedField('{{ $path }}.children.{{ $cIdx }}')" style="display: none;">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                        </span>
                    </button>
                </div>
            @endif
        </div>
    @empty
        <div class="text-center text-muted p-2 fs-12px">
            <em>Belum ada field bersarang.</em>
        </div>
    @endforelse
</div>
