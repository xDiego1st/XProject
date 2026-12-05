<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\ApiResponder;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    use ApiResponder;

    /**
     * GET /account/roles
     * Mengembalikan daftar role dari tabel roles (Spatie).
     */
    public function listRoles(Request $request)
    {
        $this->authorize('viewAny', [User::class, 'ALL']);

        $actor = $request->user();
        $query = Role::query()->where('guard_name', 'web');

        if (! $actor->hasRole('SUPER-ADMIN')) {
            $query->where('name', '!=', 'SUPER-ADMIN')
                ->where('level', '<', $actor->highestRoleLevel());
        }

        $roles = $query
            ->orderByDesc('level')
            ->orderBy('name')
            ->pluck('name')
            ->values();

        return $this->ok(
            $request,
            $roles,
            'Daftar role berhasil diambil.'
        );
    }

    /**
     * GET /account/users/role/{role}
     * List user berdasarkan role (Spatie).
     */
    public function usersByRole(Request $request, $role)
    {
        $this->authorize('viewAny', [User::class, (string) $role]);

        $perPage = max(1, min((int) $request->get('per_page', 20), 100));
        $search = trim((string) $request->get('q', ''));
        $includeDeleted = $request->boolean('include_deleted', false);

        $roleExists = Role::query()
            ->where('name', $role)
            ->where('guard_name', 'web')
            ->exists();

        if (! $roleExists) {
            return $this->fail($request, 'Role tidak valid atau tidak terdaftar.', [], 400);
        }

        $query = User::query()
            ->with('roles')
            ->forActor($request->user())
            ->whereHas('roles', fn ($r) => $r->where('name', $role));

        if ($includeDeleted) {
            $query->withTrashed();
        }

        if ($search !== '') {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $likeOp): void {
                $q->where('username', $likeOp, "%{$search}%")
                    ->orWhere('name', $likeOp, "%{$search}%")
                    ->orWhere('email', $likeOp, "%{$search}%");
            });
        }

        $paginator = $query->orderByDesc('created_at')->paginate($perPage);

        $rows = UserResource::collection($paginator)->toArray($request);

        return $this->okPaginated(
            $request,
            $paginator,
            $rows,
            "Daftar user role {$role} berhasil diambil."
        );
    }
}
