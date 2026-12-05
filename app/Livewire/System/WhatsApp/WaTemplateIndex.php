<?php

namespace App\Livewire\System\WhatsApp;

use App\Models\NotificationTemplate;
use App\Models\WebSettings;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Services\WaNotificationService;
use App\Traits\WithCustomTraits;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class WaTemplateIndex extends Component
{
    use WithCustomTraits;
    use WithProgressiveDeferredLoad;

    // Filter & Tab & View Mode ('list' or 'grid')
    public string $viewMode = 'list';

    public string $activeTab = 'all';  // 'all', 'customer', 'internal', 'settings'

    public string $search = '';

    public string $statusFilter = 'all';  // 'all', 'active', 'inactive'

    // Create / Edit Modal State
    public bool $showEditModal = false;

    #[Locked]
    public ?int $editingTemplateId = null;

    public string $editName = '';

    public string $editEventKey = '';

    public string $editCategory = 'customer';

    public string $editDescription = '';

    public string $editMessage = '';

    public bool $editIsEnabled = true;

    public bool $editUseGlobalHeader = true;

    public bool $editUseGlobalFooter = true;

    public array $editRecipients = [];

    public array $editAvailablePlaceholders = [];

    public string $livePreview = '';

    // Test Modal State
    public bool $showTestModal = false;

    #[Locked]
    public ?int $testTemplateId = null;

    public string $testTemplateName = '';

    public string $testTargetPhone = '';

    public string $testCompiledPreview = '';

    public array $statusFilterOptions = [
        ['value' => 'all', 'label' => 'Semua Status (Aktif & Nonaktif)'],
        ['value' => 'active', 'label' => 'Hanya Template Aktif'],
        ['value' => 'inactive', 'label' => 'Hanya Template Nonaktif'],
    ];

    public array $categoryOptions = [
        ['value' => 'customer', 'label' => 'Pengguna Publik'],
        ['value' => 'internal', 'label' => 'Petugas Internal (Staf / Admin)'],
        ['value' => 'workflow', 'label' => 'Alur Kerja (Workflow)'],
        ['value' => 'security', 'label' => 'Keamanan & OTP'],
        ['value' => 'security_alert', 'label' => 'Peringatan Keamanan'],
        ['value' => 'account', 'label' => 'Akun Pengguna'],
        ['value' => 'iam', 'label' => 'IAM & Hak Akses'],
        ['value' => 'system', 'label' => 'Sistem'],
    ];

    // Global Settings State
    public bool $settingIsGloballyEnabled = true;

    public string $settingAppName = '';

    public string $settingContactPhone = '';

    public string $settingAppUrl = '';

    public string $settingHeader = '';

    public string $settingFooter = '';

    public function mount(): void
    {
        $this->authorizeManage();
        $user = auth()->user();

        $this->loadGlobalSettings();
        $this->testTargetPhone = (string) ($user->phone_e164 ?: $user->phone ?: '6281234567890');
        $this->mountWithProgressiveDeferredLoad();
    }

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if (! $user || (
            ! $user->hasAnyRole(['SUPER-ADMIN', 'ADMIN'])
            && ! $user->can('whatsapp-templates.manage')
            && ! $user->can('notifications.templates.manage')
        )) {
            abort(403, 'Akses ditolak. Anda tidak memiliki wewenang untuk mengelola Template Pesan WhatsApp.');
        }
    }

    public function loadGlobalSettings(): void
    {
        $this->settingIsGloballyEnabled = filter_var(
            WebSettings::get('wa.is_globally_enabled', config('wa-notifications.enabled', true)),
            FILTER_VALIDATE_BOOLEAN
        );
        $this->settingAppName = (string) WebSettings::get('wa.app_name', config('wa-notifications.settings.app_name', config('app.name', 'ProjectStarter')));
        $this->settingContactPhone = (string) WebSettings::get('wa.contact_phone', config('wa-notifications.settings.contact_phone', '6281234567890'));
        $this->settingAppUrl = (string) WebSettings::get('wa.app_url', config('wa-notifications.settings.app_url', config('app.url', 'http://localhost')));
        $this->settingHeader = (string) WebSettings::get('wa.header', config('wa-notifications.header', "🏛️ *{app_name}*\n━━━━━━━━━━━━━━━━━━━\n"));
        $this->settingFooter = (string) WebSettings::get('wa.footer', config('wa-notifications.footer', "\n━━━━━━━━━━━━━━━━━━━\n📞 Bantuan: {contact_phone}\n_Pesan otomatis dikirim oleh sistem resmi._"));
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function setViewMode(string $mode): void
    {
        if (in_array($mode, ['list', 'grid'], true)) {
            $this->viewMode = $mode;
        }
    }

    public function updatedEditMessage(): void
    {
        $this->updateLivePreview();
    }

    public function updatedEditUseGlobalHeader(): void
    {
        $this->updateLivePreview();
    }

    public function updatedEditUseGlobalFooter(): void
    {
        $this->updateLivePreview();
    }

    public function updateLivePreview(): void
    {
        $waService = app(WaNotificationService::class);
        $this->livePreview = $waService->getCompiledPreview(
            $this->editMessage,
            [],
            $this->editUseGlobalHeader,
            $this->editUseGlobalFooter
        );
    }

    public function toggleStatus(int $templateId): void
    {
        $this->authorizeManage();
        $template = NotificationTemplate::findOrFail($templateId);
        $template->is_active = ! $template->is_active;
        $template->updated_by = auth()->id();
        $template->save();

        $statusLabel = $template->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $this->alertMessage(
            'success',
            'Status Berhasil Diubah',
            "Template {$template->name} berhasil {$statusLabel}."
        );
    }

    public function openCreateModal(): void
    {
        $this->authorizeManage();
        $this->resetEditForm();
        $this->editingTemplateId = null;
        $this->editName = '';
        $this->editEventKey = '';
        $this->editCategory = 'customer';
        $this->editDescription = '';
        $this->editMessage = '';
        $this->editIsEnabled = true;
        $this->editUseGlobalHeader = true;
        $this->editUseGlobalFooter = true;
        $this->editRecipients = [];
        $this->editAvailablePlaceholders = [
            ['placeholder' => '{nama}', 'label' => 'Nama Pengguna / Pemohon', 'example' => 'Budi Santoso'],
            ['placeholder' => '{app_name}', 'label' => 'Nama Aplikasi', 'example' => $this->settingAppName ?: config('app.name', 'Project Starter')],
            ['placeholder' => '{tanggal}', 'label' => 'Tanggal & Waktu', 'example' => now()->format('d M Y H:i')],
            ['placeholder' => '{nomor_referensi}', 'label' => 'Nomor Referensi', 'example' => 'REG-202611-001'],
            ['placeholder' => '{status}', 'label' => 'Status Permohonan', 'example' => 'Diverifikasi'],
            ['placeholder' => '{catatan}', 'label' => 'Catatan Tambahan', 'example' => 'Berkas persyaratan lengkap.'],
            ['placeholder' => '{contact_phone}', 'label' => 'Kontak Layanan', 'example' => $this->settingContactPhone ?: '6281234567890'],
        ];

        $this->updateLivePreview();
        $this->showEditModal = true;
    }

    public function openEditModal(int $templateId): void
    {
        $this->authorizeManage();
        $template = NotificationTemplate::findOrFail($templateId);

        $this->editingTemplateId = $template->id;
        $this->editName = $template->name;
        $this->editEventKey = $template->key ?: (string) $template->trigger_event;
        $this->editCategory = $template->category;
        $this->editDescription = '';
        $this->editMessage = (string) $template->wa_body;
        $this->editIsEnabled = (bool) $template->is_active;
        $this->editUseGlobalHeader = $template->use_global_header;
        $this->editUseGlobalFooter = $template->use_global_footer;
        $this->editRecipients = [];

        $rawPlaceholders = is_array($template->available_placeholders) ? $template->available_placeholders : [];
        $normalizedPlaceholders = [];
        foreach ($rawPlaceholders as $ph) {
            if (is_array($ph) && isset($ph['placeholder'])) {
                $normalizedPlaceholders[] = [
                    'placeholder' => (string) $ph['placeholder'],
                    'label' => (string) ($ph['label'] ?? $ph['placeholder']),
                    'example' => (string) ($ph['example'] ?? ''),
                ];
            } elseif (is_string($ph) && trim($ph) !== '') {
                $clean = trim($ph, '{} ');
                $normalizedPlaceholders[] = [
                    'placeholder' => '{'.$clean.'}',
                    'label' => ucwords(str_replace('_', ' ', $clean)),
                    'example' => 'Contoh '.ucwords(str_replace('_', ' ', $clean)),
                ];
            }
        }

        $this->editAvailablePlaceholders = $normalizedPlaceholders !== [] ? $normalizedPlaceholders : [
            ['placeholder' => '{nama}', 'label' => 'Nama Pengguna', 'example' => 'Budi Santoso'],
            ['placeholder' => '{app_name}', 'label' => 'Nama Aplikasi', 'example' => $this->settingAppName ?: config('app.name', 'ProjectStarter')],
            ['placeholder' => '{tanggal}', 'label' => 'Tanggal & Waktu', 'example' => now()->format('d M Y H:i')],
            ['placeholder' => '{nomor_referensi}', 'label' => 'Nomor Referensi', 'example' => 'REG-202611-001'],
            ['placeholder' => '{status}', 'label' => 'Status Permohonan', 'example' => 'Diverifikasi'],
            ['placeholder' => '{catatan}', 'label' => 'Catatan Tambahan', 'example' => 'Berkas persyaratan lengkap.'],
            ['placeholder' => '{contact_phone}', 'label' => 'Kontak Layanan', 'example' => $this->settingContactPhone ?: '6281234567890'],
        ];

        $this->updateLivePreview();
        $this->showEditModal = true;
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->resetEditForm();
    }

    protected function resetEditForm(): void
    {
        $this->editingTemplateId = null;
        $this->editName = '';
        $this->editEventKey = '';
        $this->editCategory = 'customer';
        $this->editDescription = '';
        $this->editMessage = '';
        $this->editIsEnabled = true;
        $this->editUseGlobalHeader = true;
        $this->editUseGlobalFooter = true;
        $this->editRecipients = [];
        $this->editAvailablePlaceholders = [];
        $this->livePreview = '';
    }

    public function insertPlaceholder(string $placeholder): void
    {
        $this->editMessage .= ' '.$placeholder;
        $this->updateLivePreview();
    }

    public function saveTemplate(): void
    {
        $this->authorizeManage();
        $isNew = empty($this->editingTemplateId);

        $rules = [
            'editName' => 'required|string|max:150',
            'editCategory' => 'required|in:customer,internal,security,account,iam,workflow,security_alert,system',
            'editMessage' => 'required|string|min:5',
            'editEventKey' => [
                'required',
                'string',
                'max:120',
                'regex:/^[a-zA-Z0-9_.]+$/',
                Rule::unique('notification_templates', 'key')
                    ->ignore($this->editingTemplateId),
            ],
        ];

        $this->validate($rules, [
            'editName.required' => 'Nama template wajib diisi.',
            'editEventKey.required' => 'Kunci event (event key) wajib diisi.',
            'editEventKey.regex' => 'Kunci event hanya boleh berisi huruf, angka, titik (.), dan garis bawah (_).',
            'editEventKey.unique' => 'Kunci event sudah digunakan oleh template lain.',
            'editCategory.required' => 'Kategori template wajib dipilih.',
            'editMessage.required' => 'Format pesan tidak boleh kosong.',
            'editMessage.min' => 'Format pesan minimal 5 karakter.',
        ]);

        // Ekstrak placeholders secara otomatis dari pesan
        preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $this->editMessage, $matches);
        $foundKeys = array_values(array_unique($matches[1] ?? []));
        $placeholders = [];
        foreach ($foundKeys as $ph) {
            $placeholders[] = [
                'placeholder' => '{'.$ph.'}',
                'label' => ucwords(str_replace('_', ' ', $ph)),
                'example' => 'Contoh '.ucwords(str_replace('_', ' ', $ph)),
            ];
        }

        if ($isNew) {
            $template = new NotificationTemplate;
        } else {
            $template = NotificationTemplate::findOrFail($this->editingTemplateId);
        }

        $existingChannels = is_array($template->channels) ? $template->channels : [];
        $preservedChannels = array_values(array_filter(
            $existingChannels,
            static fn ($ch): bool => is_string($ch) && ! in_array($ch, ['no_wa_header', 'no_wa_footer'], true)
        ));
        if (! in_array('whatsapp', $preservedChannels, true)) {
            $preservedChannels[] = 'whatsapp';
        }
        $channels = $preservedChannels;
        if (! $this->editUseGlobalHeader) {
            $channels[] = 'no_wa_header';
        }
        if (! $this->editUseGlobalFooter) {
            $channels[] = 'no_wa_footer';
        }

        $key = strtolower(trim($this->editEventKey));
        $template->name = $this->editName;
        $template->key = $key;
        $template->trigger_event = $key;
        $template->category = $this->editCategory;
        $template->wa_body = $this->editMessage;
        $template->channels = $channels;
        $template->is_active = $this->editIsEnabled;
        if (! empty($placeholders)) {
            $template->available_placeholders = $placeholders;
        }
        $template->updated_by = auth()->id();
        $template->save();

        $this->showEditModal = false;
        $this->alertMessage(
            'success',
            'Format Berhasil Disimpan',
            "Format template pesan '{$template->name}' berhasil disimpan."
        );
    }

    public function deleteTemplate(int $id): void
    {
        $this->authorizeManage();
        $template = NotificationTemplate::find($id);
        if (! $template) {
            return;
        }

        if ((bool) ($template->is_system ?? false)) {
            $this->alertMessage(
                'warning',
                'Template Dilindungi',
                "Template sistem '{$template->name}' tidak dapat dihapus."
            );

            return;
        }

        $name = $template->name;
        $template->delete();
        $this->alertMessage(
            'success',
            'Template Dihapus',
            "Template pesan '{$name}' berhasil dihapus."
        );
    }

    public function openTestModal(int $templateId): void
    {
        $template = NotificationTemplate::findOrFail($templateId);
        $this->testTemplateId = $template->id;
        $this->testTemplateName = $template->name;

        $waService = app(WaNotificationService::class);
        $this->testCompiledPreview = $waService->getCompiledPreview(
            (string) $template->wa_body,
            [],
            $template->use_global_header,
            $template->use_global_footer
        );

        $this->showTestModal = true;
    }

    public function closeTestModal(): void
    {
        $this->showTestModal = false;
        $this->testTemplateId = null;
        $this->testTemplateName = '';
        $this->testCompiledPreview = '';
    }

    public function sendTestMessage(): void
    {
        $this->authorizeManage();
        $this->validate([
            'testTargetPhone' => 'required|string|min:9|max:20',
        ], [
            'testTargetPhone.required' => 'Nomor WhatsApp tujuan wajib diisi.',
            'testTargetPhone.min' => 'Nomor WhatsApp minimal 9 digit.',
        ]);

        if (! $this->testTemplateId) {
            return;
        }

        $template = NotificationTemplate::findOrFail($this->testTemplateId);
        $waService = app(WaNotificationService::class);

        $waService->sendTestMessage(
            $this->testTargetPhone,
            (string) $template->wa_body,
            auth()->user()?->name
        );

        $this->closeTestModal();

        $this->alertMessage(
            'success',
            'Pesan Uji Coba Berhasil Terkirim',
            "Pesan simulasi telah berhasil dikirim ke nomor {$this->testTargetPhone}."
        );
    }

    public function saveGlobalSettings(): void
    {
        $this->authorizeManage();
        $this->validate([
            'settingAppName' => 'required|string|max:100',
            'settingContactPhone' => 'required|string|max:25',
            'settingAppUrl' => 'required|url',
            'settingHeader' => 'required|string|max:300',
            'settingFooter' => 'required|string|max:300',
        ], [
            'settingAppName.required' => 'Nama instansi/aplikasi wajib diisi.',
            'settingContactPhone.required' => 'Nomor kontak resmi wajib diisi.',
            'settingAppUrl.required' => 'URL aplikasi portal wajib diisi.',
            'settingHeader.required' => 'Format kop header tidak boleh kosong.',
            'settingFooter.required' => 'Format footer bantuan tidak boleh kosong.',
        ]);

        WebSettings::set('wa.is_globally_enabled', $this->settingIsGloballyEnabled ? '1' : '0', 'boolean', 'whatsapp');
        WebSettings::set('wa.app_name', $this->settingAppName, 'string', 'whatsapp');
        WebSettings::set('wa.contact_phone', $this->settingContactPhone, 'string', 'whatsapp');
        WebSettings::set('wa.app_url', $this->settingAppUrl, 'string', 'whatsapp');
        WebSettings::set('wa.header', $this->settingHeader, 'string', 'whatsapp');
        WebSettings::set('wa.footer', $this->settingFooter, 'string', 'whatsapp');

        $this->alertMessage(
            'success',
            'Pengaturan Global Disimpan',
            'Konfigurasi header, footer, dan kontak resmi notifikasi WhatsApp berhasil diperbarui.'
        );
    }

    public function render()
    {
        if (! $this->readyToLoad) {
            return view('livewire.system.whatsapp.wa-template-index', [
                'templates' => collect(),
                'totalCount' => 0,
                'customerCount' => 0,
                'internalCount' => 0,
                'activeCount' => 0,
                'inactiveCount' => 0,
            ])->layout('layouts.base')->layoutData([
                'title' => 'Manajemen Format & Template Pesan WhatsApp',
            ]);
        }

        $query = NotificationTemplate::query()->with('updater');

        if ($this->activeTab === 'customer') {
            $query->where('category', 'customer');
        } elseif ($this->activeTab === 'internal') {
            $query->where('category', 'internal');
        }

        if ($this->statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        if (! empty($this->search)) {
            $s = trim($this->search);
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($s, $likeOp) {
                $q
                    ->where('name', $likeOp, "%{$s}%")
                    ->orWhere('key', $likeOp, "%{$s}%")
                    ->orWhere('trigger_event', $likeOp, "%{$s}%")
                    ->orWhere('in_app_body', $likeOp, "%{$s}%")
                    ->orWhere('wa_body', $likeOp, "%{$s}%");
            });
        }

        $templates = $query->orderBy('category')->orderBy('id')->get();

        // Counter stats
        $totalCount = NotificationTemplate::count();
        $customerCount = NotificationTemplate::where('category', 'customer')->count();
        $internalCount = NotificationTemplate::where('category', 'internal')->count();
        $activeCount = NotificationTemplate::where('is_active', true)->count();
        $inactiveCount = NotificationTemplate::where('is_active', false)->count();

        return view('livewire.system.whatsapp.wa-template-index', [
            'templates' => $templates,
            'totalCount' => $totalCount,
            'customerCount' => $customerCount,
            'internalCount' => $internalCount,
            'activeCount' => $activeCount,
            'inactiveCount' => $inactiveCount,
        ])->layout('layouts.base')->layoutData([
            'title' => 'Manajemen Format & Template Pesan WhatsApp',
        ]);
    }
}
