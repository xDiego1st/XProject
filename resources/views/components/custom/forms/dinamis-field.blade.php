@props(['field', 'fieldName' => null, 'model', 'isDisable' => false, 'rule' => null, 'isPublic' => false])

@php
    $errors = (isset($errors) && $errors instanceof \Illuminate\Support\ViewErrorBag)
        ? $errors
        : new \Illuminate\Support\ViewErrorBag();

    $actualFieldName = !empty($fieldName)
        ? $fieldName
        : (is_object($field) ? ($field->field_key ?? ($field->name ?? null)) : (is_array($field) ? ($field['field_key'] ?? ($field['name'] ?? null)) : (string) $field));

    if (empty($actualFieldName) && !empty($model)) {
        $modelParts = explode('.', $model);
        $actualFieldName = end($modelParts);
    }

    $shouldShow = !isset($this) || !method_exists($this, 'shouldDisplayField') || $this->shouldDisplayField($actualFieldName ?: $field, $model);
    if (!$isDisable && isset($this) && method_exists($this, 'isFieldDisabled')) {
        $isDisable = (bool) $this->isFieldDisabled((string) $actualFieldName);
    }

    $type = strtolower(trim((string) ($field->type ?? $field->input_type ?? 'text')));
    $placeholder = !empty($field->placeholder) ? $field->placeholder : ($field->label ?? '');
    $isLayoutField = in_array($type, ['heading', 'description_block'], true);
    $isRepeaterType = in_array($type, ['json', 'repeater', 'nested_repeater', 'table_repeater'], true);

    // Normalize options array/string to [{value, label}]
    $rawOptions = $field->data_select ?? ($field->options ?? []);
    $normalizedOptions = [];
    if (is_string($rawOptions) && trim($rawOptions) !== '') {
        foreach (explode(',', $rawOptions) as $optPart) {
            $optTrim = trim($optPart);
            if ($optTrim !== '') {
                $normalizedOptions[] = ['value' => $optTrim, 'label' => $optTrim];
            }
        }
    } elseif (is_array($rawOptions)) {
        $firstKey = array_key_first($rawOptions);
        $isNestedDict = is_string($firstKey) && !is_numeric($firstKey);
        if ($isNestedDict) {
            $normalizedOptions = $rawOptions;
        } else {
            foreach ($rawOptions as $k => $opt) {
                if (is_array($opt)) {
                    $v = (string) ($opt['value'] ?? $opt['id'] ?? $opt['name'] ?? $k);
                    $l = (string) ($opt['label'] ?? $opt['text'] ?? $opt['name'] ?? $v);
                    $normalizedOptions[] = ['value' => $v, 'label' => $l];
                } else {
                    $normalizedOptions[] = ['value' => (string) $opt, 'label' => (string) $opt];
                }
            }
        }
    }

    // Dynamic reactivity detection
    $isFieldReactive = false;
    if (is_object($field)) {
        $isFieldReactive = (bool) ($field->is_reactive ?? ($field->layout_config['is_reactive'] ?? ($field->layout_config['is_live'] ?? false)));
    } elseif (is_array($field)) {
        $isFieldReactive = (bool) ($field['is_reactive'] ?? ($field['layout_config']['is_reactive'] ?? ($field['layout_config']['is_live'] ?? false)));
    }
    if (!empty($field->depends_on)) {
        $isFieldReactive = true;
    }
    if (!$isFieldReactive && isset($this) && method_exists($this, 'isReactiveField')) {
        $isFieldReactive = (bool) $this->isReactiveField((string) $actualFieldName);
    }

    $sanitizedIdBase = str_replace(['.', '[', ']'], '_', (string) $model);
@endphp

