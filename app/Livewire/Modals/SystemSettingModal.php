<?php

declare(strict_types=1);

namespace App\Livewire\Modals;

use App\Models\WebSettings;
use App\Platform\Auth\Support\HtmlNoticeSanitizer;
use App\Platform\Settings\RasterImageUploadService;
use App\Services\System\SystemSettingService;
use App\Traits\WithSweetAlert;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Component;

class SystemSettingModal extends Component
{
    use AuthorizesRequests;
    use WithSweetAlert;

    #[Locked]
    public ?int $settingId = null;

    public string $name = '';

    public string $type = 'value';

    public string $data = '';

    protected $rules = [
        'name' => 'required|string|max:120',
        'type' => 'required|in:link,feature,value,string,boolean,integer,json',
        'data' => 'nullable|string',
    ];

    public function mount($settingId = null): void
    {
        $this->authorize('settings.manage');

        if ($settingId) {
            $this->settingId = (int) $settingId;
            $setting = WebSettings::findOrFail($this->settingId);
            $this->name = (string) ($setting->key ?? $setting->name ?? '');
            $this->type = (string) ($setting->value_type ?? $setting->type ?? 'value');
            $this->data = (string) ($setting->value ?? $setting->data ?? '');
        }
    }

    public function save(): void
    {
        $this->authorize('settings.manage');

        $this->validate();

        $key = trim($this->name);
        $value = $this->data;

        if (in_array($key, RasterImageUploadService::LOGO_SETTING_KEYS, true)) {
            app(RasterImageUploadService::class)->assertSafeLogoSettingValue($value, 'data');
        }

        if (in_array($key, ['login_notice_message', 'terms_and_condition', 'privacy_policy'], true)) {
            $value = HtmlNoticeSanitizer::sanitize($value);
            $this->data = $value;
        }

        $service = app(SystemSettingService::class);
        $isSuccess = $service->saveSetting([
            'name' => $key,
            'type' => $this->type,
            'data' => $value,
        ]);

        if ($isSuccess) {
            $this->alertMessageSuccess('Setting berhasil disimpan');
            $this->dispatch('refreshSettings');
            $this->closeModal();
        } else {
            $this->alertMessageError('Gagal menyimpan setting');
        }
    }

    public function closeModal(): void
    {
        $this->dispatch('closeSettingModal');
    }

    public function render()
    {
        return view('livewire.modals.system-setting-modal');
    }
}
