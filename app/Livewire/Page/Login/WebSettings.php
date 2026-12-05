<?php

declare(strict_types=1);

namespace App\Livewire\Page\Login;

use App\Models\WebSettings as WebSettingsModel;
use App\Platform\Auth\Support\HtmlNoticeSanitizer;
use App\Platform\Security\UrlSafetyValidator;
use App\Platform\Settings\RasterImageUploadService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Spatie\Permission\Models\Role;

class WebSettings extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;
    use WithProgressiveDeferredLoad;

    public $dashboard_title;

    public $dashboard_subtitle;

    public $app_name_short;

    public $app_description;

    public string $theme_skin = 'blue';

    // Preloader Settings
    public $preloader_status;

    public $preloader_text;

    public $preloader_subtext;

    public $preloader_bg;

    public $current_preloader_bg;

    // Legal Pages
    public $terms_and_condition;

    public $privacy_policy;

    // Contact Settings
    public $email_name;

    public $email;

    public $phone_number_name;

    public $phone_number;

    public $facsimile_name;

    public $facsimile;

    public $whatsapp_name;

    public $whatsapp;

    public $facebook_name;

    public $facebook;

    public $instagram_name;

    public $instagram;

    public $twitter_name;

    public $twitter;

    public $telegram_name;

    public $telegram;

    public $youtube_name;

    public $youtube;

    public $skype_name;

    public $skype;

    public $tiktok_name;

    public $tiktok;

    public $linkedin_name;

    public $linkedin;

    // Location Settings
    public $address;

    public $postal_code;

    public $city;

    public $province;

    public $latitude;

    public $longitude;

    public $embed_maps;

    public $welcome_messages_config = [];

    public $maintenance_mode = false;

    public $roles = [];

    // Brand Assets (Raster-only)
    public $app_logo;

    public $current_app_logo;

    public $current_app_logo_light;

    public $current_app_logo_dark;

    public $app_icon;

    public $current_app_icon;

    public $public_logo;

    public $current_public_logo;

    // Login Page & Notice Banner Settings
    public $login_banner;

    public $current_login_banner;

    public $login_promo_title;

    public $login_promo_desc;

    public $login_promo_link;

    public bool $login_notice_enabled = false;

    public string $login_notice_title = 'Pemberitahuan Sistem';

    public string $login_notice_message = '';

    public string $login_notice_version = 'v1';

    public function updatedLoginBanner(): void
    {
        $this->authorize('settings.manage');

        $this->validate([
            'login_banner' => 'file|mimes:png,jpg,jpeg,webp|max:2048',
        ], [
            'login_banner.mimes' => 'File harus berupa gambar raster PNG, JPG, JPEG, atau WEBP.',
            'login_banner.max' => 'Ukuran gambar tidak boleh melebihi 2MB.',
        ]);
    }

    public function updatedPreloaderBg(): void
    {
        $this->authorize('settings.manage');

        $this->validate([
            'preloader_bg' => 'file|mimes:png,jpg,jpeg,webp|max:2048',
        ], [
            'preloader_bg.mimes' => 'File harus berupa gambar raster PNG, JPG, JPEG, atau WEBP.',
            'preloader_bg.max' => 'Ukuran gambar tidak boleh melebihi 2MB.',
        ]);
    }

    public function updatedEmbedMaps($value): void
    {
        if ($value && preg_match('/src=["\']([^"\']+)["\']/', (string) $value, $matches)) {
            $this->embed_maps = $matches[1];
        }
    }

    public function mount()
    {
        $res = Gate::inspect('page.access', 'web-settings');

        if ($res->denied() && ! Gate::allows('settings.manage')) {
            session()->flash('flash_warning', $res->message());

            return redirect()->route('admin.dashboard');
        }

        $this->mountWithProgressiveDeferredLoad();

        if ($this->readyToLoad) {
            $this->hydrateWebSettings();
        }
    }

    public function loadDataInit(): void
    {
        $this->readyToLoad = true;
        $this->hydrateWebSettings();
    }

    private function hydrateWebSettings(): void
    {
        $this->dashboard_title = WebSettingsModel::get('dashboard_title', '-');
        $this->dashboard_subtitle = WebSettingsModel::get('dashboard_subtitle', '-');
        $this->app_name_short = WebSettingsModel::get('app_name_short', '-');
        $this->app_description = WebSettingsModel::get('app_description', '-');

        $this->current_login_banner = WebSettingsModel::get('login_banner_image', 'assets/images/logo-default.svg');
        $this->login_promo_title = WebSettingsModel::get('login_promo_title', 'Selamat Datang');
        $this->login_promo_desc = WebSettingsModel::get('login_promo_desc', 'Masuk untuk mengakses layanan aplikasi.');
        $this->login_promo_link = WebSettingsModel::get('login_promo_link', '');

        $this->login_notice_enabled = WebSettingsModel::bool('login_notice_enabled', false);
        $this->login_notice_title = (string) WebSettingsModel::get('login_notice_title', 'Pemberitahuan Sistem');
        $this->login_notice_message = HtmlNoticeSanitizer::sanitize((string) WebSettingsModel::get('login_notice_message', ''));
        $this->login_notice_version = (string) WebSettingsModel::get('login_notice_version', 'v1');

        $this->current_app_logo = WebSettingsModel::get('app_logo', 'assets/images/logo-default.svg');
        $this->current_app_logo_light = WebSettingsModel::get('app_logo_light', $this->current_app_logo);
        $this->current_app_logo_dark = WebSettingsModel::get('app_logo_dark', $this->current_app_logo);
        $this->current_app_icon = WebSettingsModel::get('app_icon', 'assets/images/logo-default.svg');
        $this->current_public_logo = WebSettingsModel::get('public_logo', 'assets/images/logo-default.svg');

        $storedSkin = strtolower((string) WebSettingsModel::get('theme_skin', 'blue'));
        $this->theme_skin = in_array($storedSkin, ['blue', 'emerald', 'indigo', 'slate'], true) ? $storedSkin : 'blue';

        $this->preloader_status = WebSettingsModel::bool('preloader_status', true);
        $this->preloader_text = WebSettingsModel::get('preloader_text', config('platform.name', 'ProjectStarter'));
        $this->preloader_subtext = WebSettingsModel::get('preloader_subtext', config('platform.tagline', 'Enterprise Application Platform'));
        $this->current_preloader_bg = WebSettingsModel::get('preloader_bg', '');

        $this->terms_and_condition = HtmlNoticeSanitizer::sanitize((string) WebSettingsModel::get('terms_and_condition', ''));
        $this->privacy_policy = HtmlNoticeSanitizer::sanitize((string) WebSettingsModel::get('privacy_policy', ''));

        $this->email_name = WebSettingsModel::get('email_name', '-');
        $this->email = WebSettingsModel::get('email', '-');
        $this->phone_number_name = WebSettingsModel::get('phone_number_name', '-');
        $this->phone_number = WebSettingsModel::get('phone_number', '-');
        $this->facsimile_name = WebSettingsModel::get('facsimile_name', '-');
        $this->facsimile = WebSettingsModel::get('facsimile', '-');
        $this->whatsapp_name = WebSettingsModel::get('whatsapp_name', '-');
        $this->whatsapp = WebSettingsModel::get('whatsapp', '-');
        $this->facebook_name = WebSettingsModel::get('facebook_name', '-');
        $this->facebook = WebSettingsModel::get('facebook', '-');
        $this->instagram_name = WebSettingsModel::get('instagram_name', '-');
        $this->instagram = WebSettingsModel::get('instagram', '-');
        $this->twitter_name = WebSettingsModel::get('twitter_name', '-');
        $this->twitter = WebSettingsModel::get('twitter', '');
        $this->telegram_name = WebSettingsModel::get('telegram_name', '');
        $this->telegram = WebSettingsModel::get('telegram', '');
        $this->youtube_name = WebSettingsModel::get('youtube_name', '');
        $this->youtube = WebSettingsModel::get('youtube', '');
        $this->skype_name = WebSettingsModel::get('skype_name', '');
        $this->skype = WebSettingsModel::get('skype', '');
        $this->tiktok_name = WebSettingsModel::get('tiktok_name', '');
        $this->tiktok = WebSettingsModel::get('tiktok', '');
        $this->linkedin_name = WebSettingsModel::get('linkedin_name', '');
        $this->linkedin = WebSettingsModel::get('linkedin', '');

        $this->address = WebSettingsModel::get('address', 'Jl. Jenderal Sudirman No. 1');
        $this->postal_code = WebSettingsModel::get('postal_code', '10110');
        $this->city = WebSettingsModel::get('city', 'Jakarta');
        $this->province = WebSettingsModel::get('province', 'DKI Jakarta');
        $this->latitude = WebSettingsModel::get('latitude', '-6.208763');
        $this->longitude = WebSettingsModel::get('longitude', '106.845599');
        $this->embed_maps = WebSettingsModel::get('embed_maps', '');

        $this->roles = Role::pluck('name')->toArray();

        $config = WebSettingsModel::get('welcome_messages_config', null);
        if (is_array($config)) {
            $this->welcome_messages_config = $config;
        } elseif (is_string($config) && $config !== '') {
            $this->welcome_messages_config = json_decode($config, true) ?? [];
        } else {
            $this->welcome_messages_config = [
                [
                    'message' => 'Pantau dan kelola operasional sistem serta layanan secara akurat dan terpadu.',
                    'roles' => ['SUPER-ADMIN', 'ADMIN'],
                ],
                [
                    'message' => 'Selamat datang di portal layanan dan administrasi terpadu.',
                    'roles' => ['USER'],
                ],
            ];
        }

        $this->maintenance_mode = app()->isDownForMaintenance();
    }

    public function addMessageGroup(): void
    {
        $this->authorize('settings.manage');

        $this->welcome_messages_config[] = [
            'message' => '',
            'roles' => [],
        ];
    }

    public function removeMessageGroup(int $index): void
    {
        $this->authorize('settings.manage');

        unset($this->welcome_messages_config[$index]);
        $this->welcome_messages_config = array_values($this->welcome_messages_config);
    }

    public function toggleRoleInGroup(int $index, string $roleName): void
    {
        $this->authorize('settings.manage');

        if (! isset($this->welcome_messages_config[$index])) {
            return;
        }

        $rolesInGroup = $this->welcome_messages_config[$index]['roles'];

        if (in_array($roleName, $rolesInGroup, true)) {
            $this->welcome_messages_config[$index]['roles'] = array_values(array_diff($rolesInGroup, [$roleName]));
        } else {
            $this->welcome_messages_config[$index]['roles'][] = $roleName;
        }
    }

    public function updateLogoFromBase64(string $base64String, string $target = 'app_logo'): void
    {
        $this->authorize('settings.manage');

        $allowedTargets = ['app_logo', 'app_logo_light', 'app_logo_dark', 'app_icon', 'public_logo'];
        if (! in_array($target, $allowedTargets, true)) {
            throw ValidationException::withMessages([
                'logo' => 'Target logo tidak valid.',
            ]);
        }

        $processed = app(RasterImageUploadService::class)->processBase64($base64String, 'logo');
        $filename = 'logos/'.Str::random(40).'.'.$processed['extension'];

        Storage::disk('public')->put($filename, $processed['binary']);

        $publicPath = 'storage/'.$filename;
        WebSettingsModel::set($target, $publicPath, 'string', 'branding', true);

        if ($target === 'app_logo') {
            $this->current_app_logo = $publicPath;
            $msg = 'Logo Utama';
        } elseif ($target === 'app_logo_light') {
            $this->current_app_logo_light = $publicPath;
            $msg = 'Logo Light Mode';
        } elseif ($target === 'app_logo_dark') {
            $this->current_app_logo_dark = $publicPath;
            $msg = 'Logo Dark Mode';
        } elseif ($target === 'app_icon') {
            $this->current_app_icon = $publicPath;
            $msg = 'Logo Icon';
        } else {
            $this->current_public_logo = $publicPath;
            $msg = 'Logo Sekunder';
        }

        $this->dispatch('toastMagic', status: 'success', title: 'Berhasil', message: $msg.' berhasil diperbarui.');
        $this->dispatch('logo-updated');
    }

    public function updateSettings(): void
    {
        $this->authorize('settings.manage');

        $normalizedSkin = in_array(strtolower((string) $this->theme_skin), ['blue', 'emerald', 'indigo', 'slate'], true)
            ? strtolower((string) $this->theme_skin)
            : 'blue';
        $this->theme_skin = $normalizedSkin;
        WebSettingsModel::set('theme_skin', $normalizedSkin, 'string', 'branding', true);

        WebSettingsModel::set('dashboard_title', (string) $this->dashboard_title, 'string', 'branding', false);
        WebSettingsModel::set('dashboard_subtitle', (string) $this->dashboard_subtitle, 'string', 'branding', false);
        WebSettingsModel::set('app_name_short', (string) $this->app_name_short, 'string', 'branding', true);
        WebSettingsModel::set('app_description', (string) $this->app_description, 'string', 'branding', true);

        $this->terms_and_condition = HtmlNoticeSanitizer::sanitize((string) $this->terms_and_condition);
        $this->privacy_policy = HtmlNoticeSanitizer::sanitize((string) $this->privacy_policy);
        WebSettingsModel::set('terms_and_condition', $this->terms_and_condition, 'string', 'legal', true);
        WebSettingsModel::set('privacy_policy', $this->privacy_policy, 'string', 'legal', true);

        WebSettingsModel::set('email_name', (string) $this->email_name, 'string', 'contact', true);
        WebSettingsModel::set('email', (string) $this->email, 'string', 'contact', true);
        WebSettingsModel::set('phone_number_name', (string) $this->phone_number_name, 'string', 'contact', true);
        WebSettingsModel::set('phone_number', (string) $this->phone_number, 'string', 'contact', true);
        WebSettingsModel::set('facsimile_name', (string) $this->facsimile_name, 'string', 'contact', true);
        WebSettingsModel::set('facsimile', (string) $this->facsimile, 'string', 'contact', true);
        WebSettingsModel::set('whatsapp_name', (string) $this->whatsapp_name, 'string', 'contact', true);
        WebSettingsModel::set('whatsapp', (string) $this->whatsapp, 'string', 'contact', true);
        WebSettingsModel::set('facebook_name', (string) $this->facebook_name, 'string', 'contact', true);
        WebSettingsModel::set('facebook', (string) $this->facebook, 'string', 'contact', true);
        WebSettingsModel::set('instagram_name', (string) $this->instagram_name, 'string', 'contact', true);
        WebSettingsModel::set('instagram', (string) $this->instagram, 'string', 'contact', true);
        WebSettingsModel::set('twitter_name', (string) $this->twitter_name, 'string', 'contact', true);
        WebSettingsModel::set('twitter', (string) $this->twitter, 'string', 'contact', true);
        WebSettingsModel::set('telegram_name', (string) $this->telegram_name, 'string', 'contact', true);
        WebSettingsModel::set('telegram', (string) $this->telegram, 'string', 'contact', true);
        WebSettingsModel::set('youtube_name', (string) $this->youtube_name, 'string', 'contact', true);
        WebSettingsModel::set('youtube', (string) $this->youtube, 'string', 'contact', true);
        WebSettingsModel::set('skype_name', (string) $this->skype_name, 'string', 'contact', true);
        WebSettingsModel::set('skype', (string) $this->skype, 'string', 'contact', true);
        WebSettingsModel::set('tiktok_name', (string) $this->tiktok_name, 'string', 'contact', true);
        WebSettingsModel::set('tiktok', (string) $this->tiktok, 'string', 'contact', true);
        WebSettingsModel::set('linkedin_name', (string) $this->linkedin_name, 'string', 'contact', true);
        WebSettingsModel::set('linkedin', (string) $this->linkedin, 'string', 'contact', true);

        WebSettingsModel::set('address', (string) $this->address, 'string', 'contact', true);
        WebSettingsModel::set('postal_code', (string) $this->postal_code, 'string', 'contact', true);
        WebSettingsModel::set('city', (string) $this->city, 'string', 'contact', true);
        WebSettingsModel::set('province', (string) $this->province, 'string', 'contact', true);
        WebSettingsModel::set('latitude', (string) $this->latitude, 'string', 'contact', true);
        WebSettingsModel::set('longitude', (string) $this->longitude, 'string', 'contact', true);

        if ($this->embed_maps && preg_match('/src=["\']([^"\']+)["\']/', (string) $this->embed_maps, $matches)) {
            $this->embed_maps = $matches[1];
        }

        $trimmedMaps = trim((string) $this->embed_maps);
        if ($trimmedMaps !== '' && ! str_starts_with(strtolower($trimmedMaps), 'https://')) {
            throw ValidationException::withMessages([
                'embed_maps' => 'URL embed peta harus menggunakan skema https:// yang aman.',
            ]);
        }
        WebSettingsModel::set('embed_maps', $trimmedMaps, 'string', 'contact', true);

        $promoLink = trim((string) $this->login_promo_link);
        if ($promoLink !== '' && ! UrlSafetyValidator::isInternalSafeUrl($promoLink) && ! UrlSafetyValidator::isSafeExternalUrl($promoLink)) {
            throw ValidationException::withMessages([
                'login_promo_link' => 'Tautan promo harus berupa path internal aman atau URL HTTPS publik.',
            ]);
        }

        WebSettingsModel::set('login_promo_title', (string) $this->login_promo_title, 'string', 'auth', true);
        WebSettingsModel::set('login_promo_desc', (string) $this->login_promo_desc, 'string', 'auth', true);
        WebSettingsModel::set('login_promo_link', $promoLink, 'string', 'auth', true);

        $this->login_notice_message = HtmlNoticeSanitizer::sanitize($this->login_notice_message);
        $this->login_notice_title = trim(strip_tags($this->login_notice_title)) ?: 'Pemberitahuan Sistem';
        $this->login_notice_version = preg_replace('/[^a-zA-Z0-9._-]/', '', $this->login_notice_version) ?: 'v1';

        WebSettingsModel::set('login_notice_enabled', $this->login_notice_enabled ? '1' : '0', 'boolean', 'auth', true);
        WebSettingsModel::set('login_notice_title', $this->login_notice_title, 'string', 'auth', true);
        WebSettingsModel::set('login_notice_message', $this->login_notice_message, 'string', 'auth', true);
        WebSettingsModel::set('login_notice_version', $this->login_notice_version, 'string', 'auth', true);

        WebSettingsModel::set('preloader_status', $this->preloader_status ? '1' : '0', 'boolean', 'system', true);
        WebSettingsModel::set('preloader_text', (string) $this->preloader_text, 'string', 'system', true);
        WebSettingsModel::set('preloader_subtext', (string) $this->preloader_subtext, 'string', 'system', true);

        $rasterService = app(RasterImageUploadService::class);

        if ($this->login_banner) {
            $processed = $rasterService->processUploadedFile($this->login_banner, 'login_banner');
            $filename = 'logos/'.Str::random(40).'.'.$processed['extension'];
            Storage::disk('public')->put($filename, $processed['binary']);
            $publicPath = 'storage/'.$filename;
            WebSettingsModel::set('login_banner_image', $publicPath, 'string', 'auth', true);
            $this->current_login_banner = $publicPath;
            $this->login_banner = null;
        }

        if ($this->preloader_bg) {
            $processed = $rasterService->processUploadedFile($this->preloader_bg, 'preloader_bg');
            $filename = 'logos/'.Str::random(40).'.'.$processed['extension'];
            Storage::disk('public')->put($filename, $processed['binary']);
            $publicPath = 'storage/'.$filename;
            WebSettingsModel::set('preloader_bg', $publicPath, 'string', 'system', true);
            $this->current_preloader_bg = $publicPath;
            $this->preloader_bg = null;
        }

        WebSettingsModel::set('welcome_messages_config', json_encode($this->welcome_messages_config) ?: '[]', 'string', 'system', false);

        foreach ($this->roles as $role) {
            $messageForRole = '';
            foreach ($this->welcome_messages_config as $group) {
                if (in_array($role, $group['roles'] ?? [], true)) {
                    $messageForRole = (string) ($group['message'] ?? '');
                    break;
                }
            }
            WebSettingsModel::set('welcome_message_'.$role, $messageForRole, 'string', 'system', false);
        }

        // Maintenance mode activation/deactivation is strictly managed in SystemManagementCenter
        // (protected by 10-minute SudoModeService confirmation and cryptographic Bypass URL).
        $this->maintenance_mode = app()->isDownForMaintenance();

        $this->dispatch('app-skin-updated', skin: $normalizedSkin);
        $this->dispatch('toastMagic', status: 'success', title: 'Berhasil', message: 'Pengaturan berhasil diperbarui.');
    }

    #[Layout('layouts.base')]
    #[Title('Pengaturan Web')]
    public function render()
    {
        return view('livewire.page.login.web-manages');
    }
}
