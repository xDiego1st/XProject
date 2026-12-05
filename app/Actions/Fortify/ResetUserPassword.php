<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Models\User;
use App\Platform\Auth\AuthSessionInvalidator;
use App\Platform\Security\SecurityPolicyEnforcer;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and reset the user's forgotten password.
     *
     * @param  array<string, string>  $input
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        $enforcer = app(SecurityPolicyEnforcer::class);
        if ($enforcer->isPasswordInHistory($user, (string) $input['password'])) {
            throw ValidationException::withMessages([
                'password' => ['Kata sandi baru tidak boleh sama dengan riwayat kata sandi sebelumnya.'],
            ]);
        }

        $hashed = Hash::make($input['password']);
        $updates = [
            'password' => $hashed,
            'must_change_password' => false,
        ];
        if (Schema::hasColumn('users', 'password_changed_at')) {
            $updates['password_changed_at'] = now();
        }
        $user->forceFill($updates)->save();

        $enforcer->recordPasswordHistory($user, $hashed);

        app(AuthSessionInvalidator::class)->invalidateAllForUser($user);
    }
}