@if ($shouldShow)
<div {{ $attributes->merge(['class' => trim(($field->class ?? 'mb-3 col-12') . ' dinamis-field-col')]) }}>
    <div class="form-group dinamis-form-group">

        @if ($type === 'heading')
            <div class="df-heading-block border-bottom pb-2 mb-2 mt-1">
                <h6 class="fw-bold text-dark mb-0">{{ $field->label ?? $actualFieldName }}</h6>
                @if (!empty($field->desc))
                    <p class="small text-muted mb-0 mt-1">{{ $field->desc }}</p>
                @endif
            </div>
        @elseif ($type === 'description_block')
            <div class="alert alert-light border df-desc-block rounded-3 mb-2 py-2.5 px-3">
                @if (!empty($field->label))
                    <div class="fw-bold text-dark small mb-1">{{ $field->label }}</div>
                @endif
                <div class="small text-muted mb-0">{{ $field->desc ?: ($field->placeholder ?? '') }}</div>
            </div>
        @else
            @if (!$isRepeaterType)
                <label class="form-label dinamis-form-label d-flex align-items-center justify-content-between flex-wrap gap-1"
                    style="font-size: 13px; font-weight: 600;">
                    <span class="d-inline-flex align-items-center gap-1 text-truncate">
                        <span>{{ $field->label ?? $fieldName }}</span>
                        @php
                            $isRequired = false;
                            if (isset($field->required) && $field->required) {
                                $isRequired = true;
                            } elseif (isset($this) && method_exists($this, 'isFieldRequired') && $this->isFieldRequired((string) $actualFieldName)) {
                                $isRequired = true;
                            } elseif (is_string($rule) && str_contains($rule, 'required')) {
                                $isRequired = true;
                            } elseif (is_array($rule) && in_array('required', $rule, true)) {
                                $isRequired = true;
                            }
                        @endphp
                        @if ($isRequired)
                            <span class="text-danger ms-0.5" title="Wajib Diisi">*</span>
                        @endif

                        @if (!empty($field->desc))
                            <i class="fas fa-question-circle text-muted" style="font-size: 11px; cursor: pointer;"
                                tabindex="0" role="button" data-bs-trigger="hover focus click" data-bs-toggle="tooltip"
                                data-bs-placement="top" title="{{ $field->desc }}"></i>
                        @endif
                    </span>

                    @if ($isDisable)
                        <span class="badge df-locked-badge border px-1.5 py-0.5 rounded d-inline-flex align-items-center gap-1"
                            style="font-size: 9.5px; font-weight: 600; line-height: 1;">
                            <i class="fas fa-lock" style="font-size: 8px;"></i>
                            <span>Locked</span>
                        </span>
                    @endif
                </label>
            @endif

            <div class="form-control-wrap dinamis-control-wrap">

                @if ($type === 'text')
                    @php
                        $actionButtons = (!empty($field->action_buttons) && is_array($field->action_buttons)) ? $field->action_buttons : [];
                        $inlineActions = array_filter($actionButtons, fn ($a) => ($a['position'] ?? 'inline') === 'inline');
                        $bottomRightActions = array_filter($actionButtons, fn ($a) => ($a['position'] ?? '') === 'bottom-right');
                        $inputKey = 'input_' . $sanitizedIdBase;
                        $fieldState = (isset($this) && property_exists($this, 'fieldActionStates')) ? ($this->fieldActionStates[$model] ?? 'idle') : 'idle';
                        $preview = (isset($this) && property_exists($this, 'fieldActionPreviews')) ? ($this->fieldActionPreviews[$model] ?? null) : null;
                        $errorMsg = (isset($this) && property_exists($this, 'fieldActionErrors')) ? ($this->fieldActionErrors[$model] ?? null) : null;
                    @endphp

                    @if (count($inlineActions) > 0)
                        @php
                            $hasStatefulAction = collect($inlineActions)->contains(
                                fn ($a) => !empty($a['has_state']) || in_array($a['action_type'] ?? '', ['check_lookup', 'lookup', 'validate_input', 'verify', 'check'], true)
                            );
                        @endphp
                        <div class="input-group">
                            <input type="text"
                                class="form-control {{ $hasStatefulAction && $fieldState === 'valid' ? 'is-valid' : ($hasStatefulAction && $fieldState === 'invalid' ? 'is-invalid' : '') }} @error($model) is-invalid @enderror"
                                name="{{ $fieldName }}" id="{{ $inputKey }}" wire:key="{{ $inputKey }}"
                                @if ($isPublic && !$isFieldReactive) wire:model="{{ $model }}" @else wire:model.live.debounce.500ms="{{ $model }}" @endif
                                placeholder="{{ $placeholder }}"
                                maxlength="{{ $field->maxlength ?? '' }}" minlength="{{ $field->minlength ?? '' }}"
                                @disabled($isDisable)>

                            <div class="input-group-append d-flex">
                                @foreach ($inlineActions as $action)
                                    @php
                                        $actionHasState = !empty($action['has_state']) || in_array($action['action_type'] ?? '', ['check_lookup', 'lookup', 'validate_input', 'verify', 'check'], true);
                                        $btnMethod = $action['method'] ?? null;
                                        if ($btnMethod && !in_array(strtoupper((string) $btnMethod), ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                                            $btnTarget = !empty($action['handler'])
                                                ? "{$btnMethod}('{$model}', '{$action['handler']}')"
                                                : "{$btnMethod}('{$model}')";
                                            $wireTargetMethod = $btnMethod;
                                        } else {
                                            $actionUrl = $action['url'] ?? '';
                                            $actionHttpMethod = $action['method'] ?? 'GET';
                                            $actionType = $action['action_type'] ?? 'fill_input';
                                            $actionTarget = $action['target_field'] ?? '';
                                            $actionParams = json_encode($action['params'] ?? []);
                                            $btnTarget = "executeFieldAction('{$actionUrl}', '{$actionHttpMethod}', '{$actionType}', '{$actionTarget}', {$actionParams}, '{$model}')";
                                            $wireTargetMethod = 'executeFieldAction';
                                        }

                                        $btnClass = $action['class'] ?? 'btn-outline-primary btn-dim';
                                        if ($actionHasState) {
                                            if ($fieldState === 'valid') {
                                                $btnClass = 'btn-success text-white';
                                            } elseif ($fieldState === 'invalid') {
                                                $btnClass = 'btn-danger text-white';
                                            }
                                        }
                                    @endphp

                                    <button type="button"
                                        class="btn {{ $btnClass }} d-inline-flex align-items-center gap-2"
                                        wire:loading.attr="disabled" wire:click="{{ $btnTarget }}"
                                        wire:target="{{ $wireTargetMethod }}"
                                        title="{{ $action['title'] ?? ($action['label'] ?? 'Aksi') }}">
                                        <span wire:loading.remove wire:target="{{ $wireTargetMethod }}">
                                            @if ($actionHasState && $fieldState === 'valid')
                                                <i class="{{ $action['valid_icon'] ?? 'fas fa-check-circle' }} fs-6"></i>
                                                <span class="d-none d-sm-inline fw-semibold">{{ $action['valid_label'] ?? 'Valid' }}</span>
                                            @elseif ($actionHasState && $fieldState === 'invalid')
                                                <i class="{{ $action['invalid_icon'] ?? 'fas fa-times-circle' }} fs-6"></i>
                                                <span class="d-none d-sm-inline fw-semibold">{{ $action['invalid_label'] ?? 'Tidak Valid' }}</span>
                                            @else
                                                @if (!empty($action['icon']))
                                                    <i class="{{ $action['icon'] }}"></i>
                                                @endif
                                                <span>{{ $action['label'] ?? 'Action' }}</span>
                                            @endif
                                        </span>
                                        <span wire:loading wire:target="{{ $wireTargetMethod }}" style="display: none;">
                                            <span class="spinner-border spinner-border-sm"></span>
                                            <span class="d-none d-sm-inline ms-1">{{ $action['loading_label'] ?? 'Memeriksa...' }}</span>
                                        </span>
                                    </button>
                                    @if ($actionHasState && $fieldState === 'valid' && !empty($preview))
                                        <button type="button"
                                            class="btn btn-outline-success btn-dim d-inline-flex align-items-center gap-2 ms-1 px-2 py-1"
                                            wire:click="openGenericLookupModal('{{ $model }}')"
                                            title="Buka Modal Rincian Data">
                                            <i class="fas fa-info-circle"></i>
                                            <span class="d-none d-sm-inline">Detail</span>
                                        </button>
                                    @endif
                                @endforeach
                            </div>
                        </div>

                        @if (!empty($errorMsg) && $fieldState === 'invalid')
                            <div class="text-danger small mt-1 d-flex align-items-center gap-2">
                                <i class="fas fa-exclamation-circle"></i>
                                <span>{{ $errorMsg }}</span>
                            </div>
                        @endif
                    @else
                        <input type="text"
                            class="form-control @error($model) is-invalid @enderror"
                            name="{{ $fieldName }}" id="{{ $inputKey }}" wire:key="{{ $inputKey }}"
                            @if ($isPublic && !$isFieldReactive) wire:model="{{ $model }}" @else wire:model.live.debounce.500ms="{{ $model }}" @endif
                            placeholder="{{ $placeholder }}"
                            maxlength="{{ $field->maxlength ?? '' }}" minlength="{{ $field->minlength ?? '' }}"
                            @disabled($isDisable)>
                    @endif

                    @if (count($bottomRightActions) > 0)
                        <div class="d-flex justify-content-end mt-1 gap-3">
                            @foreach ($bottomRightActions as $action)
                                <button type="button" class="btn btn-sm btn-outline-primary" wire:loading.attr="disabled"
                                    wire:target="executeFieldAction"
                                    wire:click="executeFieldAction('{{ $action['url'] ?? '' }}', '{{ $action['method'] ?? 'GET' }}', '{{ $action['action_type'] ?? 'fill_input' }}', '{{ $action['target_field'] ?? '' }}', {{ json_encode($action['params'] ?? []) }}, '{{ $model }}')">
                                    {{ $action['label'] ?? 'Action' }}
                                </button>
                            @endforeach
                        </div>
                    @endif

                @elseif ($type === 'number')
                    @php
                        $actionButtons = (!empty($field->action_buttons) && is_array($field->action_buttons)) ? $field->action_buttons : [];
                        $inlineActions = array_filter($actionButtons, fn ($a) => ($a['position'] ?? 'inline') === 'inline');
                        $bottomRightActions = array_filter($actionButtons, fn ($a) => ($a['position'] ?? '') === 'bottom-right');
                        $inputKey = 'num_' . $sanitizedIdBase;
                        $fieldState = (isset($this) && property_exists($this, 'fieldActionStates')) ? ($this->fieldActionStates[$model] ?? 'idle') : 'idle';
                        $preview = (isset($this) && property_exists($this, 'fieldActionPreviews')) ? ($this->fieldActionPreviews[$model] ?? null) : null;
                        $errorMsg = (isset($this) && property_exists($this, 'fieldActionErrors')) ? ($this->fieldActionErrors[$model] ?? null) : null;
                        $ruleStr = is_array($rule) ? implode('|', $rule) : (string) ($rule ?? ($field->rules ?? ''));
                        $isDecimalField = ($field->field_type ?? '') === 'decimal' || str_contains($ruleStr, 'decimal');
                    @endphp
                    <div x-data="dinamisCharCounter('{{ $model }}')">
                        @if (count($inlineActions) > 0)
                            <div class="input-group">
                                <input x-ref="numInput"
                                    inputmode="{{ $isDecimalField ? 'decimal' : 'numeric' }}"
                                    @if ($isPublic && !$isFieldReactive) wire:model="{{ $model }}" @else wire:model.live.debounce.500ms="{{ $model }}" @endif
                                    id="{{ $inputKey }}"
                                    wire:key="{{ $inputKey }}" type="text"
                                    class="form-control df-numeric-input @error($model) is-invalid @enderror"
                                    data-decimal="{{ $isDecimalField ? '1' : '0' }}"
                                    placeholder="{{ $placeholder }}" maxlength="{{ $field->maxlength ?? '' }}"
                                    minlength="{{ $field->minlength ?? '' }}" @disabled($isDisable)>

                                <div class="input-group-append d-flex">
                                    @foreach ($inlineActions as $action)
                                        @php
                                            $actionUrl = $action['url'] ?? '';
                                            $actionHttpMethod = $action['method'] ?? 'GET';
                                            $actionType = $action['action_type'] ?? 'fill_input';
                                            $actionTarget = $action['target_field'] ?? '';
                                            $actionParams = json_encode($action['params'] ?? []);
                                            $btnTarget = "executeFieldAction('{$actionUrl}', '{$actionHttpMethod}', '{$actionType}', '{$actionTarget}', {$actionParams}, '{$model}')";
                                        @endphp
                                        <button type="button"
                                            class="btn {{ $action['class'] ?? 'btn-outline-primary btn-dim' }} d-inline-flex align-items-center gap-2"
                                            wire:loading.attr="disabled" wire:click="{{ $btnTarget }}"
                                            wire:target="executeFieldAction">
                                            <span wire:loading.remove wire:target="executeFieldAction">{{ $action['label'] ?? 'Action' }}</span>
                                            <span wire:loading wire:target="executeFieldAction" style="display: none;">
                                                <span class="spinner-border spinner-border-sm"></span>
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <input x-ref="numInput"
                                inputmode="{{ $isDecimalField ? 'decimal' : 'numeric' }}"
                                @if ($isPublic && !$isFieldReactive) wire:model="{{ $model }}" @else wire:model.live.debounce.500ms="{{ $model }}" @endif
                                id="{{ $inputKey }}"
                                wire:key="{{ $inputKey }}" type="text"
                                class="form-control df-numeric-input @error($model) is-invalid @enderror"
                                data-decimal="{{ $isDecimalField ? '1' : '0' }}"
                                placeholder="{{ $placeholder }}" maxlength="{{ $field->maxlength ?? '' }}"
                                minlength="{{ $field->minlength ?? '' }}" @disabled($isDisable)>
                        @endif

                        @if (count($bottomRightActions) > 0)
                            <div class="d-flex justify-content-end mt-1 gap-3">
                                @foreach ($bottomRightActions as $action)
                                    <button type="button" class="btn btn-sm btn-outline-primary"
                                        wire:loading.attr="disabled"
                                        wire:target="executeFieldAction"
                                        wire:click="executeFieldAction('{{ $action['url'] ?? '' }}', '{{ $action['method'] ?? 'GET' }}', '{{ $action['action_type'] ?? 'fill_input' }}', '{{ $action['target_field'] ?? '' }}', {{ json_encode($action['params'] ?? []) }}, '{{ $model }}')">
                                        {{ $action['label'] ?? 'Action' }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        @if (isset($field->maxlength) && (int) $field->maxlength <= 20)
                            <div class="d-flex justify-content-start mt-1">
                                <div class="form-text-hint mb-0">
                                    <span class="overline-title text-muted" style="font-size: 0.75rem;"
                                        x-text="count + ' / {{ $field->maxlength }}'"></span>
                                </div>
                            </div>
                        @endif
                    </div>

                @elseif ($type === 'email')
                    <input type="email" class="form-control @error($model) is-invalid @enderror"
                        id="email_{{ $sanitizedIdBase }}"
                        wire:key="email_{{ $sanitizedIdBase }}"
                        @if ($isPublic) wire:model="{{ $model }}" @else wire:model.live.debounce.500ms="{{ $model }}" @endif
                        placeholder="{{ $placeholder }}"
                        @disabled($isDisable)>

                @elseif ($type === 'phone')
                    <input type="tel" inputmode="tel" class="form-control @error($model) is-invalid @enderror"
                        id="phone_{{ $sanitizedIdBase }}"
                        wire:key="phone_{{ $sanitizedIdBase }}"
                        @if ($isPublic) wire:model="{{ $model }}" @else wire:model.live.debounce.500ms="{{ $model }}" @endif
                        placeholder="{{ $placeholder ?: '+628123456789' }}"
                        @disabled($isDisable)>

                @elseif ($type === 'url')
                    <input type="url" class="form-control @error($model) is-invalid @enderror"
                        id="url_{{ $sanitizedIdBase }}"
                        wire:key="url_{{ $sanitizedIdBase }}"
                        @if ($isPublic) wire:model="{{ $model }}" @else wire:model.live.debounce.500ms="{{ $model }}" @endif
                        placeholder="{{ $placeholder ?: 'https://example.com' }}"
                        @disabled($isDisable)>

                @elseif ($type === 'password')
                    <input type="password" class="form-control @error($model) is-invalid @enderror"
                        id="pwd_{{ $sanitizedIdBase }}"
                        wire:key="pwd_{{ $sanitizedIdBase }}"
                        @if ($isPublic) wire:model="{{ $model }}" @else wire:model.live.debounce.500ms="{{ $model }}" @endif
                        placeholder="{{ $placeholder }}"
                        autocomplete="new-password" @disabled($isDisable)>

                @elseif ($type === 'textarea')
                    <textarea
                        class="form-control @error($model) is-invalid @enderror"
                        rows="3" name="{{ $fieldName }}" id="txt_{{ $sanitizedIdBase }}"
                        wire:key="txt_{{ $sanitizedIdBase }}"
                        @if ($isPublic) wire:model="{{ $model }}" @else wire:model.live.debounce.500ms="{{ $model }}" @endif
                        placeholder="{{ $placeholder }}"
                        @disabled($isDisable)>{{ isset($this) ? data_get($this, $model) : '' }}</textarea>

                @elseif (in_array($type, ['select', 'select2'], true))
                    @php
                        $options = $normalizedOptions;
                        $isNested = false;
                        if (is_array($options) && !empty($options)) {
                            $firstKey = array_key_first($options);
                            if (is_string($firstKey)) {
                                $isNested = true;
                            }
                        }

                        if ($isNested) {
                            $validKeys = array_keys($options);
                            $parts = explode('.', $model);
                            array_pop($parts);
                            $parentPath = implode('.', $parts);
                            $parentData = isset($this) ? data_get($this, $parentPath) : null;
                            $selectedValue = null;

                            if (!empty($field->depends_on)) {
                                $depVal = isset($this) ? (data_get($this, "formdata.{$field->depends_on}") ?? data_get($this, $field->depends_on)) : null;
                                if ($depVal === null) {
                                    $depParts = explode('.', $field->depends_on);
                                    $depField = end($depParts);
                                    $depVal = (isset($this) ? data_get($this, "{$parentPath}.{$depField}") : null)
                                        ?? data_get($parentData, $depField);
                                }
                                if ($depVal && isset($options[$depVal])) {
                                    $selectedValue = $depVal;
                                }
                            }

                            if (!$selectedValue && (is_array($parentData) || is_object($parentData))) {
                                foreach ((array) $parentData as $siblingKey => $siblingValue) {
                                    if ($siblingKey !== $fieldName && is_string($siblingValue) && in_array($siblingValue, $validKeys, true)) {
                                        $selectedValue = $siblingValue;
                                        break;
                                    }
                                }
                            }

                            $options = ($selectedValue && isset($options[$selectedValue])) ? $options[$selectedValue] : [];
                        }
                    @endphp
                    @if (isset($this))
                        @if ($isPublic)
                            <x-custom.forms.select2 :data="$options" model="{{ $model }}"
                                label="{{ $field->label ?? '' }}" :placeholder="$field->placeholder ?? null" :disabled="$isDisable"
                                :isLive="$isFieldReactive" :isReactive="$isFieldReactive" :tags="$field->tags ?? false" />
                        @else
                            <x-custom.forms.select2 :data="$options" model="{{ $model }}"
                                label="{{ $field->label ?? '' }}" :placeholder="$field->placeholder ?? null" :disabled="$isDisable" :tags="$field->tags ?? false" />
                        @endif
                    @else
                        <div class="w-100 position-relative dinamis-select2-wrap is-single" wire:ignore wire:key="select2-static-{{ $sanitizedIdBase }}">
                            <select class="form-select js-select2" data-search="on" id="sel_{{ $sanitizedIdBase }}" data-placeholder="{{ $placeholder }}" @disabled($isDisable)>
                                <option value=""></option>
                                @foreach ($options as $opt)
                                    <option value="{{ $opt['value'] ?? '' }}">{{ $opt['label'] ?? '-' }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                @elseif (in_array($type, ['multi_select', 'select2_multiple'], true))
                    @if (isset($this))
                        <x-custom.forms.select2 :data="$normalizedOptions" model="{{ $model }}"
                            label="{{ $field->label ?? '' }}" :placeholder="$field->placeholder ?? null" :disabled="$isDisable" :multiple="true" />
                    @else
                        <div class="w-100 position-relative dinamis-select2-wrap is-multiple" wire:ignore wire:key="select2-multi-static-{{ $sanitizedIdBase }}">
                            <select class="form-select js-select2" data-search="on" id="msel_{{ $sanitizedIdBase }}" multiple data-placeholder="{{ $placeholder }}" @disabled($isDisable)>
                                @foreach ($normalizedOptions as $opt)
                                    <option value="{{ $opt['value'] ?? '' }}">{{ $opt['label'] ?? '-' }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                @elseif ($type === 'radio')
                    <div class="d-flex flex-wrap gap-3 mt-1">
                        @foreach ($normalizedOptions as $idx => $option)
                            @php $radId = $sanitizedIdBase . '_rad_' . $idx; @endphp
                            <div class="custom-control custom-radio custom-control-lg">
                                <input type="radio" class="custom-control-input" id="{{ $radId }}"
                                    @if ($isPublic && !$isFieldReactive) wire:model="{{ $model }}" @else wire:model.live="{{ $model }}" @endif
                                    value="{{ $option['value'] ?? '' }}"
                                    @disabled($isDisable)>
                                <label class="custom-control-label fw-medium"
                                    for="{{ $radId }}">{{ $option['label'] ?? '-' }}</label>
                            </div>
                        @endforeach
                    </div>

                @elseif ($type === 'checkbox')
                    <div class="d-flex flex-wrap gap-3 mt-1">
                        @foreach ($normalizedOptions as $idx => $option)
                            @php $chkId = $sanitizedIdBase . '_chk_' . $idx; @endphp
                            <div class="custom-control custom-checkbox custom-control-lg">
                                <input type="checkbox" class="custom-control-input" id="{{ $chkId }}"
                                    @if ($isPublic && !$isFieldReactive) wire:model="{{ $model }}" @else wire:model.live="{{ $model }}" @endif
                                    value="{{ $option['value'] ?? '' }}"
                                    @disabled($isDisable)>
                                <label class="custom-control-label fw-medium"
                                    for="{{ $chkId }}">{{ $option['label'] ?? '-' }}</label>
                            </div>
                        @endforeach
                    </div>

                @elseif (in_array($type, ['toggle', 'checkbox_single', 'boolean', 'switch'], true))
                    @php $tglId = 'tgl_' . $sanitizedIdBase; @endphp
                    <div class="form-check form-switch mt-1">
                        <input type="checkbox" class="form-check-input" id="{{ $tglId }}" role="switch"
                            @if ($isPublic && !$isFieldReactive) wire:model="{{ $model }}" @else wire:model.live="{{ $model }}" @endif
                            @disabled($isDisable)>
                        <label class="form-check-label fw-medium" for="{{ $tglId }}">
                            {{ $field->placeholder ?: ($normalizedOptions[0]['label'] ?? ($field->label ?? 'Aktif / Ya')) }}
                        </label>
                    </div>

                @elseif ($type === 'file')
                    @if ($isDisable)
                        <div class="text-muted small" style="padding:10px 12px;border:1px dashed rgba(148,163,184,.6);border-radius:12px;">
                            Field ini terkunci pada mode edit.
                        </div>
                    @elseif (isset($this))
                        <x-custom.forms.file-uploads model="{{ $model }}" label="{{ $field->label ?? '' }}" />
                    @else
                        <div class="custom-file-upload-wrap">
                            <input type="file" class="form-control" id="upload_{{ $sanitizedIdBase }}" accept=".pdf,.jpg,.jpeg,.png,.webp">
                        </div>
                    @endif

                @elseif (in_array($type, ['image', 'photo', 'camera'], true))
                    <div class="camera-box" wire:ignore x-data="dinamisCameraField('{{ $model }}')">
                        <input type="file" accept="image/*" capture="environment" class="d-none hidden-file-input"
                            @change="handleUpload" @disabled($isDisable)>

                        <div class="camera-frame open-camera" @click="handleFrameClick">
                            <img class="camera-preview d-none" alt="{{ $field->label ?? 'Preview' }}" />
                            <div class="camera-placeholder">
                                <em class="icon ni ni-camera-fill"></em>
                                <span x-text="isUpdate ? 'Tap untuk pilih gambar' : 'Ambil / Unggah Gambar'"></span>
                            </div>
                        </div>

                        <div class="camera-controls">
                            <button type="button" class="cam-btn cam-open" title="Unggah / Kamera" @click="handleFrameClick" @disabled($isDisable)>
                                <em class="icon ni" :class="isUpdate ? 'ni-upload-cloud' : 'ni-camera-fill'"></em>
                            </button>
                            <button type="button" class="cam-btn cam-view" title="Lihat Fullscreen" @click="viewFullscreen">
                                <em class="icon ni ni-eye"></em>
                            </button>
                            <button type="button" class="cam-btn cam-reset" title="Hapus Gambar" @click.prevent="resetPhoto" @disabled($isDisable)>
                                <em class="icon ni ni-trash"></em>
                            </button>
                        </div>

                        <input type="hidden" class="photo-input" wire:model.live="{{ $model }}">
                    </div>

                @elseif ($type === 'signature')
                    @if ($isDisable)
                        @php $sigVal = isset($this) ? data_get($this, $model) : null; @endphp
                        @if (is_string($sigVal) && str_starts_with($sigVal, 'data:image'))
                            <img src="{{ $sigVal }}" alt="Tanda Tangan" class="img-fluid rounded border" style="max-height: 160px;">
                        @else
                            <div class="text-muted small fst-italic">Tanda tangan terkunci.</div>
                        @endif
                    @elseif (isset($__livewire))
                        <x-custom.signature-pad wire:model.live="{{ $model }}" />
                    @else
                        <input type="hidden" name="{{ $fieldName }}" value="">
                        <div class="border rounded p-2 text-muted small">Area Tanda Tangan</div>
                    @endif

                @elseif ($type === 'date')
                    <div x-data="dinamisDateField('{{ $model }}')">
                        <div class="modern-date-input-wrap df-date-wrap position-relative @error($model) is-invalid-wrap @enderror"
                             data-csp-show-picker="child">
                            <div class="date-icon d-flex align-items-center justify-content-center flex-shrink-0"
                                 style="width: 36px; height: 36px; border-radius: 10px; background: rgba(2, 132, 199, 0.14); color: #0284c7;">
                                <i class="fas fa-calendar-day"></i>
                            </div>
                            <div class="flex-grow-1">
                                <input type="date"
                                    class="form-control border-0 p-0 bg-transparent fw-semibold shadow-none @error($model) is-invalid @enderror"
                                    style="font-size: 14.5px; width: 100%; outline: none;"
                                    @if ($isPublic && !$isFieldReactive) wire:model="{{ $model }}" @else wire:model.live.debounce.500ms="{{ $model }}" @endif
                                    data-csp-show-picker="self"
                                    @disabled($isDisable)>
                            </div>
                        </div>
                    </div>

                @elseif ($type === 'time')
                    <input type="time" class="form-control @error($model) is-invalid @enderror"
                        @if ($isPublic) wire:model="{{ $model }}" @else wire:model.live.debounce.500ms="{{ $model }}" @endif
                        @disabled($isDisable)>

                @elseif (in_array($type, ['datetime', 'datetime-local'], true))
                    <input type="datetime-local" class="form-control @error($model) is-invalid @enderror"
                        @if ($isPublic) wire:model="{{ $model }}" @else wire:model.live.debounce.500ms="{{ $model }}" @endif
                        @disabled($isDisable)>

                @elseif (in_array($type, ['coordinate', 'map', 'map_v2', 'map_picker', 'map_picker_v2'], true))
                    @php
                        $targetAddress = !empty($field->field_address) ? $field->field_address : 'alamat_jalan';
                    @endphp
                    <x-custom.forms.map-picker-v2 :field-name="$fieldName" :field-address="$targetAddress" :model="$model"
                        :is-disable="$isDisable" />

                @elseif ($isRepeaterType)
                    <div class="repeater-box" x-data="jsonRepeater($wire, '{{ $model }}')" x-init="init()">
                        <div class="d-flex align-items-center gap-2 mb-2 p-2" @click="toggleSection"
                            style="cursor:pointer; flex-wrap: nowrap;">
                            <label class="form-label mb-0 text-truncate" style="flex: 1; min-width: 0;">
                                {{ $field->label ?? $fieldName }}
                            </label>

                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                @php
                                    $path = str_replace('formdata.', '', $model);
                                    $rows = (isset($this) && property_exists($this, 'formdata') ? data_get($this->formdata, $path) : (isset($this) ? data_get($this, $model) : null)) ?? [];
                                    $maxRows = $field->max_rows ?? null;
                                @endphp
                                @if (!$isDisable && (is_null($maxRows) || count($rows) < $maxRows))
                                    <button type="button" class="btn btn-sm btn-primary" wire:loading.attr="disabled"
                                        wire:target="addRepeaterRow"
                                        @click.stop.prevent="addRow('{{ $path }}')">
                                        <span wire:loading.remove wire:target="addRepeaterRow"><em class="icon ni ni-plus"></em> Tambah</span>
                                        <span wire:loading wire:target="addRepeaterRow" style="display: none;"><span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menambahkan...</span>
                                    </button>
                                @endif
                                <em class="icon ni ni-chevron-down" :style="sectionOpen ? 'transform: rotate(180deg)' : ''"
                                    style="transition:.2s; margin-left: 4px;"></em>
                            </div>
                        </div>

                        <div x-show="sectionOpen" x-collapse>
                            @if (!empty($rows))
                                @foreach ($rows as $i => $row)
                                    <div x-data="rowItem('{{ $path }}', {{ $i }})" x-init="init()"
                                        class="card df-repeater-card mb-2 shadow-sm transition-all duration-500"
                                        wire:key="json-{{ $path }}-{{ $i }}"
                                        :class="highlight ? 'border border-warning shadow-lg' : ''">
                                        <div class="card-header d-flex align-items-center gap-2 py-3 px-3" @click="toggle"
                                            style="cursor:pointer; flex-wrap: nowrap;">
                                            <strong class="text-truncate" style="flex: 1; min-width: 0;">{{ $field->label ?? $fieldName }} #{{ $i + 1 }}</strong>
                                            @if (!$isDisable)
                                                <div class="d-flex align-items-center gap-2 flex-shrink-0" @click.stop>
                                                    <button type="button" class="btn btn-sm btn-outline-secondary"
                                                        wire:click="copyRepeaterRow('{{ $path }}', {{ $i }})">
                                                        <em class="icon ni ni-copy"></em>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                                        wire:loading.attr="disabled"
                                                        wire:target="removeRepeaterRow('{{ $path }}', {{ $i }})"
                                                        @click.prevent="$confirmActionArgs($wire, 'removeRepeaterRow', 'Yakin ingin menghapus data ini?', true, '{{ $path }}', {{ $i }})">
                                                        <span wire:loading.remove wire:target="removeRepeaterRow('{{ $path }}', {{ $i }})"><em class="icon ni ni-trash"></em></span>
                                                        <span wire:loading wire:target="removeRepeaterRow('{{ $path }}', {{ $i }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                    </button>
                                                    <em class="icon ni ni-chevron-down" :style="open ? 'transform: rotate(180deg)' : ''" style="transition:.2s; margin-left: 4px;"></em>
                                                </div>
                                            @endif
                                        </div>

                                        <div x-show="open" x-collapse>
                                            <div class="card-body">
                                                <div class="row">
                                                    @foreach ($field->children ?? [] as $childName => $child)
                                                        @php
                                                            $childField = (object) $child;
                                                            $childKey = $childField->field_key ?? $childField->name ?? $childName;
                                                            $fullModelChild = "formdata.{$path}.{$i}.{$childKey}";
                                                        @endphp
                                                        <div wire:key="wrapper-{{ $fullModelChild }}">
                                                            @if (!isset($this) || !method_exists($this, 'shouldDisplayField') || $this->shouldDisplayField($childKey, $fullModelChild))
                                                                <x-custom.forms.dinamis-field :field="$childField"
                                                                    :fieldName="$childKey" :model="$fullModelChild"
                                                                    wire:key="field-{{ $fullModelChild }}"
                                                                    :isDisable="$isDisable"
                                                                    :isPublic="$isPublic" />
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="alert alert-light border text-center py-2 text-muted mb-2 df-desc-block">
                                    <small><em class="icon ni ni-info me-1"></em> Belum ada data {{ $field->label ?? $fieldName }}. Klik tombol <strong>Tambah</strong> di atas untuk menambahkan.</small>
                                </div>
                            @endif
                        </div>
                    </div>

                @else
                    @php
                        $customHandler = app(\App\Platform\Contracts\CustomFieldTypeRegistry::class)->get($type);
                        $customComp = $customHandler?->component();
                        $hasCustomView = is_string($customComp) && (
                            \Illuminate\Support\Facades\View::exists($customComp)
                            || \Illuminate\Support\Facades\View::exists('components.' . $customComp)
                        );
                    @endphp
                    @if ($hasCustomView)
                        <x-dynamic-component :component="$customComp" :field="$field" :fieldName="$actualFieldName" :model="$model" :isDisable="$isDisable" />
                    @else
                        <input type="text"
                            class="form-control @error($model) is-invalid @enderror"
                            name="{{ $fieldName }}" id="custom_{{ $sanitizedIdBase }}" wire:key="custom_{{ $sanitizedIdBase }}"
                            @if ($isPublic && !$isFieldReactive) wire:model="{{ $model }}" @else wire:model.live.debounce.500ms="{{ $model }}" @endif
                            placeholder="{{ $placeholder }}"
                            @disabled($isDisable)>
                    @endif
                @endif

                {{-- Error / Hint --}}
                @if ($errors->has($model))
                    @php
                        $rawError = $errors->first($model);
                        $cleanedError = rtrim($rawError, '.');
                        $cleanedError = str_ireplace(['formdata.', 'formdata '], '', $cleanedError);
                        $cleanedError = str_replace('_', ' ', $cleanedError);
                        $cleanedError = str_replace('.', ' - ', $cleanedError);
                        $cleanedError = ucfirst($cleanedError);
                    @endphp
                    <div class="d-inline-flex align-items-center gap-2 text-danger mt-1 px-2 py-1 bg-danger-dim border border-danger-subtle rounded-2 shadow-xs"
                        style="font-size: 11.5px; font-weight: 600; line-height: 1.3; max-width: 100%;">
                        <em class="icon ni ni-alert-fill text-danger fs-6 flex-shrink-0"></em>
                        <span style="word-break: break-word;">{{ $cleanedError }}</span>
                    </div>
                @elseif (isset($this) && property_exists($this, 'formdata') && empty(data_get($this->formdata, (string) $actualFieldName)) && !empty($field->desc) && !$isPublic)
                    <small class="text-primary">{{ $field->desc ?? '' }}</small>
                @endif
            </div>
        @endif
    </div>
</div>
@endif

@once
    <style>
        .df-date-wrap {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 6px 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .df-desc-block {
            background: #f8fafc;
            border-color: #e2e8f0 !important;
        }
        .df-locked-badge {
            background: #f8fafc;
            color: #64748b;
            border-color: #e2e8f0 !important;
        }
        .dark-mode .df-locked-badge,
        [data-theme="dark"] .df-locked-badge,
        [data-bs-theme="dark"] .df-locked-badge,
        html.dark-mode .df-locked-badge,
        body.dark-mode .df-locked-badge {
            background: #1e293b !important;
            color: #94a3b8 !important;
            border-color: #334155 !important;
        }
        .dark-mode .df-date-wrap,
        [data-theme="dark"] .df-date-wrap,
        [data-bs-theme="dark"] .df-date-wrap,
        html.dark-mode .df-date-wrap,
        body.dark-mode .df-date-wrap,
        .dark-mode .df-desc-block,
        [data-theme="dark"] .df-desc-block,
        [data-bs-theme="dark"] .df-desc-block,
        html.dark-mode .df-desc-block,
        body.dark-mode .df-desc-block,
        .dark-mode .df-repeater-card,
        [data-theme="dark"] .df-repeater-card,
        [data-bs-theme="dark"] .df-repeater-card,
        html.dark-mode .df-repeater-card,
        body.dark-mode .df-repeater-card {
            background: #192534 !important;
            border-color: #203247 !important;
            color: #e2e8f0 !important;
        }
        .dark-mode .df-date-wrap input,
        [data-theme="dark"] .df-date-wrap input,
        [data-bs-theme="dark"] .df-date-wrap input,
        html.dark-mode .df-date-wrap input,
        body.dark-mode .df-date-wrap input,
        .dark-mode .df-heading-block .text-dark,
        [data-theme="dark"] .df-heading-block .text-dark,
        [data-bs-theme="dark"] .df-heading-block .text-dark,
        html.dark-mode .df-heading-block .text-dark,
        body.dark-mode .df-heading-block .text-dark,
        .dark-mode .df-desc-block .text-dark,
        [data-theme="dark"] .df-desc-block .text-dark,
        [data-bs-theme="dark"] .df-desc-block .text-dark,
        html.dark-mode .df-desc-block .text-dark,
        body.dark-mode .df-desc-block .text-dark {
            color: #f1f5f9 !important;
        }
    </style>
    <script @nonce>
        document.addEventListener('input', function (e) {
            const el = e.target;
            if (!el || !el.classList || !el.classList.contains('df-numeric-input')) return;
            const isDec = el.getAttribute('data-decimal') === '1';
            if (isDec) {
                el.value = el.value.replace(/,/g, '.').replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');
            } else {
                el.value = el.value.replace(/[^0-9]/g, '');
            }
        });
    </script>
@endonce
