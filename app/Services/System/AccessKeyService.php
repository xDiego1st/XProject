<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Models\User;
use App\Policies\PersonalAccessTokenPolicy;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

class AccessKeyService
{
    /**
     * Scoped Sanctum abilities allowlist.
     *
     * @var array<string, string>
     */
    public const SCOPED_ABILITIES = [
        'read' => 'Read (General API Read)',
        'write' => 'Write (General API Write)',
        'profile:read' => 'Profile: Read',
        'profile:update' => 'Profile: Update',
        'forms:read' => 'Forms: Read',
        'forms:submit' => 'Forms: Submit',
        'notifications:read' => 'Notifications: Read',
        'letters:generate' => 'Document Numbering: Generate',
        'signatures:read' => 'Digital Signatures: Read',
    ];

    /**
     * Return available abilities for the given user (wildcard '*' restricted to SUPER-ADMIN only).
     *
     * @return array<string, string>
     */
    public function availableAbilities(?User $actor = null): array
    {
        $abilities = self::SCOPED_ABILITIES;

        if ($actor && $this->isSuperAdmin($actor)) {
            $abilities['*'] = 'Full Wildcard Access (* — SUPER-ADMIN Only)';
        }

        return $abilities;
    }

    /**
     * Validate and normalize Sanctum abilities against allowlist.
     *
     * @param  array<int, string>  $abilities
     * @return array<int, string>
     *
     * @throws ValidationException
     */
    public function validateAbilities(User $actor, array $abilities): array
    {
        $normalized = array_values(array_unique(array_filter(
            array_map(static fn (mixed $ability): string => trim((string) $ability), $abilities),
            static fn (string $ability): bool => $ability !== ''
        )));

        if ($normalized === []) {
            throw ValidationException::withMessages([
                'newTokenAbilities' => 'Pilih minimal satu ability/scope untuk API token.',
            ]);
        }

        if (in_array('*', $normalized, true) && ! $this->isSuperAdmin($actor)) {
            throw ValidationException::withMessages([
                'newTokenAbilities' => 'Ability wildcard (*) hanya diizinkan untuk SUPER-ADMIN.',
            ]);
        }

        $allowedKeys = array_keys($this->availableAbilities($actor));
        $invalid = array_values(array_diff($normalized, $allowedKeys));
        if ($invalid !== []) {
            throw ValidationException::withMessages([
                'newTokenAbilities' => 'Ability tidak valid: '.implode(', ', $invalid),
            ]);
        }

        return $normalized;
    }

    /**
     * Generate a new scoped access key for a user.
     *
     * @param  array<int, string>  $abilities
     */
    public function generateToken(
        User $user,
        string $name,
        array $abilities = ['read'],
        CarbonInterface|string|null $expiresAt = null,
        ?User $actor = null
    ): NewAccessToken {
        $actingUser = $actor ?? $user;
        $this->ensurePolicyRegistered();

        $validatedAbilities = $this->validateAbilities($actingUser, $abilities);
        $resolvedExpiresAt = $this->resolveExpiration($expiresAt);

        return $user->createToken(trim($name), $validatedAbilities, $resolvedExpiresAt);
    }

    /**
     * Update an existing token's name, scoped abilities, or expiration with policy authorization.
     *
     * @param  array<int, string>  $abilities
     */
    public function updateToken(
        int|string $tokenId,
        User $actor,
        string $name,
        array $abilities,
        CarbonInterface|string|null $expiresAt = null
    ): PersonalAccessToken {
        $this->ensurePolicyRegistered();

        $token = PersonalAccessToken::findOrFail($tokenId);
        Gate::forUser($actor)->authorize('update', $token);

        $validatedAbilities = $this->validateAbilities($actor, $abilities);
        $resolvedExpiresAt = $this->resolveExpiration($expiresAt);

        $token->forceFill([
            'name' => trim($name),
            'abilities' => $validatedAbilities,
            'expires_at' => $resolvedExpiresAt,
        ])->save();

        return $token->fresh() ?? $token;
    }

    /**
     * Revoke a specific token by ID after enforcing ownership/admin authorization.
     *
     * @throws AuthorizationException
     */
    public function revokeToken(int|string $tokenId, ?User $actor = null): bool
    {
        $this->ensurePolicyRegistered();

        $actingUser = $actor ?? auth()->user();
        if (! $actingUser instanceof User) {
            throw new AuthorizationException('Unauthenticated.');
        }

        $token = PersonalAccessToken::find($tokenId);
        if (! $token) {
            return false;
        }

        Gate::forUser($actingUser)->authorize('delete', $token);

        $token->delete();

        return true;
    }

    protected function resolveExpiration(CarbonInterface|string|null $expiresAt): ?Carbon
    {
        if ($expiresAt === null || $expiresAt === '') {
            return null;
        }

        $parsed = $expiresAt instanceof CarbonInterface
            ? Carbon::instance($expiresAt)
            : Carbon::parse($expiresAt);

        if ($parsed->isPast()) {
            throw ValidationException::withMessages([
                'newTokenExpiresAt' => 'Tanggal kedaluwarsa token harus di masa mendatang.',
            ]);
        }

        return $parsed;
    }

    protected function isSuperAdmin(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100);
    }

    protected function ensurePolicyRegistered(): void
    {
        if (Gate::getPolicyFor(PersonalAccessToken::class) === null) {
            Gate::policy(PersonalAccessToken::class, PersonalAccessTokenPolicy::class);
        }
    }
}
