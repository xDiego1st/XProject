<?php

declare(strict_types=1);

namespace App\Livewire\Extensions\DynamicForms;

use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Extensions\DynamicForms\Services\FormSchemaService;
use App\Models\DinamisForm\Form;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Platform\UI\Traits\WithTableFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class FormIndex extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;
    use WithTableFilter;

    #[Locked]
    public ?int $editingFormId = null;

    #[Locked]
    public ?int $duplicatingFormId = null;

    public string $activeTab = 'all';

    // Form Meta Modal State
    public string $formName = '';

    public string $formSlug = '';

    public string $formDescription = '';

    public string $formStatus = Form::STATUS_DRAFT;

    public bool $slugManuallyEdited = false;

    // Duplicate Modal State
    public string $duplicateName = '';

    public string $duplicateSlug = '';

    // Filter Properties (explicit for PHP 8.5)
    public string $filter_status = '';

    public string $filter_active = '';

    public array $statusOptions = [];

    public array $activeOptions = [];

    public function mount(): void
    {
        $this->authorizeView();

        $this->sortColumn = 'updated_at';
        $this->sortDirection = 'desc';

        $this->statusOptions = [
            ['value' => '', 'label' => 'Semua Status'],
            ['value' => Form::STATUS_DRAFT, 'label' => 'Draft'],
            ['value' => Form::STATUS_PUBLISHED, 'label' => 'Dipublikasikan'],
            ['value' => Form::STATUS_ARCHIVED, 'label' => 'Diarsipkan'],
        ];

        $this->activeOptions = [
            ['value' => '', 'label' => 'Semua Aktivasi'],
            ['value' => '1', 'label' => 'Aktif'],
            ['value' => '0', 'label' => 'Nonaktif'],
        ];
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
            'Anda tidak memiliki akses untuk melihat daftar formulir dinamis.'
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

    public function filterDefinitions(): array
    {
        return [
            'filter_status' => [],
            'filter_active' => [],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_status',
                'label' => 'Status Formulir',
                'type' => 'select2',
                'options' => 'statusOptions',
                'optionValue' => 'value',
                'optionLabel' => 'label',
                'placeholder' => 'Semua Status',
                'col' => 'col-md-6',
            ],
            [
                'key' => 'filter_active',
                'label' => 'Status Aktivasi',
                'type' => 'select2',
                'options' => 'activeOptions',
                'optionValue' => 'value',
                'optionLabel' => 'label',
                'placeholder' => 'Semua Aktivasi',
                'col' => 'col-md-6',
            ],
        ];
    }

    public function setTab(string $tab): void
    {
        $allowed = ['all', Form::STATUS_PUBLISHED, Form::STATUS_DRAFT, Form::STATUS_ARCHIVED, 'trash'];
        $this->activeTab = in_array($tab, $allowed, true) ? $tab : 'all';
        $this->withTrash = $this->activeTab === 'trash';

        $this->resetSelect();
        $this->resetPage();
    }

    public function updatedFormName(string $value): void
    {
        if ($this->editingFormId === null && ! $this->slugManuallyEdited) {
            $this->formSlug = Str::slug($value);
        }
    }

    public function updatedFormSlug(): void
    {
        $this->slugManuallyEdited = true;
    }

    public function resetMetaForm(): void
    {
        $this->editingFormId = null;
        $this->formName = '';
        $this->formSlug = '';
        $this->formDescription = '';
        $this->formStatus = Form::STATUS_DRAFT;
        $this->slugManuallyEdited = false;
        $this->resetValidation();
        $this->dispatch('sync-form-meta-select2', status: $this->formStatus);
    }

    public function prepareEdit(int $formId): void
    {
        $this->authorizeManage();

        $form = $this->findFormIncludingTrashed($formId);
        $this->editingFormId = (int) $form->id;
        $this->formName = (string) $form->name;
        $this->formSlug = (string) $form->slug;
        $this->formDescription = (string) ($form->description ?? '');
        $this->formStatus = (string) ($form->status ?: Form::STATUS_DRAFT);
        $this->slugManuallyEdited = true;
        $this->resetValidation();

        $this->dispatch('sync-form-meta-select2', status: $this->formStatus);
        $this->dispatch('open-form-meta-modal');
    }

    public function saveForm(): void
    {
        $this->authorizeManage();

        $this->formSlug = Str::slug($this->formSlug ?: $this->formName);

        $this->validate([
            'formName' => ['required', 'string', 'min:3', 'max:200'],
            'formSlug' => [
                'required',
                'string',
                'max:160',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('forms', 'slug')->ignore($this->editingFormId),
            ],
            'formDescription' => ['nullable', 'string', 'max:2000'],
            'formStatus' => ['required', Rule::in([Form::STATUS_DRAFT, Form::STATUS_PUBLISHED, Form::STATUS_ARCHIVED])],
        ], [
            'formName.required' => 'Nama formulir wajib diisi.',
            'formSlug.required' => 'Slug formulir wajib diisi.',
            'formSlug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
            'formSlug.unique' => 'Slug formulir sudah digunakan.',
        ]);

        $actorId = auth()->id();

        if ($this->editingFormId !== null) {
            $form = $this->findFormIncludingTrashed($this->editingFormId);
            $form->forceFill([
                'name' => trim($this->formName),
                'slug' => $this->formSlug,
                'description' => trim($this->formDescription) !== '' ? trim($this->formDescription) : null,
                'status' => $this->formStatus,
                'is_active' => $this->formStatus !== Form::STATUS_ARCHIVED,
                'updated_by' => $actorId,
            ])->save();

            $message = "Formulir '{$form->name}' berhasil diperbarui.";
        } else {
            $form = Form::query()->create([
                'name' => trim($this->formName),
                'slug' => $this->formSlug,
                'description' => trim($this->formDescription) !== '' ? trim($this->formDescription) : null,
                'status' => $this->formStatus,
                'is_active' => $this->formStatus !== Form::STATUS_ARCHIVED,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            $message = "Formulir '{$form->name}' berhasil dibuat.";
        }

        $this->resetMetaForm();
        $this->dispatch('close-form-meta-modal');
        $this->dispatch('toastMagic', status: 'success', title: 'Berhasil', message: $message);
    }

    public function prepareDuplicate(int $formId): void
    {
        $this->authorizeManage();

        $form = $this->findFormIncludingTrashed($formId);
        $this->duplicatingFormId = (int) $form->id;
        $this->duplicateName = $form->name.' (Salinan)';
        $this->duplicateSlug = Str::slug($form->slug.'-copy-'.Str::lower(Str::random(4)));
        $this->resetValidation();

        $this->dispatch('open-duplicate-form-modal');
    }

    public function duplicateForm(FormSchemaService $schemaService): void
    {
        $this->authorizeManage();

        if ($this->duplicatingFormId === null) {
            return;
        }

        $this->duplicateSlug = Str::slug($this->duplicateSlug ?: $this->duplicateName);

        $this->validate([
            'duplicateName' => ['required', 'string', 'min:3', 'max:200'],
            'duplicateSlug' => [
                'required',
                'string',
                'max:160',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('forms', 'slug'),
            ],
        ]);

        $source = $this->findFormIncludingTrashed($this->duplicatingFormId);
        $clone = $schemaService->duplicateForm(
            $source,
            trim($this->duplicateName),
            $this->duplicateSlug,
            auth()->id()
        );

        $this->duplicatingFormId = null;
        $this->duplicateName = '';
        $this->duplicateSlug = '';

        $this->dispatch('close-duplicate-form-modal');
        $this->dispatch('toastMagic', status: 'success', title: 'Formulir Diduplikasi', message: "Salinan '{$clone->name}' berhasil dibuat sebagai Draft.");
    }

    public function publishVersion(int $formId, FormSchemaService $schemaService): void
    {
        $this->authorizePublish();

        $form = $this->findFormIncludingTrashed($formId);
        $version = $schemaService->publishVersion($form, auth()->id());

        $this->dispatch('toastMagic', status: 'success', title: 'Versi Dipublikasikan', message: "Formulir '{$form->name}' dipublikasikan sebagai v{$version->version_number}.");
    }

    public function archiveForm(int $formId, FormSchemaService $schemaService): void
    {
        $this->authorizeManage();

        $form = $this->findFormIncludingTrashed($formId);
        $schemaService->archiveForm($form, auth()->id());

        $this->dispatch('toastMagic', status: 'warning', title: 'Formulir Diarsipkan', message: "Formulir '{$form->name}' telah diarsipkan.");
    }

    public function deleteForm(int $formId): void
    {
        $this->authorizeManage();

        $form = $this->findFormIncludingTrashed($formId);
        $name = (string) $form->name;

        if ($this->usesSoftDeletesTrait()) {
            $form->delete();
        } elseif (Schema::hasColumn('forms', 'deleted_at')) {
            DB::table('forms')
                ->where('id', $form->id)
                ->update([
                    'deleted_at' => now(),
                    'is_active' => false,
                    'updated_by' => auth()->id(),
                    'updated_at' => now(),
                ]);
        } else {
            $form->delete();
        }

        $this->dispatch('toastMagic', status: 'success', title: 'Formulir Dihapus', message: "Formulir '{$name}' dipindahkan ke sampah.");
    }

    public function restoreForm(int $formId): void
    {
        $this->authorizeManage();

        $form = $this->findFormIncludingTrashed($formId);

        if ($this->usesSoftDeletesTrait()) {
            $form->restore();
        } elseif (Schema::hasColumn('forms', 'deleted_at')) {
            DB::table('forms')
                ->where('id', $form->id)
                ->update([
                    'deleted_at' => null,
                    'is_active' => $form->status !== Form::STATUS_ARCHIVED,
                    'updated_by' => auth()->id(),
                    'updated_at' => now(),
                ]);
        }

        $this->dispatch('toastMagic', status: 'success', title: 'Formulir Dipulihkan', message: "Formulir '{$form->name}' berhasil dipulihkan.");
    }

    public function search(): Builder
    {
        $query = Form::query()
            ->with(['publishedVersion:id,form_id,version_number,published_at', 'creator:id,name'])
            ->withCount(['sections', 'submissions', 'versions']);

        if ($this->usesSoftDeletesTrait()) {
            if ($this->withTrash) {
                $query->onlyTrashed();
            }
        } elseif (Schema::hasColumn('forms', 'deleted_at')) {
            if ($this->withTrash) {
                $query->whereNotNull('forms.deleted_at');
            } else {
                $query->whereNull('forms.deleted_at');
            }
        }

        if (! $this->withTrash && $this->activeTab !== 'all') {
            $query->where('status', $this->activeTab);
        }

        if (! empty($this->textSearch)) {
            $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = '%'.trim((string) $this->textSearch).'%';
            $query->where(function (Builder $q) use ($likeOp, $term): void {
                $q->where('name', $likeOp, $term)
                    ->orWhere('slug', $likeOp, $term)
                    ->orWhere('description', $likeOp, $term);
            });
        }

        if ($this->filter_status !== '') {
            $query->where('status', $this->filter_status);
        }

        if ($this->filter_active !== '') {
            $query->where('is_active', $this->filter_active === '1');
        }

        $allowedSorts = ['id', 'name', 'slug', 'status', 'created_at', 'updated_at'];
        $sortCol = in_array($this->sortColumn, $allowedSorts, true) ? $this->sortColumn : 'updated_at';
        $sortDir = strtolower((string) $this->order) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortCol, $sortDir);
    }

    public function render()
    {
        $stats = [
            'total' => 0,
            'published' => 0,
            'draft' => 0,
            'submissions' => 0,
        ];

        $forms = null;

        if ($this->readyToLoad) {
            $forms = $this->search()->paginate($this->perPage);
            $this->totalData = $forms->total();

            $aggQuery = Form::query();
            if (! $this->usesSoftDeletesTrait() && Schema::hasColumn('forms', 'deleted_at')) {
                $aggQuery->whereNull('deleted_at');
            }

            $agg = $aggQuery->selectRaw("
                COUNT(*) as total_count,
                SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published_count,
                SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_count
            ")->first();

            $submissionsCount = Schema::hasTable('form_submissions')
                ? FormSubmission::query()->where('is_draft', false)->count()
                : 0;

            $stats = [
                'total' => (int) ($agg->total_count ?? 0),
                'published' => (int) ($agg->published_count ?? 0),
                'draft' => (int) ($agg->draft_count ?? 0),
                'submissions' => (int) $submissionsCount,
            ];
        }

        $user = auth()->user();
        $canManage = $user ? Gate::forUser($user)->allows('forms.manage') : false;
        $canPublish = $user ? Gate::forUser($user)->any(['forms.publish', 'forms.manage']) : false;

        return view('livewire.extensions.dynamic-forms.form-index', [
            'forms' => $forms,
            'stats' => $stats,
            'canManage' => $canManage,
            'canPublish' => $canPublish,
        ])->layout('layouts.base')->layoutData(['title' => 'Dynamic Forms Studio']);
    }

    private function usesSoftDeletesTrait(): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive(Form::class), true);
    }

    private function findFormIncludingTrashed(int $formId): Form
    {
        if ($this->usesSoftDeletesTrait()) {
            return Form::withTrashed()->findOrFail($formId);
        }

        return Form::query()->findOrFail($formId);
    }
}
