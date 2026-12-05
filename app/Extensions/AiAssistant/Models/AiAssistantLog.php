<?php

declare(strict_types=1);

namespace App\Extensions\AiAssistant\Models;

use App\Models\User;
use App\Policies\AiAssistantPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UsePolicy(AiAssistantPolicy::class)]
class AiAssistantLog extends Model
{
    use MassPrunable;

    protected $table = 'ai_assistant_logs';

    protected $fillable = [
        'user_id',
        'task_type',
        'provider',
        'redacted_prompt',
        'redactions_applied',
        'estimated_tokens',
        'status',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'redactions_applied' => 'integer',
            'estimated_tokens' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<=', now()->subDays(90));
    }
}
