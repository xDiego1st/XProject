<?php

declare(strict_types=1);

namespace App\Livewire\System\Iam;

use App\Models\Iam\IamSetting;
use App\Models\System\SystemAuditLog;
use App\Models\User;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Iam\SudoModeService;
use App\Platform\Security\SecurityPolicyEnforcer;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class IamSecuritySetting extends Component
{
    use WithProgressiveDeferredLoad;

    // ==========================================
    // 1. AUTENTIKASI & MULTI-FAKTOR (2FA)
    // ==========================================
    public bool $require2fa = false;

    public string $defaultUserRole = 'USER';

    public int $rememberMeDays = 30;

    public bool $loginAlertNotification = true;

    // ==========================================
    // 2. KREDENSIAL & KEBIJAKAN PASSWORD
    // ==========================================
    public int $passwordExpiryDays = 90;

    public int $minPasswordLength = 8;

    public bool $requireUppercase = true;

    public bool $requireNumeric = true;

    public bool $requireSpecialChar = true;

    public int $passwordHistoryCount = 3;

    // ==========================================
    // 3. PROTEKSI BRUTE FORCE & RATE LIMIT
    // ==========================================
    public int $maxLoginAttempts = 5;

    public int $lockoutDurationMinutes = 15;

    public bool $autoBlockIp = true;

    // ==========================================
    // 4. MANAJEMEN SESI & PERANGKAT
    // ==========================================
    public int $sessionTimeoutMinutes = 120;

    public bool $singleSessionPerUser = false;

    public bool $strictSessionIp = false;

    // ==========================================
    // 5. FIREWALL JARINGAN & WHITELIST IP
    // ==========================================
    public bool $ipWhitelistEnabled = false;

    public string $ipWhitelist = "127.0.0.1\n::1";

    // ==========================================
    // NFR-SEC-009 SUDO MODE VERIFICATION
    // ==========================================
    public string $sudoPassword = '';

    // ==========================================
    // UI HELPER STATES
    // ==========================================
    public string $activeTab = 'all';

    public string $currentClientIp = '127.0.0.1';

    /** @var array<int, string> */
    public array $availableRoles = [];

    public ?string $lastSavedAt = null;

    protected function rules(): array
    {
        return [
            'require2fa' => 'boolean',
            'defaultUserRole' => ['required', 'string', 'max:50', Rule::notIn(['SUPER-ADMIN', 'super-admin'])],
            'rememberMeDays' => 'required|integer|min:1|max:90',
            'loginAlertNotification' => 'boolean',

            'passwordExpiryDays' => 'required|integer|min:0|max:365',
            'minPasswordLength' => 'required|integer|min:6|max:32',
            'requireUppercase' => 'boolean',
            'requireNumeric' => 'boolean',
            'requireSpecialChar' => 'boolean',
            'passwordHistoryCount' => 'required|integer|min:0|max:10',

            'maxLoginAttempts' => 'required|integer|min:3|max:20',
            'lockoutDurationMinutes' => 'required|integer|min:1|max:1440',
            'autoBlockIp' => 'boolean',

            'sessionTimeoutMinutes' => 'required|integer|min:15|max:1440',
            'singleSessionPerUser' => 'boolean',
            'strictSessionIp' => 'boolean',

            'ipWhitelistEnabled' => 'boolean',
            'ipWhitelist' => 'nullable|string|max:2000',
        ];
    }

    public function mount(): void
    {
        $user = auth()->user();
        if (! $user || (! $user->hasRole('SUPER-ADMIN') && ! $user->hasAnyPermission(['iam.view', 'iam.manage', 'security.center.view', 'security.center.manage']))) {
            abort(403, 'Akses ditolak.');
        }

        $this->currentClientIp = request()->ip() ?? '127.0.0.1';
        $this->mountWithProgressiveDeferredLoad();

        if ($this->readyToLoad) {
            $this->loadAvailableRoles();
            $this->loadSettings();
        }
    }

    public function loadDataInit(): void
    {
        $this->readyToLoad = true;
        $this->loadAvailableRoles();
        $this->loadSettings();
    }

    public function loadAvailableRoles(): void
    {
        try {
            $this->availableRoles = Role::where('name', '!=', 'SUPER-ADMIN')
                ->orderBy('level')
                ->pluck('name')
                ->toArray();
        } catch (\Throwable) {
            $this->availableRoles = ['ADMIN', 'MANAGER', 'USER'];
        }
    }

    public function loadSettings(): void
    {
        $settings = IamSetting::all()->pluck('value', 'key')->toArray();

        $this->require2fa = filter_var($settings['iam.security.require_2fa'] ?? $settings['require_2fa'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->defaultUserRole = $settings['iam.security.default_user_role'] ?? $settings['iam.default_role'] ?? $settings['default_user_role'] ?? 'USER';
        $this->rememberMeDays = (int) ($settings['iam.security.remember_me_days'] ?? 30);
        $this->loginAlertNotification = filter_var($settings['iam.security.login_alert_notification'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $this->passwordExpiryDays = (int) ($settings['iam.security.password_expiry_days'] ?? $settings['password_expiry_days'] ?? 90);
        $this->minPasswordLength = (int) ($settings['iam.security.min_password_length'] ?? 8);
        $this->requireUppercase = filter_var($settings['iam.security.require_uppercase'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $this->requireNumeric = filter_var($settings['iam.security.require_numeric'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $this->requireSpecialChar = filter_var($settings['iam.security.require_special_char'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $this->passwordHistoryCount = (int) ($settings['iam.security.password_history_count'] ?? 3);

        $this->maxLoginAttempts = (int) ($settings['iam.security.max_login_attempts'] ?? $settings['max_login_attempts'] ?? 5);
        $this->lockoutDurationMinutes = (int) ($settings['iam.security.lockout_minutes'] ?? 15);
        $this->autoBlockIp = filter_var($settings['iam.security.auto_block_ip'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $this->sessionTimeoutMinutes = (int) ($settings['iam.security.session_timeout_minutes'] ?? $settings['iam.session_lifetime'] ?? $settings['session_timeout_minutes'] ?? 120);
        $this->singleSessionPerUser = filter_var($settings['iam.security.single_session'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->strictSessionIp = filter_var($settings['iam.security.strict_session_ip'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $this->ipWhitelistEnabled = filter_var($settings['iam.security.ip_whitelist_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->ipWhitelist = $settings['iam.security.ip_whitelist'] ?? "127.0.0.1\n::1";

        $latestRecord = IamSetting::where('group', 'security')->latest('updated_at')->first();
        $this->lastSavedAt = $latestRecord?->updated_at ? $latestRecord->updated_at->isoFormat('D MMMM Y, HH:mm') : null;
    }

    public function quickSet(string $field, mixed $value): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && ($user->hasRole('SUPER-ADMIN') || $user->hasAnyPermission(['iam.manage', 'security.center.manage'])), 403);

        if (property_exists($this, $field) && $field !== 'sudoPassword') {
            $this->{$field} = $value;
        }
    }

    public function addCurrentIp(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && ($user->hasRole('SUPER-ADMIN') || $user->hasAnyPermission(['iam.manage', 'security.center.manage'])), 403);

        $current = $this->currentClientIp;
        if (! str_contains($this->ipWhitelist, $current)) {
            $this->ipWhitelist = trim($this->ipWhitelist) ? trim($this->ipWhitelist)."\n".$current : $current;
        }
    }

    public function applyPreset(string $preset): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && ($user->hasRole('SUPER-ADMIN') || $user->hasAnyPermission(['iam.manage', 'security.center.manage'])), 403);

        if ($preset === 'enterprise') {
            $this->require2fa = true;
            $this->minPasswordLength = 10;
            $this->passwordExpiryDays = 60;
            $this->requireUppercase = true;
            $this->requireNumeric = true;
            $this->requireSpecialChar = true;
            $this->passwordHistoryCount = 5;
            $this->maxLoginAttempts = 5;
            $this->lockoutDurationMinutes = 30;
            $this->autoBlockIp = true;
            $this->sessionTimeoutMinutes = 60;
            $this->singleSessionPerUser = true;
            $this->strictSessionIp = true;
            $this->loginAlertNotification = true;

            $this->dispatch('sweet-alert', icon: 'info', title: 'Preset Enterprise Diterapkan', text: 'Konfigurasi pengerasan maksimal (High-Security) telah dimuat. Klik Simpan untuk menerapkannya.');
        } elseif ($preset === 'standard') {
            $this->require2fa = false;
            $this->minPasswordLength = 8;
            $this->passwordExpiryDays = 90;
            $this->requireUppercase = true;
            $this->requireNumeric = true;
            $this->requireSpecialChar = false;
            $this->passwordHistoryCount = 3;
            $this->maxLoginAttempts = 5;
            $this->lockoutDurationMinutes = 15;
            $this->autoBlockIp = true;
            $this->sessionTimeoutMinutes = 120;
            $this->singleSessionPerUser = false;
            $this->strictSessionIp = false;
            $this->loginAlertNotification = true;

            $this->dispatch('sweet-alert', icon: 'info', title: 'Preset Standar Diterapkan', text: 'Konfigurasi seimbang dan ramah operasional telah dimuat. Klik Simpan untuk menerapkannya.');
        } elseif ($preset === 'flexible') {
            $this->require2fa = false;
            $this->minPasswordLength = 8;
            $this->passwordExpiryDays = 180;
            $this->requireUppercase = true;
            $this->requireNumeric = false;
            $this->requireSpecialChar = false;
            $this->passwordHistoryCount = 1;
            $this->maxLoginAttempts = 10;
            $this->lockoutDurationMinutes = 10;
            $this->autoBlockIp = false;
            $this->sessionTimeoutMinutes = 240;
            $this->singleSessionPerUser = false;
            $this->strictSessionIp = false;
            $this->loginAlertNotification = false;

            $this->dispatch('sweet-alert', icon: 'info', title: 'Preset Fleksibel Diterapkan', text: 'Konfigurasi akses fleksibel dimuat. Klik Simpan untuk menerapkannya.');
        }
    }

    /**
     * Hitung Skor Postur Keamanan Dinamis (0 - 100) memadukan state aktif & konfigurasi aplikasi riil.
     *
     * @return array<string, mixed>
     */
    public function getSecurityPostureProperty(): array
    {
        $score = 25;

        if ($this->require2fa) {
            $score += 15;
        }
        if ($this->loginAlertNotification) {
            $score += 5;
        }

        if ($this->minPasswordLength >= 10) {
            $score += 8;
        } elseif ($this->minPasswordLength >= 8) {
            $score += 4;
        }

        if ($this->requireUppercase) {
            $score += 3;
        }
        if ($this->requireNumeric) {
            $score += 3;
        }
        if ($this->requireSpecialChar) {
            $score += 3;
        }
        if ($this->passwordExpiryDays > 0 && $this->passwordExpiryDays <= 90) {
            $score += 3;
        }

        if ($this->maxLoginAttempts <= 5) {
            $score += 6;
        }
        if ($this->lockoutDurationMinutes >= 15) {
            $score += 4;
        }
        if ($this->autoBlockIp) {
            $score += 5;
        }

        if ($this->sessionTimeoutMinutes <= 120) {
            $score += 4;
        }
        if ($this->singleSessionPerUser) {
            $score += 3;
        }
        if ($this->strictSessionIp) {
            $score += 3;
        }

        if ((bool) config('session.encrypt', false)) {
            $score += 4;
        }
        if ((bool) config('security.enabled', true)) {
            $score += 3;
        }
        if ((bool) config('csp.enabled', false) || app()->isProduction()) {
            $score += 3;
        }

        $warnings = method_exists($enforcer = app(SecurityPolicyEnforcer::class), 'getWeakConfigurationWarnings')
            ? $enforcer->getWeakConfigurationWarnings()
            : [];
        foreach ($warnings as $warning) {
            $severity = is_array($warning) ? ($warning['severity'] ?? 'medium') : 'medium';
            $score -= match ($severity) {
                'critical' => 15,
                'high' => 10,
                default => 5,
            };
        }

        $score = min(100, max(10, $score));

        if ($score >= 88) {
            return [
                'score' => $score,
                'grade' => 'A+',
                'status' => 'SANGAT AMAN / ENTERPRISE',
                'color' => 'success',
                'bg_gradient' => 'linear-gradient(135deg, #059669 0%, #10b981 100%)',
                'text_color' => '#10b981',
                'badge_class' => 'bg-success',
                'description' => 'Konfigurasi perlindungan berlapis aktif dengan standar pertahanan siber enterprise.',
                'warnings' => $warnings,
            ];
        } elseif ($score >= 75) {
            return [
                'score' => $score,
                'grade' => 'A',
                'status' => 'AMAN & TERLINDUNGI',
                'color' => 'info',
                'bg_gradient' => 'linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%)',
                'text_color' => '#0ea5e9',
                'badge_class' => 'bg-info',
                'description' => 'Sistem memiliki proteksi kredensial dan sesi yang baik sesuai regulasi kepatuhan.',
                'warnings' => $warnings,
            ];
        } elseif ($score >= 60) {
            return [
                'score' => $score,
                'grade' => 'B',
                'status' => 'MODERAT / CUKUP',
                'color' => 'warning',
                'bg_gradient' => 'linear-gradient(135deg, #d97706 0%, #f59e0b 100%)',
                'text_color' => '#f59e0b',
                'badge_class' => 'bg-warning',
                'description' => 'Keamanan berjalan standar. Disarankan mengaktifkan 2FA atau memperketat panjang password.',
                'warnings' => $warnings,
            ];
        }

        return [
            'score' => $score,
            'grade' => 'C',
            'status' => 'BUTUH PENINGKATAN',
            'color' => 'danger',
            'bg_gradient' => 'linear-gradient(135deg, #dc2626 0%, #f43f5e 100%)',
            'text_color' => '#f43f5e',
            'badge_class' => 'bg-danger',
            'description' => 'Terdapat beberapa celah kebijakan yang dapat membahayakan akun pengguna.',
            'warnings' => $warnings,
        ];
    }

    /**
     * Save Security Settings to Database (requires 10-minute SudoModeService per NFR-SEC-009).
     */
    public function saveSettings(): void
    {
        $user = auth()->user();
        if (! $user instanceof User || (! $user->hasRole('SUPER-ADMIN') && ! $user->hasAnyPermission(['iam.manage', 'security.center.manage']))) {
            abort(403, 'Akses ditolak. Anda tidak memiliki wewenang untuk mengubah pengaturan keamanan sistem.');
        }

        if (! $this->verifySudoMode($user, 'Konfirmasi password (sudo mode 10 menit) diperlukan untuk mengubah kebijakan keamanan IAM.')) {
            return;
        }

        $this->validate();

        if (strtoupper(trim($this->defaultUserRole)) === 'SUPER-ADMIN') {
            $this->addError('defaultUserRole', 'Role default pendaftaran tidak boleh ditetapkan menjadi SUPER-ADMIN.');

            return;
        }

        if (! $user->hasRole('SUPER-ADMIN')) {
            $targetRole = Role::where('name', $this->defaultUserRole)->first();
            $targetLevel = (int) ($targetRole?->level ?? \App\Models\Role::getDefaultLevel($this->defaultUserRole));
            if ($user->highestRoleLevel() <= $targetLevel) {
                abort(403, 'Anda tidak dapat menetapkan role default dengan level otoritas lebih tinggi atau setara.');
            }
        }

        $settings = [
            'iam.security.require_2fa' => ['value' => $this->require2fa ? '1' : '0', 'type' => 'boolean', 'group' => 'security', 'display' => 'Wajibkan 2FA Global'],
            'security.require_2fa' => ['value' => $this->require2fa ? '1' : '0', 'type' => 'boolean', 'group' => 'security', 'display' => 'Wajibkan 2FA Global'],
            'iam.security.default_user_role' => ['value' => $this->defaultUserRole, 'type' => 'string', 'group' => 'security', 'display' => 'Role Default Pendaftaran'],
            'iam.default_role' => ['value' => $this->defaultUserRole, 'type' => 'string', 'group' => 'general', 'display' => 'Role Default IAM'],
            'iam.security.remember_me_days' => ['value' => (string) $this->rememberMeDays, 'type' => 'integer', 'group' => 'security', 'display' => 'Masa Berlaku Remember Device'],
            'iam.security.login_alert_notification' => ['value' => $this->loginAlertNotification ? '1' : '0', 'type' => 'boolean', 'group' => 'security', 'display' => 'Notifikasi Login Baru'],

            'iam.security.password_expiry_days' => ['value' => (string) $this->passwordExpiryDays, 'type' => 'integer', 'group' => 'security', 'display' => 'Masa Kadaluarsa Password'],
            'iam.security.min_password_length' => ['value' => (string) $this->minPasswordLength, 'type' => 'integer', 'group' => 'security', 'display' => 'Panjang Minimal Password'],
            'security.min_password_length' => ['value' => (string) $this->minPasswordLength, 'type' => 'integer', 'group' => 'security', 'display' => 'Panjang Minimal Password'],
            'iam.security.require_uppercase' => ['value' => $this->requireUppercase ? '1' : '0', 'type' => 'boolean', 'group' => 'security', 'display' => 'Wajib Huruf Besar'],
            'security.require_uppercase' => ['value' => $this->requireUppercase ? '1' : '0', 'type' => 'boolean', 'group' => 'security', 'display' => 'Wajib Huruf Besar'],
            'iam.security.require_numeric' => ['value' => $this->requireNumeric ? '1' : '0', 'type' => 'boolean', 'group' => 'security', 'display' => 'Wajib Angka'],
            'security.require_numeric' => ['value' => $this->requireNumeric ? '1' : '0', 'type' => 'boolean', 'group' => 'security', 'display' => 'Wajib Angka'],
            'iam.security.require_special_char' => ['value' => $this->requireSpecialChar ? '1' : '0', 'type' => 'boolean', 'group' => 'security', 'display' => 'Wajib Simbol Unik'],
            'security.require_special_char' => ['value' => $this->requireSpecialChar ? '1' : '0', 'type' => 'boolean', 'group' => 'security', 'display' => 'Wajib Simbol Unik'],
            'iam.security.password_history_count' => ['value' => (string) $this->passwordHistoryCount, 'type' => 'integer', 'group' => 'security', 'display' => 'Histori Cegah Pakai Ulang'],

            'iam.security.max_login_attempts' => ['value' => (string) $this->maxLoginAttempts, 'type' => 'integer', 'group' => 'security', 'display' => 'Batas Percobaan Login Gagal'],
            'security.max_login_attempts' => ['value' => (string) $this->maxLoginAttempts, 'type' => 'integer', 'group' => 'security', 'display' => 'Batas Percobaan Login Gagal'],
            'iam.security.lockout_minutes' => ['value' => (string) $this->lockoutDurationMinutes, 'type' => 'integer', 'group' => 'security', 'display' => 'Durasi Penguncian Akun'],
            'security.lockout_duration_minutes' => ['value' => (string) $this->lockoutDurationMinutes, 'type' => 'integer', 'group' => 'security', 'display' => 'Durasi Penguncian Akun'],
            'iam.security.auto_block_ip' => ['value' => $this->autoBlockIp ? '1' : '0', 'type' => 'boolean', 'group' => 'security', 'display' => 'Auto Block IP Mencurigakan'],

            'iam.security.session_timeout_minutes' => ['value' => (string) $this->sessionTimeoutMinutes, 'type' => 'integer', 'group' => 'security', 'display' => 'Waktu Sesi Idle Timeout'],
            'iam.session_lifetime' => ['value' => (string) $this->sessionTimeoutMinutes, 'type' => 'integer', 'group' => 'session', 'display' => 'Sesi Lifetime IAM'],
            'iam.security.single_session' => ['value' => $this->singleSessionPerUser ? '1' : '0', 'type' => 'boolean', 'group' => 'security', 'display' => 'Batasi Sesi Tunggal'],
            'security.single_session' => ['value' => $this->singleSessionPerUser ? '1' : '0', 'type' => 'boolean', 'group' => 'security', 'display' => 'Batasi Sesi Tunggal'],
            'iam.security.strict_session_ip' => ['value' => $this->strictSessionIp ? '1' : '0', 'type' => 'boolean', 'group' => 'security', 'display' => 'Strict IP Session Binding'],

            'iam.security.ip_whitelist_enabled' => ['value' => $this->ipWhitelistEnabled ? '1' : '0', 'type' => 'boolean', 'group' => 'security', 'display' => 'Aktivasi IP Whitelist'],
            'iam.security.ip_whitelist' => ['value' => $this->ipWhitelist, 'type' => 'text', 'group' => 'security', 'display' => 'Daftar IP Diizinkan'],
        ];

        DB::transaction(function () use ($settings, $user): void {
            foreach ($settings as $key => $data) {
                IamSetting::updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => $data['value'],
                        'type' => $data['type'],
                        'group' => $data['group'],
                        'display_name' => $data['display'],
                        'is_public' => false,
                        'updated_by' => $user->id,
                    ]
                );
            }
        });

        if (method_exists(SecurityPolicyEnforcer::class, 'invalidateCache')) {
            SecurityPolicyEnforcer::invalidateCache();
        } else {
            app(SecurityPolicyEnforcer::class)->clearMemo();
        }

        $this->recordAuditEvent(
            action: 'security_setting.updated',
            user: $user,
            metadata: [
                'score' => $this->securityPosture['score'],
                'require_2fa' => $this->require2fa,
                'min_password_length' => $this->minPasswordLength,
                'max_login_attempts' => $this->maxLoginAttempts,
                'session_timeout' => $this->sessionTimeoutMinutes,
            ],
            description: 'Memperbarui kebijakan pengerasan keamanan IAM (Skor Postur: '.$this->securityPosture['score'].'%)',
        );

        $this->lastSavedAt = now()->isoFormat('D MMMM Y, HH:mm');

        $this->dispatch('sweet-alert', [
            'icon' => 'success',
            'title' => 'Pengaturan Keamanan Disimpan!',
            'text' => 'Seluruh parameter pengerasan dan kebijakan akses IAM berhasil diperbarui secara instan.',
        ]);
    }

    /**
     * Emergency Action: Revoke All User Sessions (requires SUPER-ADMIN + 10-minute SudoModeService).
     */
    public function revokeAllSessions(): void
    {
        $user = auth()->user();
        if (! $user instanceof User || ! $user->hasRole('SUPER-ADMIN')) {
            abort(403, 'Hanya SUPER-ADMIN yang dapat menjalankan aksi darurat ini.');
        }

        if (! $this->verifySudoMode($user, 'Konfirmasi password (sudo mode 10 menit) diperlukan untuk memutus semua sesi pengguna.')) {
            return;
        }

        try {
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', '!=', $user->id)->delete();
            }

            // Also invalidate remember tokens & Sanctum personal access tokens for all other users
            if (Schema::hasTable('users')) {
                User::query()->where('id', '!=', $user->id)->update(['remember_token' => null]);
            }

            if (Schema::hasTable('personal_access_tokens')) {
                DB::table('personal_access_tokens')
                    ->where('tokenable_type', User::class)
                    ->where('tokenable_id', '!=', $user->id)
                    ->delete();
            }

            // Best-effort Redis active_sessions purge
            try {
                $otherIds = User::query()->where('id', '!=', $user->id)->pluck('id');
                foreach ($otherIds as $otherId) {
                    Redis::del('active_sessions:user:'.$otherId);
                }
            } catch (\Throwable) {
            }

            $this->recordAuditEvent(
                action: 'session.revoked_all',
                user: $user,
                metadata: ['initiated_by' => $user->id],
                description: 'Melakukan force-logout darurat untuk seluruh sesi pengguna aktif',
            );

            $this->dispatch('sweet-alert', [
                'icon' => 'success',
                'title' => 'Sesi Berhasil Di-revoke!',
                'text' => 'Seluruh sesi pengguna lain telah diputus paksa. Pengguna harus login ulang.',
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('sweet-alert', [
                'icon' => 'error',
                'title' => 'Gagal Memutus Sesi',
                'text' => 'Terjadi kendala saat membersihkan tabel sesi: '.$e->getMessage(),
            ]);
        }
    }

    protected function verifySudoMode(User $user, string $message): bool
    {
        $sudo = app(SudoModeService::class);
        if ($sudo->isActive()) {
            return true;
        }

        if ($this->sudoPassword !== '') {
            if (! $sudo->confirmWithPassword($user, $this->sudoPassword)) {
                $this->addError('sudoPassword', 'Kata sandi konfirmasi (Sudo Mode) tidak valid.');

                return false;
            }

            $this->sudoPassword = '';

            return true;
        }

        $sudo->ensureActive($message);

        return true;
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    protected function recordAuditEvent(string $action, User $user, array $metadata = [], ?string $description = null): void
    {
        try {
            if (class_exists(UnifiedAuditLogger::class)) {
                UnifiedAuditLogger::record(
                    stream: SystemAuditLog::STREAM_SECURITY,
                    action: $action,
                    subject: ['type' => IamSetting::class, 'id' => null, 'label' => 'IAM Security Settings'],
                    metadata: $metadata,
                    module: 'iam_security_setting',
                    status: 'success',
                    severity: 'warning',
                    actor: $user,
                );
            } elseif (Schema::hasTable('system_audit_logs')) {
                SystemAuditLog::create([
                    'stream' => 'SECURITY',
                    'module' => 'iam_security_setting',
                    'action' => $action,
                    'status' => 'success',
                    'severity' => 'warning',
                    'actor_id' => $user->id,
                    'actor_type' => User::class,
                    'actor_name' => $user->name,
                    'actor_role' => $user->role_name,
                    'ip_address' => request()?->ip(),
                    'user_agent' => request()?->userAgent(),
                    'metadata' => $metadata,
                    'occurred_at' => now(),
                ]);
            }
        } catch (\Throwable) {
        }
    }

    public function render()
    {
        $sudo = app(SudoModeService::class);

        return view('livewire.system.iam.iam-security-setting', [
            'securityPosture' => $this->securityPosture,
            'availableRoles' => $this->availableRoles,
            'require2fa' => $this->require2fa,
            'defaultUserRole' => $this->defaultUserRole,
            'rememberMeDays' => $this->rememberMeDays,
            'loginAlertNotification' => $this->loginAlertNotification,
            'passwordExpiryDays' => $this->passwordExpiryDays,
            'minPasswordLength' => $this->minPasswordLength,
            'requireUppercase' => $this->requireUppercase,
            'requireNumeric' => $this->requireNumeric,
            'requireSpecialChar' => $this->requireSpecialChar,
            'passwordHistoryCount' => $this->passwordHistoryCount,
            'maxLoginAttempts' => $this->maxLoginAttempts,
            'lockoutDurationMinutes' => $this->lockoutDurationMinutes,
            'autoBlockIp' => $this->autoBlockIp,
            'sessionTimeoutMinutes' => $this->sessionTimeoutMinutes,
            'singleSessionPerUser' => $this->singleSessionPerUser,
            'strictSessionIp' => $this->strictSessionIp,
            'ipWhitelistEnabled' => $this->ipWhitelistEnabled,
            'ipWhitelist' => $this->ipWhitelist,
            'currentClientIp' => $this->currentClientIp,
            'lastSavedAt' => $this->lastSavedAt,
            'isSudoActive' => $sudo->isActive(),
            'sudoRemainingSeconds' => $sudo->remainingSeconds(),
        ])
            ->layout('layouts.base')
            ->layoutData(['title' => 'Security & Hardening Governance — IAM Center']);
    }
}
