@props([
    'targetPath',
    'conditions' => [],
    'fieldKeys' => [],
    'canManage' => false,
    'modelPrefix' => '',
])

<div class="border rounded-3 p-2.5 df-subpanel">
    <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="small fw-bold text-dark">
            <em class="icon ni ni-branch text-warning me-1"></em>Logika Kondisional (AND / OR)
        </span>
        @if ($canManage)
            <button type="button"
                class="btn btn-xs btn-outline-warning"
                wire:click="addConditionGroup('{{ $targetPath }}', 'show', 'AND')"
                wire:loading.attr="disabled"
                wire:target="addConditionGroup">
                <span wire:loading.remove wire:target="addConditionGroup"><em class="icon ni ni-plus"></em> Grup</span>
                <span wire:loading wire:target="addConditionGroup" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
            </button>
        @endif
    </div>

    @forelse ((array) $conditions as $gIdx => $group)
        <div class="border rounded-2 p-2 mb-2 df-builder-card" wire:key="cond-grp-{{ md5($targetPath) }}-{{ $gIdx }}">
            <div class="d-flex align-items-center justify-content-between gap-1 mb-2">
                <div class="d-flex align-items-center gap-1 flex-grow-1">
                    <div class="flex-grow-1" wire:ignore wire:key="cond-act-{{ md5($targetPath) }}-{{ $gIdx }}">
                        <select class="form-select form-select-xs df-inspector-select2"
                            data-search="on"
                            wire:model.live="{{ $modelPrefix }}.{{ $gIdx }}.action"
                            @disabled(! $canManage)>
                            <option value="show">Show (Tampilkan)</option>
                            <option value="hide">Hide (Sembunyikan)</option>
                            <option value="enable">Enable (Aktifkan)</option>
                            <option value="disable">Disable (Nonaktifkan)</option>
                            <option value="require_when">Require When (Wajib Jika)</option>
                        </select>
                    </div>
                    <div class="flex-grow-1" wire:ignore wire:key="cond-op-{{ md5($targetPath) }}-{{ $gIdx }}">
                        <select class="form-select form-select-xs df-inspector-select2"
                            data-search="on"
                            wire:model.live="{{ $modelPrefix }}.{{ $gIdx }}.logic_operator"
                            @disabled(! $canManage)>
                            <option value="AND">AND (Semua)</option>
                            <option value="OR">OR (Salah Satu)</option>
                        </select>
                    </div>
                </div>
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

            @foreach ((array) ($group['rules'] ?? []) as $rIdx => $rule)
                <div class="row g-1 mb-1.5 align-items-center" wire:key="cond-rule-{{ md5($targetPath) }}-{{ $gIdx }}-{{ $rIdx }}">
                    <div class="col-4">
                        <div wire:ignore wire:key="cond-tgt-{{ md5($targetPath . '|' . $gIdx . '|' . $rIdx . '|' . json_encode($fieldKeys)) }}">
                            <select class="form-select form-select-xs df-inspector-select2"
                                data-search="on"
                                wire:model.live="{{ $modelPrefix }}.{{ $gIdx }}.rules.{{ $rIdx }}.target_field"
                                @disabled(! $canManage)>
                                <option value="">-- Target --</option>
                                @foreach ($fieldKeys as $fk)
                                    <option value="{{ $fk['value'] }}">{{ $fk['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-3">
                        <div wire:ignore wire:key="cond-opr-{{ md5($targetPath) }}-{{ $gIdx }}-{{ $rIdx }}">
                            <select class="form-select form-select-xs df-inspector-select2"
                                data-search="on"
                                wire:model.live="{{ $modelPrefix }}.{{ $gIdx }}.rules.{{ $rIdx }}.operator"
                                @disabled(! $canManage)>
                                <option value="=">=</option>
                                <option value="!=">!=</option>
                                <option value="in">in</option>
                                <option value="not_in">not_in</option>
                                <option value=">">&gt;</option>
                                <option value="<">&lt;</option>
                                <option value=">=">&gt;=</option>
                                <option value="<=">&lt;=</option>
                                <option value="empty">empty</option>
                                <option value="not_empty">not_empty</option>
                                <option value="contains">contains</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-4">
                        <input type="text"
                            class="form-control form-control-xs"
                            placeholder="Nilai..."
                            wire:model.live.debounce.300ms="{{ $modelPrefix }}.{{ $gIdx }}.rules.{{ $rIdx }}.value"
                            @disabled(! $canManage || in_array($rule['operator'] ?? '', ['empty', 'not_empty'], true))>
                    </div>
                    <div class="col-1 text-end">
                        @if ($canManage)
                            <button type="button"
                                class="btn btn-xs btn-link text-danger p-0"
                                wire:click="removeConditionRule('{{ $targetPath }}', {{ $gIdx }}, {{ $rIdx }})"
                                wire:loading.attr="disabled"
                                wire:target="removeConditionRule('{{ $targetPath }}', {{ $gIdx }}, {{ $rIdx }})"
                                title="Hapus Aturan">
                                <span wire:loading.remove wire:target="removeConditionRule('{{ $targetPath }}', {{ $gIdx }}, {{ $rIdx }})"><em class="icon ni ni-cross"></em></span>
                                <span wire:loading wire:target="removeConditionRule('{{ $targetPath }}', {{ $gIdx }}, {{ $rIdx }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach

            @if ($canManage)
                <button type="button"
                    class="btn btn-xs btn-outline-secondary mt-1"
                    wire:click="addConditionRule('{{ $targetPath }}', {{ $gIdx }})"
                    wire:loading.attr="disabled"
                    wire:target="addConditionRule('{{ $targetPath }}', {{ $gIdx }})">
                    <span wire:loading.remove wire:target="addConditionRule('{{ $targetPath }}', {{ $gIdx }})"><em class="icon ni ni-plus me-1"></em>Tambah Syarat</span>
                    <span wire:loading wire:target="addConditionRule('{{ $targetPath }}', {{ $gIdx }})" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Menambah...</span>
                </button>
            @endif
        </div>
    @empty
        <div class="small text-muted">Belum ada aturan kondisional. Selalu tampil secara default.</div>
    @endforelse
</div>
