@props(['model', 'label', 'labelDetail', 'labelOption', 'data', 'viewLabel' => false, 'opt' => false])

<div class="form-group">
    <div class="form-control-wrap">
        @if ($viewLabel)
            <label class="form-label" for="{{ $model }}" data-bs-toggle="tooltip" data-bs-placement="top"
                title="{{ $labelDetail }}">
                {{ $label }}
                @if (!$opt)
                    <span class="text-danger"><em class="icon ni ni-info-i"></em></span>
                @else
                    <span class="text-info"><em class="icon ni ni-info-i"></em></span>
                @endif
            </label>
        @endif
        <div class="input-group" wire:ignore>
            <select class="form-select js-select2" data-placeholder="Select {{ $label }}" data-search="on"
                data-key="{{ $model }}" data-value="{{ old($model, data_get($this, $model)) }}"
                id="{{ $model }}_sb_{{ $this->getId() }}" wire:model.live="{{ $model }}"
                data-csp-selectbox-id="{{ $model }}_sb_{{ $this->getId() }}" data-csp-selectbox-model="{{ $model }}" data-csp-selectbox-defer="true">
                <option value="">Select {{ $label }}</option>
                @foreach ($this->$data as $b)
                    <option value="{{ $b['id'] }}">{{ $b[$labelOption] }}</option>
                @endforeach
            </select>
        </div>
        @error($this->$model)
            <span class="error">{{ $message }}</span>
        @enderror
    </div>
</div>
