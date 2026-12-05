@props([
    'targetPath',
    'conditions' => [],
    'fieldKeys' => [],
    'canManage' => false,
    'modelPrefix' => '',
])

@php
    $actionOptions = [
        ['value' => 'show', 'label' => 'Tampilkan (Show)'],
        ['value' => 'hide', 'label' => 'Sembunyikan (Hide)'],
        ['value' => 'enable', 'label' => 'Aktifkan (Enable)'],
        ['value' => 'disable', 'label' => 'Nonaktifkan (Disable)'],
        ['value' => 'require_when', 'label' => 'Wajib Jika (Require When)'],
    ];

    $logicOptions = [
        ['value' => 'AND', 'label' => 'AND (Semua syarat terpenuhi)'],
        ['value' => 'OR', 'label' => 'OR (Salah satu syarat terpenuhi)'],
    ];

    $operatorOptions = [
        ['value' => '=', 'label' => '= (Sama dengan)'],
        ['value' => '!=', 'label' => '!= (Tidak sama)'],
        ['value' => 'contains', 'label' => 'Mengandung (contains)'],
        ['value' => 'in', 'label' => 'Salah satu dari (in)'],
        ['value' => 'not_in', 'label' => 'Bukan dari (not_in)'],
        ['value' => '>', 'label' => '> (Lebih besar)'],
        ['value' => '<', 'label' => '< (Lebih kecil)'],
        ['value' => '>=', 'label' => '>= (Min)'],
        ['value' => '<=', 'label' => '<= (Max)'],
        ['value' => 'empty', 'label' => 'Kosong (empty)'],
        ['value' => 'not_empty', 'label' => 'Terisi (not_empty)'],
    ];

    $targetHash = md5((string) $targetPath);
@endphp

