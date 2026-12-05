<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class PagePolicy
{
    public function access(User $user, ?string $pageKey = null): Response
    {
        if (! $pageKey) {
            return Response::deny('Ditolak: pageKey belum diberikan.');
        }

        $rules = config("page-access.{$pageKey}");

        if (! is_array($rules)) {
            return Response::deny('Ditolak: Halaman tidak dikenali atau belum dikonfigurasi.');
        }

        $roles = $rules['roles'] ?? [];
        if (! is_array($roles) || empty($roles)) {
            return Response::deny('Ditolak: Konfigurasi akses halaman tidak valid.');
        }

        return $user->hasAnyRole($roles)
            ? Response::allow()
            : Response::deny($rules['message'] ?? 'Ditolak: Anda tidak memiliki akses ke halaman ini.');
    }
}
