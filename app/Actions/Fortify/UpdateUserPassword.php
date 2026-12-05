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
use Laravel\Fortify\Contracts\UpdatesUserPasswords;

class UpdateUserPassword implements UpdatesUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and update the user's password.
     *
     * @param  array<string, string>  $input
     */
    public function update(User $user, array $input): void
    {
        Validator::make($input, [
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => $this->passwordRules(),
        ], [
            'current_password.current_password' => __('The provided password does not match your current password.'),
        ])->validateWithBag('updatePassword');

        $enforcer = app(SecurityPolicyEnforcer::class);
        if ($enforcer->isPasswordInHistory($user, (string) $input['password'])) {
            throw ValidationException::withMessages([
                'password' => ['Kata sandi baru tidak boleh sama dengan riwayat kata sandi sebelumnya.'],
            ])->errorBag('updatePassword');
        }

        $previousHash = (string) $user->password;
        $hashed = Hash::make($input['password']);
        $updates = [
            'password' => $hashed,
            'must_change_password' => false,
        ];
        if (Schema::hasColumn('users', 'password_changed_at')) {
            $updates['password_changed_at'] = now();
        }
        $user->forceFill($updates)->save();

        $enforcer->recordPasswordHistory($user, $hashed, $previousHash);

        $currentSessionId = request()->hasSession() ? request()->session()->getId() : null;
        app(AuthSessionInvalidator::class)->invalidateOnCredentialChange($user, $currentSessionId);
    }
}
