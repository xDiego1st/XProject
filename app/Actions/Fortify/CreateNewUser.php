<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Models\User;
use App\Platform\Auth\AuthSettings;
use App\Platform\Security\SecurityPolicyEnforcer;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;
use Spatie\Permission\Models\Role;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        if (! AuthSettings::isRegistrationEnabled()) {
            abort(404);
        }

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'username' => ['nullable', 'string', 'max:50', 'regex:/^[a-zA-Z0-9_.-]+$/', 'unique:users'],
            'password' => $this->passwordRules(),
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : [],
        ])->validate();

        $baseUsername = ! empty($input['username'])
            ? (string) $input['username']
            : Str::lower(preg_replace('/[^a-zA-Z0-9_]/', '', explode('@', (string) $input['email'])[0]) ?: 'user');

        $username = ! empty($input['username'])
            ? $baseUsername
            : $baseUsername.'_'.random_int(1000, 9999);

        $hashedPassword = Hash::make((string) $input['password']);
        $attributes = [
            'name' => (string) $input['name'],
            'username' => $username,
            'email' => Str::lower((string) $input['email']),
            'password' => $hashedPassword,
            'status_account' => 1,
            'must_change_password' => false,
        ];
        if (Schema::hasColumn('users', 'password_changed_at')) {
            $attributes['password_changed_at'] = now();
        }

        $user = User::create($attributes);

        app(SecurityPolicyEnforcer::class)->recordPasswordHistory($user, $hashedPassword);

        if (method_exists($user, 'syncRoles')) {
            $defaultRoleName = AuthSettings::defaultRegistrationRole();
            if (strtoupper($defaultRoleName) === 'SUPER-ADMIN') {
                $defaultRoleName = 'USER';
            }
            $role = Role::firstOrCreate(
                ['name' => $defaultRoleName, 'guard_name' => 'web'],
                ['level' => config("platform.role_scale.{$defaultRoleName}", 10)]
            );
            $user->syncRoles([$role->name]);
        }

        if (AuthSettings::isEmailVerificationRequired() && ! ($user instanceof MustVerifyEmail)) {
            $user->sendEmailVerificationNotification();
        }

        return $user;
    }
}
