<?php

declare(strict_types=1);

namespace App\Models;

use App\Jobs\SendWhatsAppMessage;
use App\Models\DinamisForm\FormAnswer;
use App\Models\Iam\IamUserOverride;
use App\Platform\Iam\IamUserScope;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\Security\UrlSafetyValidator;
use App\Platform\Settings\UserPreferenceService;
use App\Rules\SecureProfilePhoto;
use App\Traits\Auditable;
use App\Traits\HasBulkAction;
use App\Traits\HasPolymorphicMedia;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;
use Spatie\MediaLibrary\HasMedia;
use Spatie\Permission\Contracts\Permission as PermissionContract;
use Spatie\Permission\Models\Role as SpatieRole;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements HasLocalePreference, HasMedia, MustVerifyEmail
{
    use Auditable;
    use HasApiTokens;
    use HasBulkAction;
    use HasFactory;
    use HasPolymorphicMedia;
    use HasProfilePhoto;
    use HasRoles {
        syncRoles as traitSyncRoles;
        assignRole as traitAssignRole;
        removeRole as traitRemoveRole;
    }
    use Notifiable;
    use SoftDeletes;
    use TwoFactorAuthenticatable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'email_verified_at',
        'password',
        'phone_e164',
        'phone_verified_at',
        'must_change_password',
        'password_changed_at',
        'status_account',
        'locked_until',
        'last_login_at',
        'last_login_ip',
        'last_seen',
        'profile_photo_path',
        'signature_path',
        'signature_updated_at',
        'current_team_id',
        'alamat',
        'keterangan_alamat',
        'preferences',
        'deleted_by',
    ];

    protected string $guard_name = 'web';

    protected ?int $memoizedHighestRoleLevel = null;

    protected ?object $memoizedRolesRelation = null;

    /** @var array<int, string> */
    protected array $auditIgnored = [
        'last_login_at',
        'last_login_ip',
        'last_seen',
        'updated_at',
        'remember_token',
        'preferences',
    ];

    protected static function booted(): void
    {
        static::created(function (User $user): void {
            if ($user->roles()->count() === 0 && ! $user->hasAnyRole()) {
                $role = SpatieRole::firstOrCreate(
                    ['name' => 'USER', 'guard_name' => 'web'],
                    ['level' => (int) config('platform.role_scale.USER', 10)]
                );
                $user->assignRole($role);
            }
        });

        static::forceDeleting(function (User $user): void {
            $user->roles()->detach();
            $user->permissions()->detach();
        });
    }

    public function getRoleNameAttribute(): ?string
    {
        return $this->roles->first()?->name ?? 'USER';
    }

    public function preferredLocale(): string
    {
        return app(UserPreferenceService::class)->get($this)['locale'];
    }

    /**
     * Route Spatie checkPermissionTo through UnifiedAuthorizationService (Single-Engine IAM).
     */
    public function checkPermissionTo($permission, $guardName = null): bool
    {
        $permName = is_string($permission)
            ? $permission
            : ($permission instanceof PermissionContract ? $permission->name : (string) $permission);

        // Model policy abilities with dedicated hierarchy/self-protection/sudo rules
        if (in_array($permName, ['delete', 'forceDelete', 'force_delete', 'restore', 'changeRole', 'createWithPayload', 'toggleStatus'], true)) {
            return false;
        }

        return app(UnifiedAuthorizationService::class)->hasPermission($this, $permName);
    }

    /**
     * Route Spatie hasPermissionTo through UnifiedAuthorizationService (Single-Engine IAM).
     */
    public function hasPermissionTo($permission, $guardName = null): bool
    {
        $permName = is_string($permission)
            ? $permission
            : ($permission instanceof PermissionContract ? $permission->name : (string) $permission);

        return app(UnifiedAuthorizationService::class)->hasPermission($this, $permName);
    }

    public function syncRoles(...$roles): static
    {
        $this->memoizedHighestRoleLevel = null;
        $this->memoizedRolesRelation = null;
        $result = $this->traitSyncRoles(...$roles);
        app(UnifiedAuthorizationService::class)->invalidateCache($this);

        return $result;
    }

    public function assignRole(...$roles): static
    {
        $this->memoizedHighestRoleLevel = null;
        $this->memoizedRolesRelation = null;
        $result = $this->traitAssignRole(...$roles);
        app(UnifiedAuthorizationService::class)->invalidateCache($this);

        return $result;
    }

    public function removeRole($role): static
    {
        $this->memoizedHighestRoleLevel = null;
        $this->memoizedRolesRelation = null;
        $result = $this->traitRemoveRole($role);
        app(UnifiedAuthorizationService::class)->invalidateCache($this);

        return $result;
    }

    public function isAdministrativeUser(): bool
    {
        $this->loadMissing('roles');

        if ($this->hasRole('USER') && $this->roles->count() === 1) {
            return false;
        }

        return $this->hasAnyRole([
            'SUPER-ADMIN',
            'ADMIN',
            'MANAGER',
        ]) || $this->highestRoleLevel() >= 20 || ! $this->hasRole('USER');
    }

    public function isPelanggan(): bool
    {
        return ! $this->isAdministrativeUser();
    }

    public function getRoleMetaAttribute(): array
    {
        $roleName = $this->role_name ?: 'USER';
        $meta = config('roles.'.$roleName);

        return $meta ?: [
            'label' => $roleName,
            'bg' => 'bg-secondary',
            'text' => 'text-white',
            'gradient' => 'background: linear-gradient(135deg, #64748b, #475569); color: #fff;',
            'icon' => 'ni-user',
        ];
    }

    /**
     * Backward-compatible phone accessor mapped to phone_e164.
     */
    public function getPhoneAttribute(): ?string
    {
        return $this->attributes['phone_e164'] ?? null;
    }

    public function setPhoneAttribute(?string $value): void
    {
        $this->attributes['phone_e164'] = $value;
    }

    /**
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'must_change_password' => 'boolean',
        'password_changed_at' => 'datetime',
        'locked_until' => 'datetime',
        'last_login_at' => 'datetime',
        'last_seen' => 'datetime',
        'status_account' => 'integer',
        'signature_updated_at' => 'datetime',
        'preferences' => 'array',
    ];

    /**
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
    ];

    public function getProfilePhotoUrlAttribute(): string
    {
        if ($this->profile_photo_path) {
            return Storage::url($this->profile_photo_path);
        }

        return asset('images/avatar/default_avatar.jpg');
    }

    public static function totalUser(): int
    {
        return static::count();
    }

    public function sendMessageWA(string $phone, string $message, ?string $file = null): bool
    {
        try {
            SendWhatsAppMessage::dispatch($phone, $message, $file)
                ->afterCommit()
                ->onQueue('notifications');
        } catch (\Throwable $e) {
            Log::warning('Gagal mengantrikan job WA (tetap lanjut).', [
                'phone' => $phone,
                'err' => $e->getMessage(),
            ]);
        }

        return true;
    }

    public function sendNotification(mixed $user, string $title, string $keterangan, string $url, string $type): void
    {
        Notification::create([
            'user_id' => $user,
            'title' => $title,
            'keterangan' => $keterangan,
            'url' => $url,
            'type' => $type,
        ]);
    }

    public function registerMediaCollections(): void
    {
        $this
            ->addMediaCollection('signature')
            ->singleFile()
            ->useDisk((string) config('platform.storage.private_disk', 'private'));
    }

    public function uploadedFile(?UploadedFile $file, string $collectionName, string $filePrefix): array
    {
        $acceptedMimeTypes = [
            'image/jpeg',
            'image/png',
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];

        if ($file) {
            try {
                $extension = $file->getClientOriginalExtension();
                $mimeType = $file->getMimeType();

                if (! in_array($mimeType, $acceptedMimeTypes, true)) {
                    return [
                        'status' => false,
                        'message' => "Tipe file \"{$mimeType}\" tidak diizinkan.",
                    ];
                }

                $newFileName = $filePrefix.'_'.time().'_'.random_int(1000, 9999).'.'.$extension;

                $this
                    ->addMedia($file)
                    ->usingFileName($newFileName)
                    ->toMediaCollection($collectionName);

                return [
                    'status' => true,
                ];
            } catch (\Throwable $th) {
                return [
                    'status' => false,
                    'message' => 'Exception saat upload file: '.$th->getMessage(),
                ];
            }
        }

        return [
            'status' => true,
        ];
    }

    /**
     * NFR-SEC-007: Fetch profile photo from external URL ONLY after SSRF validation.
     */
    public function setProfilePhotoFromUrlIfAny(User $user, ?string $url): void
    {
        if (empty($url)) {
            return;
        }

        if (! UrlSafetyValidator::isSafeExternalUrl($url)) {
            Log::warning('SSRF protection blocked unsafe external profile photo URL.', [
                'user_id' => $user->id,
                'url' => $url,
            ]);

            return;
        }

        $tmpPath = null;

        try {
            $resp = Http::timeout(15)
                ->withOptions(['allow_redirects' => false])
                ->get($url);

            if (! $resp->ok()) {
                return;
            }

            $body = $resp->body();
            if (strlen($body) > 2097152 || strlen($body) < 100) {
                return;
            }

            $rawMime = strtolower((string) ($resp->header('Content-Type') ?? ''));
            $mime = trim(explode(';', $rawMime)[0]);
            if (! in_array($mime, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'], true)) {
                return;
            }

            $ext = match ($mime) {
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => 'jpg',
            };

            $tmpDir = storage_path('app/tmp');
            if (! is_dir($tmpDir)) {
                @mkdir($tmpDir, 0775, true);
            }

            $tmpPath = $tmpDir.'/pp_'.Str::uuid().'.'.$ext;
            file_put_contents($tmpPath, $body);

            $uploaded = new UploadedFile(
                $tmpPath,
                basename($tmpPath),
                $mime === 'image/jpg' ? 'image/jpeg' : $mime,
                null,
                true
            );

            $validator = Validator::make(['photo' => $uploaded], [
                'photo' => [new SecureProfilePhoto],
            ]);

            if ($validator->fails()) {
                return;
            }

            $user->updateProfilePhoto($uploaded);
        } catch (\Throwable $e) {
            Log::warning('Gagal set profile photo dari URL: '.$e->getMessage());
        } finally {
            if ($tmpPath !== null && file_exists($tmpPath)) {
                @unlink($tmpPath);
            }
        }
    }

    /**
     * FR-IAM-006 / NFR-SEC-003: Fail-closed GD decoding & re-encoding for profile photos.
     *
     * @param  string  $storagePath
     */
    public function updateProfilePhoto(UploadedFile $photo, $storagePath = 'profile-photos'): void
    {
        $realPath = $photo->getRealPath();
        if (! $realPath || ! file_exists($realPath) || ! is_readable($realPath)) {
            throw ValidationException::withMessages([
                'photo' => 'Berkas foto profil tidak valid atau tidak dapat dibaca.',
            ]);
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string) finfo_file($finfo, $realPath) : '';

        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw ValidationException::withMessages([
                'photo' => 'Format citra foto profil tidak didukung.',
            ]);
        }

        $reencoded = false;

        try {
            if ($mime === 'image/jpeg') {
                $img = @imagecreatefromjpeg($realPath);
                if ($img !== false) {
                    $reencoded = @imagejpeg($img, $realPath, 90);
                }
            } elseif ($mime === 'image/png') {
                $img = @imagecreatefrompng($realPath);
                if ($img !== false) {
                    imagealphablending($img, false);
                    imagesavealpha($img, true);
                    $reencoded = @imagepng($img, $realPath, 8);
                }
            } elseif ($mime === 'image/webp') {
                if (function_exists('imagecreatefromwebp') && function_exists('imagewebp')) {
                    $img = @imagecreatefromwebp($realPath);
                    if ($img !== false) {
                        $reencoded = @imagewebp($img, $realPath, 90);
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Sanitasi re-encode profil photo gagal: '.$e->getMessage());
            $reencoded = false;
        }

        if (! $reencoded) {
            throw ValidationException::withMessages([
                'photo' => 'Berkas gambar gagal didekode ulang oleh mesin GD. Unggahan ditolak.',
            ]);
        }

        tap($this->profile_photo_path, function (?string $previous) use ($photo, $storagePath): void {
            $this->forceFill([
                'profile_photo_path' => $photo->storePublicly(
                    $storagePath,
                    ['disk' => $this->profilePhotoDisk()]
                ),
            ])->save();

            if ($previous) {
                Storage::disk($this->profilePhotoDisk())->delete($previous);
            }
        });
    }

    public function form_answers(): HasMany
    {
        return $this->hasMany(FormAnswer::class, 'created_by');
    }

    public function permissionOverrides(): HasMany
    {
        return $this->hasMany(IamUserOverride::class, 'user_id');
    }

    public function highestRoleLevel(): int
    {
        $this->loadMissing('roles');
        $roles = $this->getRelation('roles');

        if ($this->memoizedHighestRoleLevel !== null && $this->memoizedRolesRelation === $roles) {
            return $this->memoizedHighestRoleLevel;
        }

        $superAdminLevel = (int) config('platform.role_scale.SUPER-ADMIN', 100);
        $maxLevel = 0;

        foreach ($roles as $role) {
            if (strtoupper((string) $role->name) === 'SUPER-ADMIN') {
                $maxLevel = $superAdminLevel;
                break;
            }

            $rawLevel = (int) ($role->getRawOriginal('level') ?? 0);
            $effectiveLevel = $rawLevel > 0 ? $rawLevel : Role::getDefaultLevel($role->name);
            if ($effectiveLevel > $maxLevel) {
                $maxLevel = $effectiveLevel;
            }
        }

        $this->memoizedHighestRoleLevel = $maxLevel;
        $this->memoizedRolesRelation = $roles;

        return $maxLevel;
    }

    public function scopeForActor(Builder $query, User $actor): Builder
    {
        if ($actor->hasRole('SUPER-ADMIN')) {
            return $query;
        }

        $actorLevel = $actor->highestRoleLevel();

        return $query->where(function (Builder $q) use ($actor, $actorLevel): void {
            $q->where('users.id', $actor->id)
                ->orWhere(function (Builder $sub) use ($actorLevel): void {
                    $sub->whereDoesntHave('roles', static function (Builder $rq) use ($actorLevel): void {
                        $rq->where('name', 'SUPER-ADMIN')
                            ->orWhere('level', '>=', $actorLevel);
                    });
                });
        });
    }

    public function canManage(User $target): bool
    {
        if ($this->hasRole('SUPER-ADMIN')) {
            return true;
        }

        return $this->highestRoleLevel() > $target->highestRoleLevel();
    }

    /**
     * FR-IAM-007: Generate a cryptographic random password, require change on next login,
     * and invalidate all active browser sessions and Sanctum API tokens.
     */
    public function resetPasswordSecurely(): string
    {
        $temporaryPassword = Str::password(16);

        $this->forceFill([
            'password' => Hash::make($temporaryPassword),
            'must_change_password' => true,
            'remember_token' => null,
        ])->save();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $this->id)->delete();
        }

        if (Schema::hasTable('personal_access_tokens')) {
            $this->tokens()->delete();
        }

        return $temporaryPassword;
    }

    /**
     * Handle single-record or batch bulk actions on User models.
     *
     * @param  array<int, int|string>  $ids
     * @param  array<string, mixed>  $payload
     */
    public function onBulkAction(string $action, array $ids = [], array $payload = [], ?int $actorId = null): bool
    {
        if ($ids !== []) {
            $users = static::withTrashed()->whereIn('id', $ids)->get();
            if ($users->isEmpty()) {
                return false;
            }

            $succeeded = false;
            foreach ($users as $user) {
                if ($user->onBulkAction($action, [], $payload, $actorId)) {
                    $succeeded = true;
                }
            }

            return $succeeded;
        }

        if (! $this->exists) {
            return false;
        }

        switch ($action) {
            case 'reset_password':
                $this->resetPasswordSecurely();
                Log::info("Password untuk User ID {$this->id} telah direset secara kriptografis (must_change_password = true).");

                return true;

            case 'reset_2fa':
                $this->two_factor_secret = null;
                $this->two_factor_recovery_codes = null;
                $this->two_factor_confirmed_at = null;
                $this->save();
                Log::info("2FA untuk User ID {$this->id} telah direset.");

                return true;

            case 'force_logout':
                $this->remember_token = null;
                $this->save();
                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $this->id)->delete();
                }
                if (Schema::hasTable('personal_access_tokens')) {
                    $this->tokens()->delete();
                }
                Log::info("User ID {$this->id} telah di-force logout dari semua sesi.");

                return true;

            case 'delete':
                return $this->defaultBulkDelete();

            case 'restore':
                return $this->defaultBulkRestore();

            case 'force_delete':
                return $this->defaultBulkForceDelete();
        }

        return false;
    }

    public function iamScopes(): HasMany
    {
        return $this->hasMany(IamUserScope::class, 'user_id');
    }
}
