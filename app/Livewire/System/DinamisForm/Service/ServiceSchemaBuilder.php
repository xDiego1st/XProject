<?php

declare(strict_types=1);

namespace App\Livewire\System\DinamisForm\Service;

use App\Models\DinamisForm\Form;
use App\Models\ServiceCatalog;
use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithSweetAlert;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\On;
use Livewire\Component;

class ServiceSchemaBuilder extends Component
{
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;

    public string $layout = 'layouts.base';

    public string $title = 'Manajemen Form Layanan';

    public ServiceCatalog $service;

    /**
     * @var Collection<int, Form>|array<int, mixed>
     */
    public $allForms = [];

    public ?int $selectedFormId = null;

    public bool $isInherited = false;

    public bool $isUnlinked = false;

    public bool $creatingCustomForm = false;

    public string $parentName = '';

    protected function authorizeView(): void
    {
        $user = $this->ensureServiceCatalogAccess();

        if (! $user->hasRole('SUPER-ADMIN') && ! $user->can('services.view') && ! $user->can('services.manage')) {
            abort(403, 'Anda tidak memiliki izin untuk melihat Form Builder Layanan.');
        }
    }

    protected function authorizeManage(): void
    {
        $user = $this->ensureServiceCatalogAccess();

        if (! $user->hasRole('SUPER-ADMIN') && ! $user->can('services.manage')) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah skema Form Layanan.');
        }
    }

    private function ensureServiceCatalogAccess(): User
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            abort(403, 'Unauthorized.');
        }

        if (! app(FeatureFlagService::class)->isEnabled('module.service_catalog', $user)) {
            abort(403, 'Modul Katalog Layanan sedang dinonaktifkan.');
        }

        return $user;
    }

    public function mount($id): void
    {
        $this->authorizeView();

        $this->service = ServiceCatalog::with('parent')->findOrFail($id);
        $this->mountWithProgressiveDeferredLoad();

        if ($this->readyToLoad) {
            $this->hydrateServiceContext();
        }
    }

    public function loadDataInit(): void
    {
        $this->readyToLoad = true;
        $this->hydrateServiceContext();
    }

    private function hydrateServiceContext(): void
    {
        $this->loadActiveFormOptions();

        if (empty($this->service->form_id) && $this->service->parent && ! empty($this->service->parent->form_id)) {
            $this->isInherited = true;
            $this->selectedFormId = (int) $this->service->parent->form_id;
            $this->parentName = (string) $this->service->parent->name;
            $this->creatingCustomForm = false;
        } elseif (! empty($this->service->form_id)) {
            $this->isInherited = false;
            $this->selectedFormId = (int) $this->service->form_id;
            $this->creatingCustomForm = false;
        } else {
            $this->isInherited = false;
            $this->selectedFormId = null;
            $this->creatingCustomForm = true;
        }
    }

    public function updatedSelectedFormId($value): void
    {
        if ($value !== null && $value !== '') {
            $this->selectedFormId = (int) $value;
            $this->isUnlinked = false;
            $this->isInherited = false;
            $this->creatingCustomForm = false;

            return;
        }

        // User clicked Select2 Clear (X): enter unlinked state cleanly
        $this->selectedFormId = null;
        $this->isUnlinked = true;
        $this->isInherited = false;
        $this->creatingCustomForm = false;
    }

    public function startNewCustomForm(): void
    {
        $this->authorizeManage();

        $this->selectedFormId = null;
        $this->isUnlinked = false;
        $this->isInherited = false;
        $this->creatingCustomForm = true;
        $this->dispatch('select2:sync-values');
    }

    public function linkSelectedTemplate(): void
    {
        $this->authorizeManage();

        if ($this->selectedFormId === null) {
            return;
        }

        $form = Form::query()->findOrFail($this->selectedFormId);

        $this->service->update([
            'form_id' => $form->id,
            'updated_by' => auth()->id(),
        ]);

        $this->isInherited = false;
        $this->isUnlinked = false;
        $this->creatingCustomForm = false;

        $this->alertMessageSuccess('Template Ditautkan', "Layanan berhasil ditautkan ke formulir \"{$form->name}\".");
    }

    public function saveSchema()
    {
        $this->authorizeManage();

        if ($this->selectedFormId === null && $this->isUnlinked) {
            return $this->unlinkFormFromService();
        }

        $this->dispatch('form-builder-trigger-save');
    }

    public function unlinkFormFromService()
    {
        $this->authorizeManage();

        $this->service->update([
            'form_id' => null,
            'updated_by' => auth()->id(),
        ]);

        $this->selectedFormId = null;
        $this->isInherited = false;
        $this->isUnlinked = false;
        $this->creatingCustomForm = false;

        ToastMagic::success('Berhasil', 'Tautan formulir pada layanan berhasil dilepas.');

        return redirect()->route('admin.forms.services.index');
    }

    public function resetInheritance()
    {
        $this->authorizeManage();

        $this->service->update([
            'form_id' => null,
            'updated_by' => auth()->id(),
        ]);

        ToastMagic::success('Berhasil', 'Form berhasil di-reset ke bawaan (pewarisan induk).');

        return redirect()->route('admin.forms.services.schema', $this->service->id);
    }

    #[On('form-builder-saved')]
    public function handleBuilderSaved(int $formId, string $formName = '', string $action = 'draft', ?int $versionNumber = null): void
    {
        $this->authorizeManage();

        $this->service->update([
            'form_id' => $formId,
            'updated_by' => auth()->id(),
        ]);

        $this->selectedFormId = $formId;
        $this->isInherited = false;
        $this->isUnlinked = false;
        $this->creatingCustomForm = false;

        $this->loadActiveFormOptions();

        $this->dispatch('select2:sync-values');
    }

    private function loadActiveFormOptions(): void
    {
        $this->allForms = Form::query()
            ->where('is_active', true)
            ->select(['id', 'name', 'slug'])
            ->orderBy('name')
            ->get();
    }

    public function render()
    {
        $this->authorizeView();

        $user = auth()->user();
        $canManage = $user !== null && ($user->hasRole('SUPER-ADMIN') || $user->can('services.manage'));
        $canPublish = $user !== null && ($user->hasRole('SUPER-ADMIN') || $user->can('services.manage') || Gate::forUser($user)->any(['forms.publish', 'forms.manage']));

        $standaloneBuilderUrl = null;
        if ($this->selectedFormId && Route::has('admin.forms.builder')) {
            $standaloneBuilderUrl = route('admin.forms.builder', $this->selectedFormId);
        } elseif (Route::has('admin.forms.index')) {
            $standaloneBuilderUrl = route('admin.forms.index');
        }

        return view('livewire.system.dinamis-form.service.service-schema-builder', [
            'canManage' => $canManage,
            'canPublish' => $canPublish,
            'standaloneBuilderUrl' => $standaloneBuilderUrl,
        ])
            ->layout($this->layout)
            ->title($this->title);
    }
}
