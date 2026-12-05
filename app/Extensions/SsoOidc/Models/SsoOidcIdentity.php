<?php

declare(strict_types=1);

namespace App\Extensions\SsoOidc\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SsoOidcIdentity extends Model
{
    protected $table = 'sso_oidc_identities';

    protected $fillable = [
        'provider_id',
        'user_id',
        'subject',
        'email',
        'last_login_at',
    ];

    protected function casts(): array
    {
        return [
            'provider_id' => 'integer',
            'user_id' => 'integer',
            'last_login_at' => 'datetime',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(SsoOidcProvider::class, 'provider_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
