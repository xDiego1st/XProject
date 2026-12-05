<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * NFR-SEC-009: 10-minute server-side sudo mode verification for high-risk administrative actions.
 */
final class SudoModeService
{
    public const SESSION_KEY = 'auth.password_confirmed_at';

    public const TTL_MINUTES = 10;

    public function isActive(): bool
    {
        $confirmedAt = session(self::SESSION_KEY);
        if ($confirmedAt === null) {
            return false;
        }

        if ($confirmedAt instanceof \DateTimeInterface) {
            return Carbon::instance($confirmedAt)->gte(now()->subMinutes(self::TTL_MINUTES));
        }

        if (is_numeric($confirmedAt)) {
            return (int) $confirmedAt >= now()->subMinutes(self::TTL_MINUTES)->getTimestamp();
        }

        return false;
    }

    public function confirmWithPassword(User $user, string $password): bool
    {
        if ($password === '' || ! Hash::check($password, (string) $user->password)) {
            return false;
        }

        $this->markConfirmed();

        return true;
    }

    public function confirm(User $user, string $password): bool
    {
        return $this->confirmWithPassword($user, $password);
    }

    public function markConfirmed(): void
    {
        session([self::SESSION_KEY => now()->getTimestamp()]);
    }

    public function requireActive(string $message = 'Konfirmasi password (sudo mode 10 menit) diperlukan untuk tindakan berisiko tinggi ini.'): void
    {
        if (! $this->isActive()) {
            throw new AuthorizationException($message);
        }
    }

    public function ensureActive(string $message = 'Konfirmasi password (sudo mode 10 menit) diperlukan untuk tindakan berisiko tinggi ini.'): void
    {
        $this->requireActive($message);
    }

    public function remainingSeconds(): int
    {
        $confirmedAt = session(self::SESSION_KEY);
        if ($confirmedAt === null) {
            return 0;
        }

        $timestamp = $confirmedAt instanceof \DateTimeInterface
            ? $confirmedAt->getTimestamp()
            : (is_numeric($confirmedAt) ? (int) $confirmedAt : 0);

        $expiresAt = $timestamp + (self::TTL_MINUTES * 60);

        return max(0, $expiresAt - now()->getTimestamp());
    }
}
