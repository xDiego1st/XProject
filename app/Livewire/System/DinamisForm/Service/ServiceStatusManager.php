<?php

declare(strict_types=1);

namespace App\Livewire\System\DinamisForm\Service;

use App\Helpers\StatusHelper;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormStatus;
use App\Models\ServiceCatalog;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Services\StatusRegistry;
use Livewire\Component;

class ServiceStatusManager extends Component
{
    use WithProgressiveDeferredLoad;

    public $layout = 'layouts.base';

    public $title = 'Pengaturan Status & Alur SOP Layanan';

    public $serviceId = null;

    public $formId = null;

    public $serviceName = '';

    public $formName = '';

    // Dropdown list for switching target service
    public $availableServices = [];

    // Status items list
    public $statuses = [];

    // Edit / Create modal state
    public $showFormModal = false;

    public $isEdit = false;

    public $statusIndex = null;

    public $editingStatusId = null;

    // Status Form attributes
    public $statusKey = '';

    public $statusCategory = 'diproses';

    public $statusLabel = '';

    public $statusDesc = '';

    public $statusColor = 'primary';

    public $statusIcon = 'fas fa-info-circle';

    public $statusOrder = 1;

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
        $user = auth()->user();
        if (! $user) {
            abort(403, 'Unauthorized.');
        }

        if (! app(FeatureFlagService::class)->isEnabled('module.service_catalog', $user)) {
            abort(403, 'Modul Katalog Layanan sedang dinonaktifkan.');
        }

