<?php

declare(strict_types=1);

namespace App\Livewire\System\DinamisForm\Service;

use App\Extensions\Workflow\Services\WorkflowEngineService;
use App\Helpers\StatusHelper;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormStatus;
use App\Models\Role;
use App\Models\ServiceCatalog;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Services\StatusRegistry;
use App\Traits\WithSweetAlert;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ServiceStatusManager extends Component
{
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;

    public $layout = 'layouts.base';

    public $title = 'Pengaturan Status & Alur SOP Layanan';

    public $serviceId = null;

    #[Locked]
    public $formId = null;

    public $serviceName = '';

    public $formName = '';

    // Dropdown list for switching target service
    public $availableServices = [];

    // Status items list
    public $statuses = [];

    // Edit / Create modal state
    public $showFormModal = false;

    #[Locked]
    public $isEdit = false;

    #[Locked]
    public $statusIndex = null;

    #[Locked]
    public $editingStatusId = null;

    // Status Form attributes
    public $statusKey = '';

    public $statusCategory = 'diproses';

    public $statusLabel = '';

    public $statusDesc = '';

    public $statusColor = 'primary';

    public $statusIcon = 'fas fa-info-circle';

    public $statusOrder = 1;

    public $statusSlaHours = null;

    /**
     * @var array<int, string>
     */
    public array $statusAllowedRoles = [];

    public bool $statusRequiresNote = false;

    /**
     * @var array<int, string>
     */
    public array $statusAllowedFromKeys = [];

    public bool $statusAllowRequester = false;

    public bool $statusAllowRevision = false;

    public bool $statusNotifyApplicant = true;

    /**
     * @var array<int, array{value: string, label: string}>
     */
    public array $roleOptions = [];

    /**
     * @var array<int, array{value: string, label: string}>
     */
    public array $fromStatusOptions = [];

    public bool $showCloneModal = false;

    public string $cloneSourceServiceId = '';

    /**
     * @var array<int, array{value: string, label: string}>
     */
    public array $cloneSourceOptions = [];

    public $categoryOptions = [
        'diajukan' => 'Diajukan (Pengajuan Baru Masuk)',
        'diproses' => 'Diproses (Sedang Berjalan / Lapangan)',
        'selesai' => 'Selesai (Tuntas / Selesai)',
        'cancel' => 'Cancel (Dibatalkan / Ditolak)',
    ];

    public $colorOptions = [
        ['value' => 'primary', 'label' => 'Biru (Primary)', 'hex' => '#3b82f6', 'bg' => '#eff6ff', 'badge' => 'bg-primary'],
        ['value' => 'secondary', 'label' => 'Abu-abu (Secondary)', 'hex' => '#64748b', 'bg' => '#f8fafc', 'badge' => 'bg-secondary'],
        ['value' => 'info', 'label' => 'Cyan (Info)', 'hex' => '#0ea5e9', 'bg' => '#f0f9ff', 'badge' => 'bg-info'],
        ['value' => 'success', 'label' => 'Hijau (Success)', 'hex' => '#10b981', 'bg' => '#ecfdf5', 'badge' => 'bg-success'],
        ['value' => 'warning', 'label' => 'Kuning / Amber (Warning)', 'hex' => '#f59e0b', 'bg' => '#fffbeb', 'badge' => 'bg-warning text-dark'],
        ['value' => 'danger', 'label' => 'Merah (Danger)', 'hex' => '#ef4444', 'bg' => '#fef2f2', 'badge' => 'bg-danger'],
        ['value' => 'dark', 'label' => 'Gelap (Dark)', 'hex' => '#1e293b', 'bg' => '#f1f5f9', 'badge' => 'bg-dark'],
    ];

    public $iconPresets = [
        'fas fa-paper-plane' => 'Kirim / Pengajuan',
        'fas fa-check-circle' => 'Verifikasi Selesai',
        'fas fa-user-check' => 'Disetujui Petugas',
        'fas fa-tasks' => 'Penugasan',
        'fas fa-route' => 'Dalam Perjalanan',
        'fas fa-map-marker-alt' => 'Sampai Lokasi',
        'fas fa-tools' => 'Pengerjaan / Lapangan',
        'fas fa-clipboard-check' => 'Konfirmasi Selesai',
        'fas fa-file-alt' => 'Pemeriksaan Berkas',
        'fas fa-file-contract' => 'Dokumen Terbit',
        'fas fa-check-double' => 'Tuntas Sempurna',
        'fas fa-times-circle' => 'Ditolak',
        'fas fa-ban' => 'Dibatalkan',
        'fas fa-clock' => 'Menunggu / Pending',
        'fas fa-bell' => 'Pemberitahuan',
    ];

    protected function authorizeView(): void
    {
        Gate::authorize('viewAny', ServiceCatalog::class);
    }

    protected function authorizeManage(): void
    {
        Gate::authorize('create', ServiceCatalog::class);
    }

    public function mount($id = null): void
    {
        $this->authorizeView();

        $this->serviceId = $id ?: request()->query('service_id');
        $this->formId = request()->query('form_id');
        $this->mountWithProgressiveDeferredLoad();

        if ($this->readyToLoad) {
            $this->loadDropdownData();
            $this->initManager();
        }
    }

    public function loadDataInit(): void
    {
        $this->authorizeView();
        $this->readyToLoad = true;
        $this->loadDropdownData();
        $this->initManager();
    }

    public function loadDropdownData(): void
    {
        $this->authorizeView();

        $this->availableServices = ServiceCatalog::orderBy('name')
            ->get(['id', 'name', 'type', 'parent_id'])
            ->map(static function (ServiceCatalog $s): array {
                $prefix = $s->parent_id ? '— ' : '';

                return [
                    'value' => (string) $s->id,
                    'label' => $prefix.$s->name.' ('.($s->type ?: 'Layanan').')',
                ];
            })
            ->values()
            ->all();

        $this->roleOptions = Role::query()
            ->where('name', '!=', 'SUPER-ADMIN')
            ->orderByDesc('level')
            ->orderBy('name')
            ->get(['name'])
            ->map(static fn (Role $r): array => [
                'value' => (string) $r->name,
                'label' => (string) $r->name,
            ])
            ->values()
            ->all();
    }

    public function updatedStatusCategory($value): void
    {
        $category = strtolower((string) $value);
        if (! $this->isEdit && $category === 'cancel') {
            $this->statusRequiresNote = true;
        }

        if (in_array($category, ['selesai', 'cancel'], true) && ! $this->statusAllowRevision) {
            $this->statusSlaHours = null;
        }
    }

    public function updatedServiceId($value): void
    {
        $this->authorizeView();
        $this->serviceId = (is_numeric($value) && (int) $value > 0) ? (int) $value : null;
        $this->formId = null;
        $this->initManager();
    }

    public function initManager(): void
    {
        if ($this->serviceId) {
            $service = ServiceCatalog::with('form')->find($this->serviceId);
            if ($service) {
                $this->serviceName = $service->name;
                $effectiveForm = $service->effective_form;
                if (! $effectiveForm) {
                    $effectiveForm = Form::first();
                }

                if ($effectiveForm) {
                    $this->formId = $effectiveForm->id;
                    $this->formName = $effectiveForm->name;
                } else {
                    $this->formName = 'Formulir Standar Layanan';
                }
            } else {
                $this->fallbackDefault();
            }
        } elseif ($this->formId) {
            $form = Form::find($this->formId);
            if ($form) {
                $this->formName = $form->name;
                $this->serviceName = 'Semua Layanan Terkait Form: '.$form->name;
            } else {
                $this->fallbackDefault();
            }
        } else {
            $this->fallbackDefault();
        }

        // Auto-seed default statuses if empty ONLY when current user has manage permission (never mutate on read-only view)
        if ($this->formId && $this->canManageCurrentUser()) {
            $statusCount = FormStatus::where('form_id', $this->formId)->count();
            if ($statusCount === 0) {
                StatusHelper::seedDefaultStatusesForForm((int) $this->formId);
            }
        }

        $this->loadStatuses();
    }

    private function canManageCurrentUser(): bool
    {
        return Gate::allows('create', ServiceCatalog::class);
    }

    private function fallbackDefault(): void
    {
        $defaultForm = Form::first();
        if ($defaultForm) {
            $this->formId = $defaultForm->id;
            $this->formName = $defaultForm->name;
            $this->serviceName = 'Seluruh Layanan (Alur Status Terpadu)';
        }
    }

    public function loadStatuses(): void
    {
        $this->authorizeView();

        if ($this->formId) {
            $this->statuses = FormStatus::where('form_id', $this->formId)
                ->orderBy('order')
                ->get()
                ->toArray();
        } else {
            $this->statuses = [];
        }
    }

    protected function refreshFromStatusOptions(?int $excludeStatusId = null): void
    {
        $this->fromStatusOptions = collect($this->statuses)
            ->filter(static function (array $st) use ($excludeStatusId): bool {
                if ($excludeStatusId !== null && (int) ($st['id'] ?? 0) === $excludeStatusId) {
                    return false;
                }

                $category = strtolower((string) ($st['category'] ?? 'diproses'));
                $allowRevision = (bool) ($st['allow_revision'] ?? false);

                return $allowRevision || ! in_array($category, ['selesai', 'cancel'], true);
            })
            ->map(static fn (array $st): array => [
                'value' => strtoupper(trim((string) ($st['key'] ?? ''))),
                'label' => (string) ($st['label'] ?? $st['key']).' ('.strtoupper(trim((string) ($st['key'] ?? ''))).')',
            ])
            ->filter(static fn (array $item): bool => $item['value'] !== '')
            ->values()
            ->all();
    }

    public function createStatus(): void
    {
        $this->authorizeManage();

        $this->isEdit = false;
        $this->editingStatusId = null;
        $this->statusKey = '';
        $this->statusCategory = 'diproses';
        $this->statusLabel = '';
        $this->statusDesc = '';
        $this->statusColor = 'primary';
        $this->statusIcon = 'fas fa-info-circle';
        $this->statusOrder = count($this->statuses) + 1;
        $this->statusSlaHours = null;
        $this->statusAllowedRoles = [];
        $this->statusRequiresNote = false;
        $this->statusAllowedFromKeys = [];
        $this->statusAllowRequester = false;
        $this->statusAllowRevision = false;
        $this->statusNotifyApplicant = true;
        $this->refreshFromStatusOptions(null);
        $this->resetValidation();

        $this->showFormModal = true;
        $this->dispatch('select2:sync-values');
    }

    public function editStatus($id): void
    {
        $this->authorizeManage();

        if (! $this->formId) {
            abort(404);
        }

        $status = FormStatus::query()
            ->where('form_id', $this->formId)
            ->findOrFail((int) $id);
        $this->isEdit = true;
        $this->editingStatusId = $status->id;
        $this->statusKey = $status->key;
        $this->statusCategory = $status->category ?? 'diproses';
        $this->statusLabel = $status->label;
        $this->statusDesc = $status->desc;
        $this->statusColor = $status->color ?: 'primary';
        $this->statusIcon = $status->icon ?: 'fas fa-info-circle';
        $this->statusOrder = $status->order;
        $this->statusSlaHours = $status->sla_hours !== null ? (int) $status->sla_hours : null;
        $this->statusAllowedRoles = is_array($status->allowed_roles)
            ? array_values(array_filter(
                array_map(static fn ($r): string => trim((string) $r), $status->allowed_roles),
                static fn (string $r): bool => $r !== '' && strtoupper($r) !== 'SUPER-ADMIN'
            ))
            : [];
        $this->statusRequiresNote = (bool) ($status->requires_note ?? false);
        $this->statusAllowedFromKeys = is_array($status->allowed_from_keys)
            ? array_values(array_unique(array_filter(
                array_map(static fn ($k): string => strtoupper(trim((string) $k)), $status->allowed_from_keys),
                static fn (string $k): bool => $k !== '' && $k !== strtoupper((string) $status->key)
            )))
            : [];
        $this->statusAllowRequester = (bool) ($status->allow_requester ?? false);
        $this->statusAllowRevision = (bool) ($status->allow_revision ?? false);
        $this->statusNotifyApplicant = $status->notify_applicant === null ? true : (bool) $status->notify_applicant;
        $this->refreshFromStatusOptions((int) $status->id);
        $this->resetValidation();

        $this->showFormModal = true;
        $this->dispatch('select2:sync-values');
    }

    public function selectIcon(string $icon): void
    {
        $this->authorizeManage();
        $this->statusIcon = trim(strip_tags($icon));
    }

    public function selectColor(string $color): void
    {
        $this->authorizeManage();
        if (in_array($color, ['primary', 'secondary', 'info', 'success', 'warning', 'danger', 'dark'], true)) {
            $this->statusColor = $color;
        }
    }

    public function saveStatus(): void
    {
        $this->authorizeManage();

        if ($this->statusSlaHours === '' || $this->statusSlaHours === 0 || $this->statusSlaHours === '0') {
            $this->statusSlaHours = null;
        }

        $this->validate([
            'statusKey' => 'required|string|max:50',
            'statusCategory' => 'required|in:diajukan,diproses,selesai,cancel',
            'statusLabel' => 'required|string|max:100',
            'statusDesc' => 'nullable|string|max:255',
            'statusColor' => 'required|in:primary,secondary,info,success,warning,danger,dark',
            'statusIcon' => 'required|string|max:100',
            'statusOrder' => 'required|integer|min:0',
            'statusSlaHours' => 'nullable|integer|min:1|max:8760',
            'statusAllowedRoles' => 'array',
            'statusAllowedRoles.*' => 'string|max:100',
            'statusRequiresNote' => 'boolean',
            'statusAllowedFromKeys' => 'array',
            'statusAllowedFromKeys.*' => 'string|max:50',
            'statusAllowRequester' => 'boolean',
            'statusAllowRevision' => 'boolean',
            'statusNotifyApplicant' => 'boolean',
        ]);

        if (! $this->formId) {
            $this->alertMessageError('Gagal', 'Formulir belum terhubung dengan layanan ini.');

            return;
        }

        // Clean status key to uppercase format
        $formattedKey = strtoupper(trim((string) preg_replace('/[^a-zA-Z0-9_]/', '_', (string) $this->statusKey)));
        $cleanRoles = array_values(array_unique(array_filter(
            array_map(static fn ($r): string => trim((string) $r), $this->statusAllowedRoles),
            static fn (string $r): bool => $r !== '' && strtoupper($r) !== 'SUPER-ADMIN'
        )));
        $cleanFromKeys = array_values(array_unique(array_filter(
            array_map(static fn ($k): string => strtoupper(trim((string) $k)), $this->statusAllowedFromKeys),
            static fn (string $k): bool => $k !== '' && $k !== $formattedKey
        )));
        $isTerminalCategory = in_array(strtolower((string) $this->statusCategory), ['selesai', 'cancel'], true)
            && ! $this->statusAllowRevision;
        $slaHours = (! $isTerminalCategory && $this->statusSlaHours !== null) ? (int) $this->statusSlaHours : null;

        $attributes = [
            'key' => $formattedKey,
            'category' => $this->statusCategory,
            'label' => $this->statusLabel,
            'desc' => $this->statusDesc,
            'color' => $this->statusColor,
            'icon' => $this->statusIcon,
            'order' => $this->statusOrder,
        ];

        if (Schema::hasColumn('form_statuses', 'sla_hours')) {
            $attributes['sla_hours'] = $slaHours;
            $attributes['allowed_roles'] = $cleanRoles !== [] ? $cleanRoles : null;
            $attributes['requires_note'] = $this->statusRequiresNote;
        }

        if (Schema::hasColumn('form_statuses', 'allowed_from_keys')) {
            $attributes['allowed_from_keys'] = $cleanFromKeys !== [] ? $cleanFromKeys : null;
            $attributes['allow_requester'] = $this->statusAllowRequester;
            $attributes['allow_revision'] = $this->statusAllowRevision;
            $attributes['notify_applicant'] = $this->statusNotifyApplicant;
        }

        if ($this->isEdit && $this->editingStatusId) {
            $status = FormStatus::query()
                ->where('form_id', $this->formId)
                ->findOrFail((int) $this->editingStatusId);

            $duplicate = FormStatus::query()
                ->where('form_id', $this->formId)
                ->where('key', $formattedKey)
                ->where('id', '!=', $status->id)
                ->exists();
            if ($duplicate) {
                $this->addError('statusKey', 'Key status ini sudah ada untuk form ini. Gunakan key yang berbeda.');

                return;
            }

            $status->update($attributes);
            $this->alertMessageSuccess('Berhasil', 'Status SOP layanan berhasil diperbarui.');
        } else {
            // Check if key already exists in this form
            $exists = FormStatus::where('form_id', $this->formId)->where('key', $formattedKey)->exists();
            if ($exists) {
                $this->addError('statusKey', 'Key status ini sudah ada untuk form ini. Gunakan key yang berbeda.');

                return;
            }

            FormStatus::create(array_merge(['form_id' => $this->formId], $attributes));
            $this->alertMessageSuccess('Berhasil', 'Tahapan status SOP baru berhasil ditambahkan.');
        }

        app(StatusRegistry::class)->flush();
        $this->syncSopWorkflowEngine();
        $this->showFormModal = false;
        $this->loadStatuses();
    }

    public function openCloneModal(): void
    {
        $this->authorizeManage();

        $statusCountsByForm = FormStatus::query()
            ->selectRaw('form_id, COUNT(*) as total')
            ->groupBy('form_id')
            ->pluck('total', 'form_id');

        $this->cloneSourceOptions = ServiceCatalog::query()
            ->with('form:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'parent_id', 'form_id'])
            ->filter(function (ServiceCatalog $svc) use ($statusCountsByForm): bool {
                $sourceFormId = $svc->form_id;
                if (! $sourceFormId || (int) $sourceFormId === (int) $this->formId) {
                    return false;
                }

                return (int) ($statusCountsByForm[$sourceFormId] ?? 0) > 0;
            })
            ->map(static function (ServiceCatalog $svc) use ($statusCountsByForm): array {
                $count = (int) ($statusCountsByForm[$svc->form_id] ?? 0);
                $prefix = $svc->parent_id ? '— ' : '';

                return [
                    'value' => (string) $svc->id,
                    'label' => "{$prefix}{$svc->name} ({$count} status)",
                ];
            })
            ->values()
            ->all();

        $this->cloneSourceServiceId = '';
        $this->resetValidation('cloneSourceServiceId');
        $this->showCloneModal = true;
        $this->dispatch('select2:sync-values');
    }

    public function cloneFromService(): void
    {
        $this->authorizeManage();

        $this->validate([
            'cloneSourceServiceId' => 'required|integer|min:1',
        ], [
            'cloneSourceServiceId.required' => 'Pilih layanan sumber alur SOP terlebih dahulu.',
        ]);

        if (! $this->formId) {
            $this->alertMessageError('Gagal', 'Formulir target belum terhubung dengan layanan ini.');

            return;
        }

        $sourceService = ServiceCatalog::with('form')->find((int) $this->cloneSourceServiceId);
        $sourceForm = $sourceService?->effective_form;

        if (! $sourceService || ! $sourceForm) {
            $this->addError('cloneSourceServiceId', 'Layanan sumber tidak ditemukan atau belum memiliki formulir.');

            return;
        }

        if ((int) $sourceForm->id === (int) $this->formId) {
            $this->addError('cloneSourceServiceId', 'Layanan sumber menggunakan formulir yang sama dengan layanan saat ini.');

            return;
        }

        $sourceStatuses = FormStatus::query()
            ->where('form_id', $sourceForm->id)
            ->orderBy('order')
            ->orderBy('id')
            ->get();

        if ($sourceStatuses->isEmpty()) {
            $this->addError('cloneSourceServiceId', 'Layanan sumber belum memiliki konfigurasi status SOP.');

            return;
        }

        $hasSlaCols = Schema::hasColumn('form_statuses', 'sla_hours');
        $hasRuleCols = Schema::hasColumn('form_statuses', 'allowed_from_keys');
        $targetFormId = (int) $this->formId;

        DB::transaction(static function () use ($targetFormId, $sourceStatuses, $hasSlaCols, $hasRuleCols): void {
            FormStatus::query()->where('form_id', $targetFormId)->delete();

            foreach ($sourceStatuses as $st) {
                $cleanRoles = is_array($st->allowed_roles)
                    ? array_values(array_filter(
                        array_map(static fn ($r): string => trim((string) $r), $st->allowed_roles),
                        static fn (string $r): bool => $r !== '' && strtoupper($r) !== 'SUPER-ADMIN'
                    ))
                    : [];

                $payload = [
                    'form_id' => $targetFormId,
                    'key' => $st->key,
                    'category' => $st->category,
                    'label' => $st->label,
                    'desc' => $st->desc,
                    'color' => $st->color,
                    'icon' => $st->icon,
                    'order' => $st->order,
                ];

                if ($hasSlaCols) {
                    $payload['sla_hours'] = $st->sla_hours;
                    $payload['allowed_roles'] = $cleanRoles !== [] ? $cleanRoles : null;
                    $payload['requires_note'] = (bool) ($st->requires_note ?? false);
                }

                if ($hasRuleCols) {
                    $payload['allowed_from_keys'] = is_array($st->allowed_from_keys) && $st->allowed_from_keys !== []
                        ? array_values($st->allowed_from_keys)
                        : null;
                    $payload['allow_requester'] = (bool) ($st->allow_requester ?? false);
                    $payload['allow_revision'] = (bool) ($st->allow_revision ?? false);
                    $payload['notify_applicant'] = $st->notify_applicant === null ? true : (bool) $st->notify_applicant;
                }

                FormStatus::query()->create($payload);
            }
        });

        app(StatusRegistry::class)->flush();
        $this->syncSopWorkflowEngine();
        $this->showCloneModal = false;
        $this->cloneSourceServiceId = '';
        $this->loadStatuses();

        $this->alertMessageSuccess(
            'Alur SOP Disalin',
            "Sebanyak {$sourceStatuses->count()} status beserta aturan SOP berhasil disalin dari {$sourceService->name}."
        );
    }

    public function deleteStatus($id): void
    {
        $this->authorizeManage();

        if (! $this->formId) {
            abort(404);
        }

        $status = FormStatus::query()
            ->where('form_id', $this->formId)
            ->findOrFail((int) $id);

        $status->delete();
        app(StatusRegistry::class)->flush();
        $this->syncSopWorkflowEngine();
        $this->alertMessageSuccess('Berhasil', 'Tahapan status SOP berhasil dihapus.');
        $this->loadStatuses();
    }

    public function moveUp($index): void
    {
        $this->authorizeManage();

        if ($this->formId && $index > 0 && isset($this->statuses[$index]) && isset($this->statuses[$index - 1])) {
            $current = FormStatus::query()->where('form_id', $this->formId)->find((int) $this->statuses[$index]['id']);
            $prev = FormStatus::query()->where('form_id', $this->formId)->find((int) $this->statuses[$index - 1]['id']);

            if ($current && $prev) {
                $tempOrder = $prev->order;
                $prev->update(['order' => $current->order]);
                $current->update(['order' => $tempOrder]);
                app(StatusRegistry::class)->flush();
                $this->syncSopWorkflowEngine();
                $this->loadStatuses();
            }
        }
    }

    public function moveDown($index): void
    {
        $this->authorizeManage();

        if ($this->formId && $index < count($this->statuses) - 1 && isset($this->statuses[$index]) && isset($this->statuses[$index + 1])) {
            $current = FormStatus::query()->where('form_id', $this->formId)->find((int) $this->statuses[$index]['id']);
            $next = FormStatus::query()->where('form_id', $this->formId)->find((int) $this->statuses[$index + 1]['id']);

            if ($current && $next) {
                $tempOrder = $next->order;
                $next->update(['order' => $current->order]);
                $current->update(['order' => $tempOrder]);
                app(StatusRegistry::class)->flush();
                $this->syncSopWorkflowEngine();
                $this->loadStatuses();
            }
        }
    }

    public function resetToDefaultWorkflow(): void
    {
        $this->authorizeManage();

        if (! $this->formId) {
            return;
        }

        $form = Form::find($this->formId);
        FormStatus::where('form_id', $this->formId)->delete();
        StatusHelper::seedDefaultStatusesForForm((int) $this->formId);

        $this->loadStatuses();

        $formLabel = $form?->name ? " untuk {$form->name}" : '';
        $this->alertMessageSuccess(
            'Berhasil',
            "Alur SOP status{$formLabel} berhasil di-reset ke standar sistem."
        );
    }

    protected function syncSopWorkflowEngine(): void
    {
        if ($this->formId && class_exists(WorkflowEngineService::class) && app()->bound(WorkflowEngineService::class)) {
            app(WorkflowEngineService::class)->syncFormSopDefinition((int) $this->formId, auth()->user());
        }
    }

    public function render()
    {
        $this->authorizeView();
        $user = auth()->user();
        $canManage = $user !== null && ($user->hasRole('SUPER-ADMIN') || $user->can('services.manage'));

        return view('livewire.system.dinamis-form.service.service-status-manager', [
            'statuses' => $this->statuses,
            'serviceName' => $this->serviceName,
            'formName' => $this->formName,
            'availableServices' => $this->availableServices,
            'colorOptions' => $this->colorOptions,
            'iconPresets' => $this->iconPresets,
            'categoryOptions' => $this->categoryOptions,
            'showFormModal' => $this->showFormModal,
            'isEdit' => $this->isEdit,
            'statusKey' => $this->statusKey,
            'statusCategory' => $this->statusCategory,
            'statusLabel' => $this->statusLabel,
            'statusDesc' => $this->statusDesc,
            'statusColor' => $this->statusColor,
            'statusIcon' => $this->statusIcon,
            'statusOrder' => $this->statusOrder,
            'statusSlaHours' => $this->statusSlaHours,
            'statusAllowedRoles' => $this->statusAllowedRoles,
            'statusRequiresNote' => $this->statusRequiresNote,
            'statusAllowedFromKeys' => $this->statusAllowedFromKeys,
            'statusAllowRequester' => $this->statusAllowRequester,
            'statusAllowRevision' => $this->statusAllowRevision,
            'statusNotifyApplicant' => $this->statusNotifyApplicant,
            'roleOptions' => $this->roleOptions,
            'fromStatusOptions' => $this->fromStatusOptions,
            'showCloneModal' => $this->showCloneModal,
            'cloneSourceServiceId' => $this->cloneSourceServiceId,
            'cloneSourceOptions' => $this->cloneSourceOptions,
            'canManage' => $canManage,
        ])
            ->layout($this->layout)
            ->title($this->title);
    }
}
