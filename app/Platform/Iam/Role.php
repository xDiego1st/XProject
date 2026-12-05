<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Models\Iam\IamRoleMetadata;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    protected $table = 'roles';

    public function getMorphClass(): string
    {
        return \App\Models\Role::class;
    }

    public function metadata(): HasOne
    {
        return $this->hasOne(IamRoleMetadata::class, 'role_id', 'id');
    }

    public static function getDefaultLevel(?string $name): int
    {
        $scale = config('platform.role_scale', [
            'SUPER-ADMIN' => 100,
            'ADMIN' => 80,
            'MANAGER' => 50,
            'USER' => 10,
        ]);

        return match (strtoupper((string) $name)) {
            'SUPER-ADMIN' => (int) ($scale['SUPER-ADMIN'] ?? 100),
            'ADMINISTRATOR', 'ADMIN' => (int) ($scale['ADMIN'] ?? 80),
            'MANAGER' => (int) ($scale['MANAGER'] ?? 50),
            default => (int) ($scale['USER'] ?? 10),
        };
    }

    public function getLevelAttribute(mixed $value): int
    {
        return ! empty($value) ? (int) $value : static::getDefaultLevel($this->name);
    }
}
