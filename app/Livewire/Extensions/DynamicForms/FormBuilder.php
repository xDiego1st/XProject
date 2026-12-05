<?php

declare(strict_types=1);

namespace App\Livewire\Extensions\DynamicForms;

use App\Models\DinamisForm\Form;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class FormBuilder extends Component
{
    use WithProgressiveDeferredLoad;

    #[Locked]
    public int $formId;

    public string $formName = '';

    public string $formSlug = '';

    public string $formDescription = '';

    public ?int $currentVersionNumber = null;

    public function mount(int $id): void
    {
        $this->authorizeView();

        $this->formId = $id;
        $this->loadHeaderMeta();
        $this->mountWithProgressiveDeferredLoad();
    }

    public function loadDataInit(): void
    {
        $this->readyToLoad = true;
    }

    public function requestSaveDraft(): void
    {
        $this->authorizeManage();
        $this->dispatch('form-builder-trigger-save');
    }

    public function requestPublishVersion(): void
    {
        $this->authorizePublish();
        $this->dispatch('form-builder-trigger-publish');
    }

    #[On('form-builder-saved')]
    public function handleBuilderSaved(int $formId, string $formName = '', string $action = 'draft', ?int $versionNumber = null): void
    {
        if ($formId === $this->formId) {
            $this->loadHeaderMeta();
        }
    }

    protected function authorizeView(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403);
        }

        abort_unless(
            Gate::forUser($user)->any(['forms.view', 'forms.manage']),
            403,
            'Anda tidak memiliki akses ke Form Builder.'
        );
    }

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403);
        }

        Gate::forUser($user)->authorize('forms.manage');
    }

    protected function authorizePublish(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403);
        }

        abort_unless(
            Gate::forUser($user)->any(['forms.publish', 'forms.manage']),
            403,
            'Anda tidak memiliki izin untuk mempublikasikan versi formulir.'
        );
    }

    private function loadHeaderMeta(): void
    {
        $form = Form::query()
            ->with('publishedVersion:id,form_id,version_number')
            ->select(['id', 'name', 'slug', 'description', 'current_published_version_id'])
            ->findOrFail($this->formId);

        $this->formName = (string) $form->name;
        $this->formSlug = (string) $form->slug;
        $this->formDescription = (string) ($form->description ?? '');
        $this->currentVersionNumber = $form->publishedVersion?->version_number;
    }

    public function render()
    {
        $user = auth()->user();
        $canManage = $user ? Gate::forUser($user)->allows('forms.manage') : false;
        $canPublish = $user ? Gate::forUser($user)->any(['forms.publish', 'forms.manage']) : false;

        return view('livewire.extensions.dynamic-forms.form-builder', [
            'canManage' => $canManage,
            'canPublish' => $canPublish,
        ])->layout('layouts.base')->layoutData(['title' => "Builder: {$this->formName}"]);
    }
}
