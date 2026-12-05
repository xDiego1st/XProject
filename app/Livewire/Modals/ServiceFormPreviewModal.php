<?php

namespace App\Livewire\Modals;

use App\Models\DinamisForm\Form;
use App\Models\ServiceCatalog;
use App\Platform\Iam\FeatureFlagService;
use App\Traits\DinamisForm\FormHelper;
use App\Traits\DinamisForm\WithFormDinamis;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Component;

class ServiceFormPreviewModal extends Component
{
    use FormHelper;
    use WithFormDinamis;

    public $serviceName = '';

    public ?int $serviceId = null;

    public $isOpen = false;

    protected $listeners = ['previewServiceForm' => 'openModal'];

    public function mount(?int $ids = null): void
    {
        $this->uniqueId = $this->id();
        $this->ids = $ids;
    }

    protected function authorizePreview(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403, 'Unauthorized.');
        }

        if (! app(FeatureFlagService::class)->isEnabled('module.service_catalog', $user)) {
            abort(403, 'Modul Katalog Layanan sedang dinonaktifkan.');
        }

        if (Gate::getPolicyFor(ServiceCatalog::class) !== null) {
            if (! Gate::forUser($user)->allows('viewAny', ServiceCatalog::class)) {
                abort(403, 'Anda tidak memiliki izin untuk melihat pratinjau formulir layanan.');
            }

            return;
        }

        if (! $user->hasRole('SUPER-ADMIN') && ! $user->can('services.view') && ! $user->can('services.manage')) {
            abort(403, 'Anda tidak memiliki izin untuk melihat pratinjau formulir layanan.');
        }
    }

    public function openModal($id)
    {
        $this->authorizePreview();

        $this->serviceId = (int) $id;
        $service = ServiceCatalog::with('parent')->findOrFail($id);
        $this->serviceName = $service->name;

        // Reset formdata agar fresh sesuai skema layanan yang dibuka
        $this->formdata = [];
        $this->setFieldsData();

        $this->isOpen = true;
        $this->dispatch('open-modal', id: 'serviceFormPreviewModal');
    }

    public function schemaForm(): ?Form
    {
        if (! $this->serviceId) {
            return null;
        }

        $service = ServiceCatalog::with('parent')->find($this->serviceId);

        return $service?->effective_form;
    }

    public function setFieldsData(): void
    {
        $this->fields = [];
        $this->field_details = [];

        if (! $this->serviceId) {
            return;
        }

        $form = $this->schemaForm();
        if (! $form) {
            return;
        }

        $form->loadMissing([
            'sections' => fn ($q) => $q->orderBy('ordering'),
            'sections.fields' => fn ($q) => $q->whereNull('parent_field_id')->orderBy('ordering')->with('childrenRecursive'),
        ]);

        foreach ($form->sections as $section) {
            $sectionSlug = Str::slug($section->title, '_');
            $sectionFields = [];

            foreach ($section->fields as $field) {
                if (! is_null($field->parent_field_id)) {
                    continue;
                }

                $key = $field->field_key ?? 'field_'.uniqid();
                $rules = $field->rules ?? 'nullable';
                $sectionFields[$key] = $rules;

                $type = $field->input_type ?? 'text';
                if ($type === 'select') {
                    $type = 'select2';
                }

                $layoutConfig = $field->layout_config ?? [];
                if (is_string($layoutConfig)) {
                    $layoutConfig = json_decode($layoutConfig, true) ?: [];
                }

                $detail = [
                    'field_key' => $key,
                    'name' => $key,
                    'label' => $field->input_name ?? $field->field_key,
                    'desc' => $field->input_desc ?? '',
                    'type' => $type,
                    'data_select' => $field->options ?? [],
                    'class' => $this->parseLayoutConfig($layoutConfig),
                    'repeatable' => (bool) ($field->is_repeatable ?? false),
                    'rules' => $rules,
                    'display_conditions' => $field->display_conditions ?? null,
                    'custom_conditions' => $field->custom_conditions ?? null,
                    'section_key' => $sectionSlug,
                    'depends_on' => $field->depends_on ?? null,
                    'minlength' => $field->minlength ?? null,
                    'maxlength' => $field->maxlength ?? null,
                    'min_rows' => $field->min_rows ?? null,
                    'max_rows' => $field->max_rows ?? null,
                    'action_buttons' => $field->action_buttons ?? [],
                ];

                if (! empty($field->attributes)) {
                    $detail = array_merge($detail, $field->attributes);
                }

                if (! empty($field->childrenRecursive)) {
                    $detail['children'] = $this->mapChildrenRecursive($field->childrenRecursive, $sectionSlug);
                }

                $this->field_details[$key] = $detail;
            }

            $this->fields[$section->title] = [
                'description' => $section->description ?? '',
                'fields' => $sectionFields,
                'repeatable' => (bool) ($section->is_repeatable ?? false),
                'custom_conditions' => $section->custom_conditions ?? null,
            ];
        }

        if (empty($this->formdata)) {
            $this->formdata = $this->normalizeAnswersBySchema([], $form);
        }
    }

    private function mapChildrenRecursive($children, string $sectionSlug): array
    {
        $result = [];

        foreach ($children as $child) {
            $key = $child->field_key ?? $child['field_key'] ?? 'child_'.uniqid();
            $type = $child->input_type ?? $child['input_type'] ?? 'text';
            if ($type === 'select') {
                $type = 'select2';
            }

            $layoutConfig = $child->layout_config ?? $child['layout_config'] ?? [];
            if (is_string($layoutConfig)) {
                $layoutConfig = json_decode($layoutConfig, true) ?: [];
            }

            $item = [
                'field_key' => $key,
                'name' => $key,
                'label' => $child->input_name ?? $child['input_name'] ?? $key,
                'desc' => $child->input_desc ?? $child['input_desc'] ?? '',
                'type' => $type,
                'data_select' => $child->options ?? $child['options'] ?? [],
                'class' => $this->parseLayoutConfig($layoutConfig),
                'repeatable' => (bool) ($child->is_repeatable ?? $child['is_repeatable'] ?? false),
                'rules' => $child->rules ?? $child['rules'] ?? null,
                'display_conditions' => $child->display_conditions ?? $child['display_conditions'] ?? null,
                'section_key' => $sectionSlug,
                'depends_on' => $child->depends_on ?? $child['depends_on'] ?? null,
                'minlength' => $child->minlength ?? $child['minlength'] ?? null,
                'maxlength' => $child->maxlength ?? $child['maxlength'] ?? null,
                'min_rows' => $child->min_rows ?? $child['min_rows'] ?? null,
                'max_rows' => $child->max_rows ?? $child['max_rows'] ?? null,
                'custom_conditions' => $child->custom_conditions ?? $child['custom_conditions'] ?? null,
                'action_buttons' => $child->action_buttons ?? $child['action_buttons'] ?? [],
            ];

            $nested = $child->childrenRecursive ?? $child['children_recursive'] ?? [];
            if (! empty($nested)) {
                $item['children'] = $this->mapChildrenRecursive($nested, $sectionSlug);
            }

            $result[$key] = $item;
        }

        return $result;
    }

    public function setScopeField(): void
    {
        // Mode pratinjau: tidak ada pembatasan scope field
    }

    protected function fieldLockPolicy(): array
    {
        return [
            'create' => [
                'disable' => [],
                'force_from_creator' => [],
                'skip_validation' => [],
                'unset_payload' => [],
            ],
            'edit' => [
                'disable' => [],
                'force_from_creator' => [],
                'skip_validation' => [],
                'unset_payload' => [],
            ],
        ];
    }

    public function submit(): void
    {
        // Mode pratinjau: simulasi tanpa penyimpanan data
    }

    public function render()
    {
        return view('livewire.modals.service-form-preview-modal', [
            'fields' => $this->fields,
            'field_details' => $this->field_details,
        ]);
    }
}
