<?php

declare(strict_types=1);

namespace App\Livewire\System\DinamisForm\Service;

use App\Helpers\StatusHelper;
use App\Models\DinamisForm\Form;
use App\Models\ServiceCatalog;
use App\Platform\Iam\FeatureFlagService;
use App\Traits\DinamisForm\WithFormDinamisAutoFill;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ServiceForm extends Component
{
    use WithFormDinamisAutoFill;

    public $serviceId = null;

    public $formdata = [];

    public $isOpen = false;

    protected $listeners = ['createService' => 'create', 'editService' => 'edit'];

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403, 'Unauthorized.');
        }

        if (! app(FeatureFlagService::class)->isEnabled('module.service_catalog', $user)) {
            abort(403, 'Modul Katalog Layanan sedang dinonaktifkan.');
        }

        if (! $user->hasRole('SUPER-ADMIN') && ! $user->can('services.manage')) {
            abort(403, 'Anda tidak memiliki izin untuk mengelola Katalog Layanan.');
        }
    }

    /**
     * @return array<string, string>
     */
    protected function rules(): array
    {
        return [
            'formdata.informasi_layanan_baru.name' => 'required|string|max:255',
            'formdata.informasi_layanan_baru.type' => 'required_without:formdata.informasi_layanan_baru.new_type|nullable|string|max:255',
            'formdata.informasi_layanan_baru.new_type' => 'required_without:formdata.informasi_layanan_baru.type|nullable|string|max:255',
            'formdata.informasi_layanan_baru.parent_id' => 'nullable|exists:service_catalogs,id',
            'formdata.informasi_layanan_baru.form_id' => 'nullable|exists:forms,id',
            'formdata.informasi_layanan_baru.is_active' => 'boolean',
        ];
    }

    protected $messages = [
        'formdata.informasi_layanan_baru.name.required' => 'Nama layanan wajib diisi.',
        'formdata.informasi_layanan_baru.type.required_without' => 'Pilih Jenis Layanan atau isi Jenis Layanan Baru.',
        'formdata.informasi_layanan_baru.new_type.required_without' => 'Pilih Jenis Layanan atau isi Jenis Layanan Baru.',
    ];

    public function create($parentId = null): void
    {
        $this->authorizeManage();
        $this->reset(['serviceId', 'formdata']);

        $type = '';
        $defaultFormId = '';

        if ($parentId) {
            $parent = ServiceCatalog::find($parentId);
            $type = $parent?->type === 'kategori' ? 'sub_layanan' : ($parent?->type ?? '');
            $defaultFormId = (string) ($parent?->form_id ?? '');
        }

        $this->formdata['informasi_layanan_baru'] = [
            'parent_id' => (string) $parentId,
            'form_id' => $defaultFormId,
            'name' => '',
            'type' => $type,
            'new_type' => '',
            'is_active' => true,
        ];

        $this->isOpen = true;
    }

    public function edit($id): void
    {
        $this->authorizeManage();
        $service = ServiceCatalog::findOrFail($id);
        $this->serviceId = $service->id;

        $this->formdata['informasi_layanan_baru'] = [
            'parent_id' => (string) $service->parent_id,
            'form_id' => (string) ($service->form_id ?? ''),
            'name' => $service->name,
            'type' => $service->type,
            'new_type' => '',
            'is_active' => (bool) $service->is_active,
        ];

        $this->isOpen = true;
    }

    public function submit(): void
    {
        $this->authorizeManage();

        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->dispatch('trigger-validation-toast');
            throw $e;
        }

        $raw = $this->formdata['informasi_layanan_baru'] ?? [];

        $type = ! empty($raw['new_type'])
            ? trim((string) $raw['new_type'])
            : trim((string) ($raw['type'] ?? ''));

        $parentId = ! empty($raw['parent_id']) ? (int) $raw['parent_id'] : null;
        $formId = ! empty($raw['form_id']) ? (int) $raw['form_id'] : null;

        if ($formId !== null) {
            $targetForm = Form::find($formId);
            if ($targetForm && $targetForm->statuses()->count() === 0) {
                StatusHelper::seedDefaultStatusesForForm($targetForm->id);
            }
        }

        $payload = [
            'parent_id' => $parentId,
            'form_id' => $formId,
            'name' => trim((string) ($raw['name'] ?? '')),
            'type' => $type,
            'is_active' => (bool) ($raw['is_active'] ?? false),
        ];

        if ($this->serviceId) {
            $service = ServiceCatalog::findOrFail($this->serviceId);
            $payload['updated_by'] = auth()->id();
            $service->update($payload);
            $this->dispatch('toastMagic', status: 'success', title: 'Berhasil', message: 'Layanan berhasil diupdate.');
        } else {
            $payload['created_by'] = auth()->id();
            $payload['updated_by'] = auth()->id();
            ServiceCatalog::create($payload);
            $this->dispatch('toastMagic', status: 'success', title: 'Berhasil', message: 'Layanan berhasil ditambahkan.');
        }

        $this->isOpen = false;
        $this->dispatch('refreshServices')->to(ServiceIndex::class);
        $this->dispatch('refreshServices');
    }

    /**
     * @return array<string, mixed>
     */
    public function getFormSchema(): array
    {
        $parents = ServiceCatalog::whereNull('parent_id')->orderBy('name')->get();
        $parentOptions = [];
        foreach ($parents as $p) {
            if ((int) $p->id !== (int) $this->serviceId) {
                $parentOptions[] = [
                    'value' => (string) $p->id,
                    'label' => $p->name.' ('.strtoupper(str_replace('_', ' ', $p->type ?? '')).')',
                ];
            }
        }

        $forms = Form::where('is_active', true)->orderBy('name')->get();
        $formOptions = [];
        foreach ($forms as $f) {
            $formOptions[] = [
                'value' => (string) $f->id,
                'label' => $f->name.' ('.$f->slug.')',
            ];
        }

        $existingTypes = ServiceCatalog::select('type')
            ->distinct()
            ->whereNotNull('type')
            ->pluck('type')
            ->toArray();

        $baseTypes = ['kategori', 'sub_layanan', 'varian_layanan'];
        $allTypes = array_unique(array_merge($baseTypes, $existingTypes));
        $allTypes = array_filter($allTypes, static function ($t): bool {
            $normalized = strtolower(trim((string) $t));

            return $normalized !== '' && ! in_array($normalized, ['child', 'parent'], true);
        });

        $typeOptions = [];
        foreach ($allTypes as $type) {
            $typeOptions[] = [
                'value' => $type,
                'label' => strtoupper(str_replace('_', ' ', (string) $type)),
            ];
        }

        $fields = [
            'Informasi Layanan Baru' => [
                'name' => 'Informasi Layanan Baru',
                'repeatable' => false,
                'description' => 'Kelola metadata katalog layanan dan tautkan secara opsional ke formulir dinamis mandiri.',
                'fields' => [
                    'parent_id' => 'nullable',
                    'form_id' => 'nullable',
                    'name' => 'required',
                    'type' => 'nullable',
                    'new_type' => 'nullable',
                    'is_active' => 'boolean',
                ],
            ],
        ];

        $details = [
            'parent_id' => [
                'label' => 'Kategori Induk (Opsional)',
                'type' => 'select2',
                'data_select' => $parentOptions,
                'class' => 'col-md-6 mb-3',
            ],
            'form_id' => [
                'label' => 'Tautan Formulir Mandiri (Opsional)',
                'type' => 'select2',
                'data_select' => $formOptions,
                'class' => 'col-md-6 mb-3',
            ],
            'name' => [
                'label' => 'Nama Layanan',
                'type' => 'text',
                'class' => 'col-md-12 mb-3',
            ],
            'type' => [
                'label' => 'Pilih Jenis Layanan (Opsional)',
                'type' => 'select2',
                'data_select' => $typeOptions,
                'tags' => true,
                'class' => 'col-md-6 mb-3',
            ],
            'new_type' => [
                'label' => 'Atau Buat Jenis Layanan Baru (Opsional)',
                'type' => 'text',
                'placeholder' => 'Ketik jenis layanan baru di sini...',
                'class' => 'col-md-6 mb-3',
            ],
            'is_active' => [
                'label' => 'Status Aktif',
                'type' => 'checkbox_single',
                'data_select' => [
                    ['value' => 1, 'label' => 'Aktif'],
                ],
                'class' => 'col-md-12 mb-3 mt-2',
            ],
        ];

        return [
            'fields' => $fields,
            'details' => $details,
        ];
    }

    public function render()
    {
        return view('livewire.system.dinamis-form.service.service-form', [
            'schema' => $this->getFormSchema(),
            'hasStandaloneFormsRoute' => Route::has('admin.forms.index'),
        ]);
    }
}