<div class="fbs-subpanel border rounded-3 p-2.5">
    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
        <span class="small fw-bold text-dark d-inline-flex align-items-center gap-1">
            <em class="icon ni ni-branch text-warning"></em>
            <span>Logika Kondisional (AND / OR)</span>
            <x-custom.tooltip-hint text="Tampilkan, sembunyikan, atau wajibkan bagian/pertanyaan ini secara otomatis berdasarkan jawaban pada pertanyaan lain." />
        </span>
        @if ($canManage)
            <button type="button"
                class="btn btn-xs btn-outline-warning rounded-pill px-2.5"
                wire:click="addConditionGroup('{{ $targetPath }}', 'show', 'AND')"
                wire:loading.attr="disabled"
                wire:target="addConditionGroup('{{ $targetPath }}', 'show', 'AND')">
                <span wire:loading.remove wire:target="addConditionGroup('{{ $targetPath }}', 'show', 'AND')"><em class="icon ni ni-plus me-1"></em>Grup</span>
                <span wire:loading wire:target="addConditionGroup('{{ $targetPath }}', 'show', 'AND')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
            </button>
        @endif
    </div>

    @forelse ((array) $conditions as $gIdx => $group)
        <div class="fbs-cond-group border rounded-3 p-2.5 mb-2" wire:key="fbs-cond-grp-{{ $targetHash }}-{{ $gIdx }}">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                <span class="badge fbs-chip-warning rounded-pill">Grup #{{ $gIdx + 1 }}</span>
                @if ($canManage)
                    <button type="button"
                        class="btn btn-xs btn-icon btn-outline-danger flex-shrink-0"
                        wire:click="removeConditionGroup('{{ $targetPath }}', {{ $gIdx }})"
                        wire:loading.attr="disabled"
                        wire:target="removeConditionGroup('{{ $targetPath }}', {{ $gIdx }})"
                        title="Hapus Grup Kondisi">
                        <span wire:loading.remove wire:target="removeConditionGroup('{{ $targetPath }}', {{ $gIdx }})"><em class="icon ni ni-trash"></em></span>
                        <span wire:loading wire:target="removeConditionGroup('{{ $targetPath }}', {{ $gIdx }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                    </button>
                @endif
            </div>

            <div class="row g-2 mb-2.5">
                <div class="col-6">
                    <label class="form-label fs-11px text-muted mb-0.5">Aksi</label>
                    <x-custom.forms.select2
                        :model="$modelPrefix . '.' . $gIdx . '.action'"
                        label="Aksi Kondisi"
                        placeholder="Pilih Aksi..."
                        :data="$actionOptions"
                        :allow-clear="false"
                        :is-live="false"
                        :disabled="! $canManage" />
                </div>
                <div class="col-6">
                    <label class="form-label fs-11px text-muted mb-0.5">Hubungan Syarat</label>
                    <x-custom.forms.select2
                        :model="$modelPrefix . '.' . $gIdx . '.logic_operator'"
                        label="Operator Logika"
                        placeholder="Pilih Logika..."
                        :data="$logicOptions"
                        :allow-clear="false"
                        :is-live="false"
                        :disabled="! $canManage" />
                </div>
            </div>

            <div class="d-flex flex-column gap-2">
                @foreach ((array) ($group['rules'] ?? []) as $rIdx => $rule)
                    @php
                        $isEmptyOperator = in_array($rule['operator'] ?? '', ['empty', 'not_empty'], true);
                    @endphp
                    <div class="fbs-cond-rule rounded-2 border p-2"
                        x-data="fbsConditionRule('{{ $modelPrefix }}.{{ $gIdx }}.rules.{{ $rIdx }}.operator', {{ $isEmptyOperator ? 'true' : 'false' }})"
                        wire:key="fbs-cond-rule-{{ $targetHash }}-{{ $gIdx }}-{{ $rIdx }}">
                        <div class="d-flex align-items-center justify-content-between mb-1.5">
                            <span class="fs-11px fw-semibold text-muted">Syarat #{{ $rIdx + 1 }}</span>
                            @if ($canManage)
                                <button type="button"
                                    class="btn btn-xs btn-link text-danger p-0"
                                    wire:click="removeConditionRule('{{ $targetPath }}', {{ $gIdx }}, {{ $rIdx }})"
                                    wire:loading.attr="disabled"
                                    wire:target="removeConditionRule('{{ $targetPath }}', {{ $gIdx }}, {{ $rIdx }})"
                                    title="Hapus Syarat">
                                    <span wire:loading.remove wire:target="removeConditionRule('{{ $targetPath }}', {{ $gIdx }}, {{ $rIdx }})"><em class="icon ni ni-cross"></em></span>
                                    <span wire:loading wire:target="removeConditionRule('{{ $targetPath }}', {{ $gIdx }}, {{ $rIdx }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                </button>
                            @endif
                        </div>

                        <div class="row g-2 align-items-center">
                            <div class="col-md-5">
                                <x-custom.forms.select2
                                    :model="$modelPrefix . '.' . $gIdx . '.rules.' . $rIdx . '.target_field'"
                                    label="Field Pembanding"
                                    placeholder="Pilih Field Target..."
                                    :data="$fieldKeys"
                                    :allow-clear="true"
                                    :is-live="false"
                                    :disabled="! $canManage" />
                            </div>
                            <div class="col-md-3">
                                <x-custom.forms.select2
                                    :model="$modelPrefix . '.' . $gIdx . '.rules.' . $rIdx . '.operator'"
                                    label="Operator"
                                    placeholder="Operator..."
                                    :data="$operatorOptions"
                                    :allow-clear="false"
                                    :is-live="false"
                                    :disabled="! $canManage" />
                            </div>
                            <div class="col-md-4">
                                <input type="text"
                                    class="form-control fbs-input-surface"
                                    placeholder="Nilai pembanding..."
                                    wire:model="{{ $modelPrefix }}.{{ $gIdx }}.rules.{{ $rIdx }}.value"
                                    :disabled="{{ $canManage ? 'isEmptyOp' : 'true' }}">
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($canManage)
                <button type="button"
                    class="btn btn-xs btn-outline-secondary rounded-pill mt-2"
                    wire:click="addConditionRule('{{ $targetPath }}', {{ $gIdx }})"
                    wire:loading.attr="disabled"
                    wire:target="addConditionRule('{{ $targetPath }}', {{ $gIdx }})">
                    <span wire:loading.remove wire:target="addConditionRule('{{ $targetPath }}', {{ $gIdx }})"><em class="icon ni ni-plus me-1"></em>Tambah Syarat</span>
                    <span wire:loading wire:target="addConditionRule('{{ $targetPath }}', {{ $gIdx }})" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Menambah...</span>
                </button>
            @endif
        </div>
    @empty
        <div class="fs-12px text-muted py-1">
            Belum ada aturan kondisional — elemen ini selalu tampil secara default.
        </div>
    @endforelse
</div>