        if (! $user->hasRole('SUPER-ADMIN') && ! $user->can('services.view') && ! $user->can('services.manage')) {
            abort(403, 'Anda tidak memiliki izin untuk melihat pengaturan status SOP layanan.');
        }
    }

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
            abort(403, 'Anda tidak memiliki izin untuk mengelola status SOP layanan.');
        }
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
        $this->readyToLoad = true;
        $this->loadDropdownData();
        $this->initManager();
    }

    public function loadDropdownData(): void
    {
        $options = [
            ['value' => '', 'label' => '-- Seluruh Layanan (Alur Standar Terpadu) --'],
        ];

        $services = ServiceCatalog::orderBy('name')->get(['id', 'name', 'type', 'parent_id'])->map(static function (ServiceCatalog $s): array {
            $prefix = $s->parent_id ? '— ' : '';

            return [
                'value' => (string) $s->id,
                'label' => $prefix.$s->name.' ('.($s->type ?: 'Layanan').')',
            ];
        })->toArray();

        $this->availableServices = array_merge($options, $services);
    }

    public function updatedServiceId($value): void
    {
        $this->serviceId = $value ?: null;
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
        $user = auth()->user();

        return $user !== null && ($user->hasRole('SUPER-ADMIN') || $user->can('services.manage'));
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
        if ($this->formId) {
            $this->statuses = FormStatus::where('form_id', $this->formId)
                ->orderBy('order')
                ->get()
                ->toArray();
        } else {
            $this->statuses = [];
        }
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

        $this->showFormModal = true;
        $this->dispatch('reinitselect2');
    }

    public function editStatus($id): void
    {
        $this->authorizeManage();

        $status = FormStatus::findOrFail($id);
        $this->isEdit = true;
        $this->editingStatusId = $status->id;
        $this->statusKey = $status->key;
        $this->statusCategory = $status->category ?? 'diproses';
        $this->statusLabel = $status->label;
        $this->statusDesc = $status->desc;
        $this->statusColor = $status->color ?: 'primary';
        $this->statusIcon = $status->icon ?: 'fas fa-info-circle';
        $this->statusOrder = $status->order;

        $this->showFormModal = true;
        $this->dispatch('reinitselect2');
    }

    public function selectIcon(string $icon): void
    {
        $this->statusIcon = $icon;
    }

    public function selectColor(string $color): void
    {
        $this->statusColor = $color;
    }

    public function saveStatus(): void
    {
        $this->authorizeManage();

        $this->validate([
            'statusKey' => 'required|string|max:50',
            'statusCategory' => 'required|in:diajukan,diproses,selesai,cancel',
            'statusLabel' => 'required|string|max:100',
            'statusDesc' => 'nullable|string|max:255',
            'statusColor' => 'required|string|max:30',
            'statusIcon' => 'required|string|max:100',
            'statusOrder' => 'required|integer|min:0',
        ]);

        if (! $this->formId) {
            $this->dispatch('toastMagic', status: 'error', title: 'Gagal', message: 'Formulir belum terhubung dengan layanan ini.');

            return;
        }

        // Clean status key to uppercase format
        $formattedKey = strtoupper(trim((string) preg_replace('/[^a-zA-Z0-9_]/', '_', (string) $this->statusKey)));

        if ($this->isEdit && $this->editingStatusId) {
            $status = FormStatus::findOrFail($this->editingStatusId);
            $status->update([
                'key' => $formattedKey,
                'category' => $this->statusCategory,
                'label' => $this->statusLabel,
                'desc' => $this->statusDesc,
                'color' => $this->statusColor,
                'icon' => $this->statusIcon,
                'order' => $this->statusOrder,
            ]);
            $this->dispatch('toastMagic', status: 'success', title: 'Berhasil', message: 'Status layanan berhasil diperbarui.');
        } else {
            // Check if key already exists in this form
            $exists = FormStatus::where('form_id', $this->formId)->where('key', $formattedKey)->exists();
            if ($exists) {
                $this->addError('statusKey', 'Key status ini sudah ada untuk form ini. Gunakan key yang berbeda.');

                return;
            }

            FormStatus::create([
                'form_id' => $this->formId,
                'key' => $formattedKey,
                'category' => $this->statusCategory,
                'label' => $this->statusLabel,
                'desc' => $this->statusDesc,
                'color' => $this->statusColor,
                'icon' => $this->statusIcon,
                'order' => $this->statusOrder,
            ]);
            $this->dispatch('toastMagic', status: 'success', title: 'Berhasil', message: 'Status baru berhasil ditambahkan.');
        }

        app(StatusRegistry::class)->flush();
        $this->showFormModal = false;
        $this->loadStatuses();
    }

    public function deleteStatus($id): void
    {
        $this->authorizeManage();

        $status = FormStatus::find($id);
        if ($status) {
            $status->delete();
            app(StatusRegistry::class)->flush();
            $this->dispatch('toastMagic', status: 'success', title: 'Berhasil', message: 'Status berhasil dihapus.');
            $this->loadStatuses();
        }
    }

    public function moveUp($index): void
    {
        $this->authorizeManage();

        if ($index > 0 && isset($this->statuses[$index]) && isset($this->statuses[$index - 1])) {
            $current = FormStatus::find($this->statuses[$index]['id']);
            $prev = FormStatus::find($this->statuses[$index - 1]['id']);

            if ($current && $prev) {
                $tempOrder = $prev->order;
                $prev->update(['order' => $current->order]);
                $current->update(['order' => $tempOrder]);
                app(StatusRegistry::class)->flush();
                $this->loadStatuses();
            }
        }
    }

    public function moveDown($index): void
    {
        $this->authorizeManage();

        if ($index < count($this->statuses) - 1 && isset($this->statuses[$index]) && isset($this->statuses[$index + 1])) {
            $current = FormStatus::find($this->statuses[$index]['id']);
            $next = FormStatus::find($this->statuses[$index + 1]['id']);

            if ($current && $next) {
                $tempOrder = $next->order;
                $next->update(['order' => $current->order]);
                $current->update(['order' => $tempOrder]);
                app(StatusRegistry::class)->flush();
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
        $this->dispatch(
            'toastMagic',
            status: 'success',
            title: 'Berhasil',
            message: "Alur SOP status{$formLabel} berhasil di-reset ke standar sistem."
        );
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
            'canManage' => $canManage,
        ])
            ->layout($this->layout)
            ->title($this->title);
    }
}
