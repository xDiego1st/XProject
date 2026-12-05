<?php

declare(strict_types=1);

namespace App\Platform\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AuthSessionInvalidator
{
    public function invalidateOtherSessions(User $user, ?string $currentSessionId = null): void
    {
        try {
            if (! Schema::hasTable('sessions')) {
                return;
            }

            $query = DB::table('sessions')->where('user_id', $user->id);

            if ($currentSessionId !== null && $currentSessionId !== '') {
                $query->where('id', '!=', $currentSessionId);
            }

            $query->delete();
        } catch (\Throwable) {
            // Do not fail credential updates if session table cleanup cannot run
        }
    }

    public function revokeAllTokens(User $user, ?int $exceptTokenId = null): void
    {
        try {
            if (! Schema::hasTable('personal_access_tokens')) {
                return;
            }

            $query = $user->tokens();

            if ($exceptTokenId !== null) {
                $query->where('id', '!=', $exceptTokenId);
            }

            $query->delete();
        } catch (\Throwable) {
            // Ignore when token table is absent
        }
    }

    public function rotateRememberToken(User $user): void
    {
        $user->forceFill([
            'remember_token' => Str::random(60),
        ])->save();
    }

    public function invalidateOnCredentialChange(
        User $user,
        ?string $currentSessionId = null,
        ?int $exceptTokenId = null
    ): void {
        $this->rotateRememberToken($user);
        $this->invalidateOtherSessions($user, $currentSessionId);
        $this->revokeAllTokens($user, $exceptTokenId);
    }

    public function invalidateAllForUser(User $user): void
    {
        $user->forceFill([
            'remember_token' => null,
        ])->save();

        $this->invalidateOtherSessions($user, null);
        $this->revokeAllTokens($user, null);
    }
}
