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
        $this->authorize('viewAny', User::class);

        $roles = Role::query()
            ->where('guard_name', 'web')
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
     * GET /account/roles/{role}/users
     * List user berdasarkan role (Spatie).
     *
     * Query params:
     * - per_page (default 20)
     * - q (search)
     * - kelurahan, kecamatan, rt, rw (opsional)
     * - include_deleted (opsional)
     */
    public function usersByRole(Request $request, $role)
    {
        $this->authorize('viewAny', User::class);

        $perPage = (int) $request->get('per_page', 20);
        $search = $request->get('q');
        $includeDeleted = $request->boolean('include_deleted', false);

        $kelurahan = $request->get('kelurahan');
        $kecamatan = $request->get('kecamatan');
        $rt = $request->get('rt');
        $rw = $request->get('rw');

        // Validasi role harus ada di tabel roles (Spatie)
        $roleExists = Role::query()
            ->where('name', $role)
            ->where('guard_name', 'web')
            ->exists();

        if (! $roleExists) {
            return $this->fail($request, 'Role tidak valid atau tidak terdaftar.', [], 400);
        }

        $query = User::query()
            ->with('roles')
            ->forActor($request->user()) // scope wilayah sesuai actor
            ->whereHas('roles', fn ($r) => $r->where('name', $role));

        if ($includeDeleted) {
            $query->withTrashed();
        }

        // Filter lokasi
        if ($kelurahan) {
            $query->where('kelurahan', $kelurahan);
        }
        if ($kecamatan) {
            $query->where('kecamatan', $kecamatan);
        }
        if ($rt) {
            $query->where('rt', $rt);
        }
        if ($rw) {
            $query->where('rw', $rw);
        }

        // Search
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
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
