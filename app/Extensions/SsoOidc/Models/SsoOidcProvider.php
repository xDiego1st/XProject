<?php

declare(strict_types=1);

namespace App\Extensions\SsoOidc\Models;

use App\Platform\Audit\AuditableModel;
use App\Policies\SsoOidcPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UsePolicy(SsoOidcPolicy::class)]
class SsoOidcProvider extends Model
{
    use AuditableModel;
    use SoftDeletes;

    protected $table = 'sso_oidc_providers';

    protected $fillable = [
        'slug',
        'name',
        'issuer_url',
        'authorization_endpoint',
        'token_endpoint',
        'userinfo_endpoint',
        'client_id',
        'client_secret',
        'scopes',
        'group_claim',
        'role_mapping',
        'auto_provision_users',
        'is_active',
        'created_by',
    ];

    protected $hidden = [
        'client_secret',
    ];

    protected function casts(): array
    {
        return [
            'client_secret' => 'encrypted',
            'role_mapping' => 'array',
            'auto_provision_users' => 'boolean',
            'is_active' => 'boolean',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getAuditRedactFields(): array
    {
        return ['client_secret'];
    }

    public function identities(): HasMany
    {
        return $this->hasMany(SsoOidcIdentity::class, 'provider_id');
    }
}
