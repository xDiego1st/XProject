<?php

declare(strict_types=1);

namespace App\Livewire\Platform\Notifications;

use App\Models\Notification;
use App\Models\NotificationTemplate;
use App\Models\User;
use App\Platform\Notification\TemplateRenderer;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithTableFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class NotificationTemplateStudio extends Component
{
    use WithCustomPagination, WithTableFilter;

    public bool $embedded = false;

    // Filter Properties (explicitly declared for PHP 8.5 compliance)
    public string $filter_category = '';

    public string $filter_status = '';

    public string $filter_channel = '';

    public array $categoryOptions = [];

    public array $statusOptions = [];

    public array $channelOptions = [];

    public array $editCategoryOptions = [];

    // Studio Editor State
    public bool $showEditor = false;

    #[Locked]
    public ?int $editingTemplateId = null;

    public string $editName = '';

    public string $editKey = '';

    public string $editCategory = 'workflow';

    public string $editTriggerEvent = '';

    public bool $editIsActive = true;

    public bool $editIsSystem = false;

    public bool $channelInApp = true;

    public bool $channelEmail = true;

    public bool $channelWhatsapp = false;

    public bool $channelBroadcast = false;

    public bool $useWaHeader = true;

    public bool $useWaFooter = true;

    public string $editInAppTitle = '';

    public string $editInAppBody = '';

    public string $editInAppUrl = '/dashboard';

    public string $editEmailSubject = '';

    public string $editEmailBody = '';

    public string $editWaBody = '';

    public string $previewTab = 'in_app';

    /**
     * @var array<string, string>
     */
    public array $previewOutput = [
        'title' => '',
        'body' => '',
        'action_url' => '#',
        'email_subject' => '',
        'email_body' => '',
        'wa_body' => '',
    ];

    /**
     * @var array<int, array{token: string, label: string}>
     */
    public array $quickPlaceholders = [
        ['token' => '{{user_name}}', 'label' => 'Nama Pengguna'],
        ['token' => '{{app_name}}', 'label' => 'Nama Aplikasi'],
        ['token' => '{{status}}', 'label' => 'Status'],
        ['token' => '{{reference_number}}', 'label' => 'Nomor Referensi'],
        ['token' => '{{tanggal}}', 'label' => 'Tanggal'],
        ['token' => '{{waktu}}', 'label' => 'Waktu'],
        ['token' => '{{note}}', 'label' => 'Catatan'],
        ['token' => '{{contact_phone}}', 'label' => 'Kontak Resmi'],
    ];

    public function mount(bool $embedded = false): void
    {
        $this->authorizeStudio();
        $this->embedded = $embedded;
        $this->sortColumn = 'category';
        $this->sortDirection = 'asc';

        $this->editCategoryOptions = [
            ['value' => 'workflow', 'label' => 'Alur Kerja (Workflow)'],
            ['value' => 'account', 'label' => 'Akun Pengguna'],
            ['value' => 'security', 'label' => 'Keamanan & OTP'],
            ['value' => 'security_alert', 'label' => 'Peringatan Keamanan'],
            ['value' => 'iam', 'label' => 'IAM & Hak Akses'],
            ['value' => 'system', 'label' => 'Sistem'],
            ['value' => 'customer', 'label' => 'Pengguna Publik'],
            ['value' => 'internal', 'label' => 'Petugas Internal'],
            ['value' => 'general', 'label' => 'Umum'],
        ];

        $this->categoryOptions = array_merge(
            [['value' => '', 'label' => 'Semua Kategori']],
            $this->editCategoryOptions
        );

        $this->statusOptions = [
            ['value' => '', 'label' => 'Semua Status'],
            ['value' => 'active', 'label' => 'Aktif'],
            ['value' => 'inactive', 'label' => 'Nonaktif'],
        ];

        $this->channelOptions = [
            ['value' => '', 'label' => 'Semua Channel'],
            ['value' => 'in_app', 'label' => 'In-App'],
            ['value' => 'email', 'label' => 'Email'],
            ['value' => 'whatsapp', 'label' => 'WhatsApp'],
            ['value' => 'broadcast', 'label' => 'Broadcast (Reverb)'],
        ];

        $this->refreshPreview();
    }

    protected function authorizeStudio(): void
    {
        $user = auth()->user();
        if (! $user || (
            ! $user->hasAnyRole(['SUPER-ADMIN', 'ADMIN'])
            && ! $user->can('notifications.manage')
            && ! $user->can('notifications.templates.manage')
            && ! $user->can('whatsapp-templates.manage')
        )) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk mengelola Notification Template Studio.');
        }
    }

    public function filterDefinitions(): array
    {
        return [
            'filter_category' => [],
            'filter_status' => [],
            'filter_channel' => [],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_category',
                'label' => 'Kategori',
                'type' => 'select2',
                'options' => 'categoryOptions',
                'col' => 'col-md-4',
            ],
            [
                'key' => 'filter_channel',
                'label' => 'Saluran (Channel)',
                'type' => 'select2',
                'options' => 'channelOptions',
                'col' => 'col-md-4',
            ],
            [
                'key' => 'filter_status',
                'label' => 'Status',
                'type' => 'select2',
                'options' => 'statusOptions',
                'col' => 'col-md-4',
            ],
        ];
    }

    public function search(): Builder
    {
        $query = NotificationTemplate::query()->with('updater:id,name');

        if (! empty($this->textSearch)) {
            $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = '%'.trim((string) $this->textSearch).'%';
            $query->where(function (Builder $q) use ($likeOp, $term): void {
                $q->where('name', $likeOp, $term)
                    ->orWhere('key', $likeOp, $term)
                    ->orWhere('trigger_event', $likeOp, $term)
                    ->orWhere('in_app_title', $likeOp, $term)
                    ->orWhere('email_subject', $likeOp, $term);
            });
        }

        if ($this->filter_category !== '') {
            $query->where('category', $this->filter_category);
        }

        if ($this->filter_status === 'active') {
            $query->where('is_active', true);
        } elseif ($this->filter_status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($this->filter_channel !== '') {
            $query->whereJsonContains('channels', $this->filter_channel);
        }

        return $query;
    }

    public function openCreateModal(): void
    {
        $this->authorizeStudio();
        $this->resetEditor();
        $this->showEditor = true;
        $this->refreshPreview();
    }

    public function openEditModal(int $templateId): void
    {
        $this->authorizeStudio();
        $template = NotificationTemplate::findOrFail($templateId);

        $this->editingTemplateId = (int) $template->id;
        $this->editName = (string) $template->name;
        $this->editKey = (string) $template->key;
        $this->editCategory = (string) ($template->category ?: 'workflow');
        $this->editTriggerEvent = (string) ($template->trigger_event ?? '');
        $this->editIsActive = (bool) $template->is_active;
        $this->editIsSystem = (bool) $template->is_system;

        $channels = $template->resolvedChannels();
        $this->channelInApp = in_array('in_app', $channels, true);
        $this->channelEmail = in_array('email', $channels, true);
        $this->channelWhatsapp = in_array('whatsapp', $channels, true);
        $this->channelBroadcast = in_array('broadcast', $channels, true);
        $this->useWaHeader = $template->use_global_header;
        $this->useWaFooter = $template->use_global_footer;

        $this->editInAppTitle = (string) ($template->in_app_title ?? '');
        $this->editInAppBody = (string) ($template->in_app_body ?? '');
        $this->editInAppUrl = (string) ($template->in_app_url ?? '/dashboard');
        $this->editEmailSubject = (string) ($template->email_subject ?? '');
        $this->editEmailBody = (string) ($template->email_body ?? '');
        $this->editWaBody = (string) ($template->wa_body ?? '');

        if ($this->channelInApp) {
            $this->previewTab = 'in_app';
        } elseif ($this->channelEmail) {
            $this->previewTab = 'email';
        } elseif ($this->channelWhatsapp) {
            $this->previewTab = 'whatsapp';
        }

        $this->showEditor = true;
        $this->refreshPreview();
    }

    public function closeEditor(): void
    {
        $this->showEditor = false;
        $this->resetEditor();
    }

    public function setPreviewTab(string $tab): void
    {
        if (in_array($tab, ['in_app', 'email', 'whatsapp'], true)) {
            $this->previewTab = $tab;
            $this->refreshPreview();
        }
    }

    public function insertPlaceholder(string $targetField, string $placeholder): void
    {
        $allowedFields = [
            'editInAppTitle',
            'editInAppBody',
            'editEmailSubject',
            'editEmailBody',
            'editWaBody',
        ];

        if (! in_array($targetField, $allowedFields, true)) {
            return;
        }

        $current = trim((string) $this->{$targetField});
        $this->{$targetField} = $current === '' ? $placeholder : $current.' '.$placeholder;
        $this->refreshPreview();
    }

    public function updated(string $property): void
    {
        if (str_starts_with($property, 'edit') || str_starts_with($property, 'channel') || str_starts_with($property, 'useWa')) {
            $this->refreshPreview();
        }
    }

    public function refreshPreview(): void
    {
        $tempTemplate = new NotificationTemplate([
            'key' => $this->editKey !== '' ? $this->editKey : 'preview.template',
            'name' => $this->editName !== '' ? $this->editName : 'Pratinjau Template',
            'category' => $this->editCategory,
            'channels' => $this->buildChannelsArray(),
            'in_app_title' => $this->editInAppTitle !== '' ? $this->editInAppTitle : 'Judul Notifikasi {{status}}',
            'in_app_body' => $this->editInAppBody !== '' ? $this->editInAppBody : 'Halo {{user_name}}, contoh isi notifikasi in-app untuk {{reference_number}}.',
            'in_app_url' => $this->editInAppUrl !== '' ? $this->editInAppUrl : '/dashboard',
            'email_subject' => $this->editEmailSubject !== '' ? $this->editEmailSubject : 'Subjek Email — {{app_name}}',
            'email_body' => $this->editEmailBody !== '' ? $this->editEmailBody : "Halo {{user_name}},\n\nContoh isi email notifikasi dari {{app_name}}.",
            'wa_body' => $this->editWaBody !== '' ? $this->editWaBody : 'Halo *{{user_name}}*, ini contoh pesan WhatsApp untuk {{reference_number}}.',
        ]);

        $sampleUser = new User([
            'name' => 'Budi Santoso',
            'username' => 'budi.santoso',
            'email' => 'budi.santoso@example.test',
        ]);

        $sampleData = [
            'user_name' => 'Budi Santoso',
            'nama' => 'Budi Santoso',
            'username' => 'budi.santoso',
            'email' => 'budi.santoso@example.test',
            'status' => 'Disetujui',
            'from_status' => 'Menunggu',
            'to_status' => 'Selesai',
            'reference_number' => 'REF-2026-001',
            'nomor_referensi' => 'REF-2026-001',
            'otp_code' => '482910',
            'ttl_minutes' => '10',
            'target_name' => 'Modul Laporan',
            'reviewer_notes' => 'Disetujui sesuai standar kebijakan.',
            'note' => 'Verifikasi berkas telah selesai.',
            'alert_title' => 'Aktivitas Login Baru',
            'alert_message' => 'Login terdeteksi dari perangkat desktop terpercaya.',
        ];

        $this->previewOutput = app(TemplateRenderer::class)->render($tempTemplate, $sampleUser, $sampleData);
    }

    public function saveTemplate(): void
    {
        $this->authorizeStudio();

        $channels = $this->buildChannelsArray();
        $activeChannels = array_values(array_filter(
            $channels,
            static fn (string $c): bool => ! in_array($c, ['no_wa_header', 'no_wa_footer'], true)
        ));

        if ($activeChannels === []) {
            $this->addError('channels', 'Pilih minimal satu saluran pengiriman.');

            return;
        }

        $rules = [
            'editName' => 'required|string|max:150',
            'editKey' => [
                'required',
                'string',
                'max:120',
                'regex:/^[a-zA-Z0-9_.]+$/',
                Rule::unique('notification_templates', 'key')->ignore($this->editingTemplateId),
            ],
            'editCategory' => 'required|in:customer,internal,security,account,iam,workflow,security_alert,system,general',
            'editTriggerEvent' => 'nullable|string|max:120',
            'editInAppTitle' => $this->channelInApp ? 'required|string|max:255' : 'nullable|string|max:255',
            'editInAppBody' => $this->channelInApp ? 'required|string' : 'nullable|string',
            'editInAppUrl' => 'nullable|string|max:500',
            'editEmailSubject' => $this->channelEmail ? 'required|string|max:255' : 'nullable|string|max:255',
            'editEmailBody' => $this->channelEmail ? 'required|string' : 'nullable|string',
            'editWaBody' => $this->channelWhatsapp ? 'required|string' : 'nullable|string',
        ];

        $this->validate($rules, [
            'editName.required' => 'Nama template wajib diisi.',
            'editKey.required' => 'Key template wajib diisi.',
            'editKey.regex' => 'Key template hanya boleh berisi huruf, angka, titik (.), dan garis bawah (_).',
            'editKey.unique' => 'Key template sudah digunakan.',
            'editInAppTitle.required' => 'Judul In-App wajib diisi saat channel In-App aktif.',
            'editInAppBody.required' => 'Isi pesan In-App wajib diisi saat channel In-App aktif.',
            'editEmailSubject.required' => 'Subjek Email wajib diisi saat channel Email aktif.',
            'editEmailBody.required' => 'Isi pesan Email wajib diisi saat channel Email aktif.',
            'editWaBody.required' => 'Isi pesan WhatsApp wajib diisi saat channel WhatsApp aktif.',
        ]);

        $template = $this->editingTemplateId
            ? NotificationTemplate::findOrFail($this->editingTemplateId)
            : new NotificationTemplate;

        $normalizedKey = strtolower(trim($this->editKey));
        $safeInAppUrl = $this->editInAppUrl !== ''
            ? Notification::resolveSafeRedirectUrl($this->editInAppUrl, '/dashboard')
            : null;

        $combinedText = implode("\n", [
            $this->editInAppTitle,
            $this->editInAppBody,
            $this->editEmailSubject,
            $this->editEmailBody,
            $this->editWaBody,
        ]);
        preg_match_all('/\{\{?\s*([a-zA-Z0-9_]+)\s*\}\}?/', $combinedText, $matches);
        $extractedPlaceholders = array_values(array_unique(array_filter($matches[1] ?? [])));

        $template->forceFill([
            'key' => $normalizedKey,
            'name' => trim($this->editName),
            'category' => $this->editCategory,
            'trigger_event' => trim($this->editTriggerEvent) !== '' ? trim($this->editTriggerEvent) : $normalizedKey,
            'channels' => $channels,
            'in_app_title' => $this->editInAppTitle !== '' ? $this->editInAppTitle : null,
            'in_app_body' => $this->editInAppBody !== '' ? $this->editInAppBody : null,
            'in_app_url' => $safeInAppUrl,
            'email_subject' => $this->editEmailSubject !== '' ? $this->editEmailSubject : null,
            'email_body' => $this->editEmailBody !== '' ? $this->editEmailBody : null,
            'wa_body' => $this->editWaBody !== '' ? $this->editWaBody : null,
            'available_placeholders' => $extractedPlaceholders,
            'is_active' => $this->editIsActive,
            'updated_by' => auth()->id(),
        ])->save();

        $this->showEditor = false;
        $this->resetEditor();

        if (method_exists($this, 'alertMessage')) {
            $this->alertMessage('success', 'Template Disimpan', "Template '{$template->name}' berhasil disimpan.");
        }
    }

    public function toggleActive(int $templateId): void
    {
        $this->authorizeStudio();
        $template = NotificationTemplate::findOrFail($templateId);
        $template->is_active = ! $template->is_active;
        $template->updated_by = auth()->id();
        $template->save();

        if (method_exists($this, 'alertMessage')) {
            $status = $template->is_active ? 'diaktifkan' : 'dinonaktifkan';
            $this->alertMessage('success', 'Status Diperbarui', "Template '{$template->name}' berhasil {$status}.");
        }
    }

    public function deleteTemplate(int $templateId): void
    {
        $this->authorizeStudio();
        $template = NotificationTemplate::find($templateId);
        if (! $template) {
            return;
        }

        if ($template->is_system) {
            if (method_exists($this, 'alertMessage')) {
                $this->alertMessage('warning', 'Template Sistem Dilindungi', 'Template bawaan sistem tidak dapat dihapus, namun dapat dinonaktifkan atau disunting.');
            }

            return;
        }

        $name = $template->name;
        $template->delete();

        if (method_exists($this, 'alertMessage')) {
            $this->alertMessage('success', 'Template Dihapus', "Template '{$name}' berhasil dihapus.");
        }
    }

    /**
     * @return array<int, string>
     */
    protected function buildChannelsArray(): array
    {
        $channels = [];
        if ($this->channelInApp) {
            $channels[] = 'in_app';
        }
        if ($this->channelEmail) {
            $channels[] = 'email';
        }
        if ($this->channelWhatsapp) {
            $channels[] = 'whatsapp';
        }
        if ($this->channelBroadcast) {
            $channels[] = 'broadcast';
        }

        if (! $this->useWaHeader) {
            $channels[] = 'no_wa_header';
        }
        if (! $this->useWaFooter) {
            $channels[] = 'no_wa_footer';
        }

        return $channels;
    }

    protected function resetEditor(): void
    {
        $this->editingTemplateId = null;
        $this->editName = '';
        $this->editKey = '';
        $this->editCategory = 'workflow';
        $this->editTriggerEvent = '';
        $this->editIsActive = true;
        $this->editIsSystem = false;
        $this->channelInApp = true;
        $this->channelEmail = true;
        $this->channelWhatsapp = false;
        $this->channelBroadcast = false;
        $this->useWaHeader = true;
        $this->useWaFooter = true;
        $this->editInAppTitle = '';
        $this->editInAppBody = '';
        $this->editInAppUrl = '/dashboard';
        $this->editEmailSubject = '';
        $this->editEmailBody = '';
        $this->editWaBody = '';
        $this->previewTab = 'in_app';
        $this->resetValidation();
    }

    public function render()
    {
        $allowedSorts = ['id', 'name', 'key', 'category', 'is_active', 'updated_at'];
        $sortCol = in_array($this->sortColumn, $allowedSorts, true) ? $this->sortColumn : 'category';
        $sortDir = strtolower((string) $this->sortDirection) === 'desc' ? 'desc' : 'asc';

        $templates = $this->search()
            ->orderBy($sortCol, $sortDir)
            ->orderBy('id')
            ->paginate($this->perPage);

        $this->totalData = $templates->total();

        $view = view('livewire.platform.notifications.notification-template-studio', [
            'templates' => $templates,
        ]);

        if ($this->embedded) {
            return $view;
        }

        return $view->layout('layouts.base')->layoutData([
            'title' => 'Notification Template Studio',
        ]);
    }
}
