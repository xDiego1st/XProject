<?php

declare(strict_types=1);

namespace App\Platform\Auth\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PasswordResetOtp extends Model
{
    use MassPrunable;

    protected $table = 'password_reset_otps';

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        $days = max(1, (int) config('platform.pruning.password_reset_otps_days', 7));
        $cutoff = now()->subDays($days);

        return static::where(static function (Builder $query) use ($cutoff): void {
            $query->where('expires_at', '<=', $cutoff)
                ->orWhere('consumed_at', '<=', $cutoff);
        });
    }

    protected $fillable = [
        'challenge_id',
        'user_id',
        'purpose',
        'channel',
        'otp_hash',
        'destination_masked',
        'attempts',
        'max_attempts',
        'resend_count',
        'expires_at',
        'verified_at',
        'reset_token_hash',
        'reset_token_expires_at',
        'consumed_at',
        'ip_address',
    ];

    protected $hidden = [
        'otp_hash',
        'reset_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'max_attempts' => 'integer',
            'resend_count' => 'integer',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'reset_token_expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isPast();
    }

    public function isConsumed(): bool
    {
        return $this->consumed_at !== null;
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function hasExceededAttempts(): bool
    {
        return $this->attempts >= $this->max_attempts;
    }

    public function isResetTokenValid(): bool
    {
        return $this->isVerified()
            && ! $this->isConsumed()
            && ! empty($this->reset_token_hash)
            && $this->reset_token_expires_at !== null
            && $this->reset_token_expires_at->isFuture();
    }

    public function remainingCooldownSeconds(int $cooldownSeconds = 60): int
    {
        $reference = $this->updated_at ?? $this->created_at;
        if ($reference === null) {
            return 0;
        }

        $nextAllowedAt = $reference->copy()->addSeconds(max(1, $cooldownSeconds));
        if ($nextAllowedAt->isPast()) {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds($nextAllowedAt, false));
    }
}
