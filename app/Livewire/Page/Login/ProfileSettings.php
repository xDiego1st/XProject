<?php

namespace App\Livewire\Page\Login;

use App\Models\User;
use App\Platform\Settings\UserPreferenceService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithSweetAlert;
use Carbon\Carbon;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

class ProfileSettings extends Component
{
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;

    #[Url(as: 'tab')]
    public string $activeTab = 'profile';

    public string $prefLocale = 'id';

    public string $prefTimezone = 'Asia/Jakarta';

    public string $prefDateFormat = 'd M Y';

    public string $prefTableDensity = 'comfortable';

    public function mount()
    {
        $user = Auth::user();

        $validTabs = ['profile', 'preferences', 'security', 'sessions', 'roles'];
        if ($user && $user->hasRole('SUPER-ADMIN')) {
            $validTabs[] = 'api';
        }

        $requestedTab = request()->query('tab');
        if ($requestedTab && in_array($requestedTab, $validTabs)) {
            $this->activeTab = $requestedTab;
        } elseif (! in_array($this->activeTab, $validTabs)) {
            $this->activeTab = 'profile';
        }

        $prefs = app(UserPreferenceService::class)->get($user instanceof User ? $user : null);
        $this->prefLocale = $prefs['locale'];
        $this->prefTimezone = $prefs['timezone'];
        $this->prefDateFormat = $prefs['date_format'];
        $this->prefTableDensity = $prefs['table_density'];

        $this->mountWithProgressiveDeferredLoad();
    }

    public function setTab(string $tab): void
    {
        $validTabs = ['profile', 'preferences', 'security', 'sessions', 'roles'];
        if (Auth::user()?->hasRole('SUPER-ADMIN')) {
            $validTabs[] = 'api';
        }

        if (in_array($tab, $validTabs)) {
            $this->activeTab = $tab;
        }
    }

    public function savePreferences(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            abort(403);
        }

        $service = app(UserPreferenceService::class);
        $previousLocale = $service->get($user)['locale'];

        $saved = $service->update($user, [
            'locale' => $this->prefLocale,
            'timezone' => $this->prefTimezone,
            'date_format' => $this->prefDateFormat,
            'table_density' => $this->prefTableDensity,
        ]);

        App::setLocale($saved['locale']);
        Carbon::setLocale($saved['locale']);

        if ($previousLocale !== $saved['locale']) {
            ToastMagic::success(
                __('profile.preferences.saved_title'),
                __('profile.preferences.saved_desc')
            );

            $this->redirect(route('admin.profile.show', ['tab' => 'preferences']), navigate: false);

            return;
        }

        $this->alertMessage(
            'success',
            __('profile.preferences.saved_title'),
            __('profile.preferences.saved_desc'),
            4000
        );
    }

    public function render()
    {
        $user = Auth::user();

        // Hitung Skor Keamanan Akun (0 - 100%)
        $securityScore = 25;  // Base akun aktif
        if ($user->profile_photo_path) {
            $securityScore += 15;
        }
        if ($user->hasVerifiedEmail()) {
            $securityScore += 20;
        }
        if (! empty($user->two_factor_secret) && ! empty($user->two_factor_confirmed_at)) {
            $securityScore += 30;
        }
        if (! empty($user->phone_e164 ?? $user->no_wa)) {
            $securityScore += 10;
        }

        // Jumlah sesi aktif
        $activeSessionsCount = 1;
        $tokensCount = 0;
        $roles = collect();
        $permissions = collect();

        if ($this->readyToLoad) {
            try {
                if (config('session.driver') === 'database') {
                    $count = DB::table('sessions')->where('user_id', $user->id)->count();
                    if ($count > 0) {
                        $activeSessionsCount = $count;
                    }
                }
            } catch (\Throwable $e) {
                $activeSessionsCount = 1;
            }

            // Token API
            $tokensCount = $user->tokens()->count();

            // Spatie Roles & Permissions
            $roles = $user->roles()->get();
            $permissions = $user->getAllPermissions();
        }

        // Role styling metadata
        $primaryRole = $roles->first();
        $roleName = $primaryRole ? $primaryRole->name : 'USER';
        $roleBadgeColor = match (strtoupper($roleName)) {
            'SUPER-ADMIN' => 'linear-gradient(135deg, #f59e0b 0%, #ef4444 100%)',
            'ADMIN' => 'linear-gradient(135deg, #6366f1 0%, #a855f7 100%)',
            'MANAGER' => 'linear-gradient(135deg, #0284c7 0%, #06b6d4 100%)',
            default => 'linear-gradient(135deg, #475569 0%, #1e293b 100%)',
        };

        return view('livewire.page.login.profile-settings', [
            'user' => $user,
            'securityScore' => min(100, $securityScore),
            'activeSessionsCount' => $activeSessionsCount,
            'tokensCount' => $tokensCount,
            'roles' => $roles,
            'permissions' => $permissions,
            'roleBadgeColor' => $roleBadgeColor,
            'roleName' => $roleName,
        ])->layout('layouts.base')->layoutData(['title' => 'Pengaturan Profil Admin']);
    }
}
