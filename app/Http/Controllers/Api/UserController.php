<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Platform\Auth\AuthSessionInvalidator;
use App\Platform\Security\SecurityPolicyEnforcer;
use App\Policies\UserPolicy;
use App\Traits\ApiResponder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    use ApiResponder;

    /**
     * GET /account/users
     * List user + filter + pagination (scoped sesuai actor via forActor()).
     */
    public function index(Request $request)
    {
        $roleName = $request->get('role');
        $this->authorize('viewAny', [User::class, is_string($roleName) && $roleName !== '' ? $roleName : 'ALL']);

        $auth = $request->user();
        $search = trim((string) $request->get('search', ''));
        $status = $request->get('status_account');
        $perPage = max(1, min((int) $request->get('per_page', 15), 100));
        $includeDeleted = $request->boolean('include_deleted', false);

        $query = User::query()
            ->with('roles')
            ->forActor($auth);

        if ($includeDeleted) {
            $query->withTrashed();
        }

        if ($search !== '') {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $likeOp): void {
                $q->where('name', $likeOp, "%{$search}%")
                    ->orWhere('username', $likeOp, "%{$search}%")
                    ->orWhere('email', $likeOp, "%{$search}%")
                    ->orWhere('phone_e164', $likeOp, "%{$search}%");
            });
        }

        if (is_string($roleName) && $roleName !== '') {
            $query->whereHas('roles', fn ($r) => $r->where('name', $roleName));
        }

        if ($status !== null && $status !== '') {
            $query->where('status_account', (int) filter_var($status, FILTER_VALIDATE_BOOLEAN));
        }

        $users = $query->orderByDesc('created_at')->paginate($perPage);

        $rows = UserResource::collection($users)->toArray($request);

        return $this->okPaginated(
            $request,
            $users,
            $rows,
            'Daftar user berhasil diambil.'
        );
    }

    /**
     * GET /account/users/{id}
     * Detail user berdasarkan id.
     */
    public function show(Request $request, $id)
    {
        $user = User::with('roles')->find($id);

        if (! $user) {
            return $this->fail($request, 'User tidak ditemukan.', [], 404);
        }

        $this->authorize('view', $user);

        return $this->ok(
            $request,
            new UserResource($user),
            'Detail user berhasil diambil.'
        );
    }

    /**
     * POST /account/users
     * Create user baru + assign role via Spatie.
     */
    public function store(Request $request)
    {
        $this->authorize('create', User::class);

        $enforcer = app(SecurityPolicyEnforcer::class);

        $validator = Validator::make(
            $request->all(),
            [
                'name' => ['required', 'string', 'max:255'],
                'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => $enforcer->passwordValidationRules(false),
                'role_name' => ['required', 'string'],
                'status_account' => ['nullable', 'boolean'],
                'phone_e164' => ['nullable', 'string', 'max:24', 'regex:/^\+?[1-9][0-9]{7,15}$/'],
                'alamat' => ['nullable', 'string', 'max:500'],
                'keterangan_alamat' => ['nullable', 'string', 'max:500'],
            ],
            [
                'phone_e164.regex' => 'Format nomor telepon E.164 tidak valid.',
            ]
        );

        if ($validator->fails()) {
            return $this->failValidation($request, $validator->errors()->toArray());
        }

        $data = $validator->validated();

        $roleName = (string) $data['role_name'];
        $role = Role::query()
            ->where('name', $roleName)
            ->where('guard_name', 'web')
            ->first();

        if (! $role) {
            return $this->failValidation($request, [
                'role_name' => ['Role tidak valid atau tidak terdaftar.'],
            ]);
        }

        $ok = app(UserPolicy::class)->createWithPayload($request->user(), $data);
        abort_unless($ok->allowed(), 403, $ok->message() ?: 'Akses ditolak.');

        unset($data['role_name']);

        $data['password'] = Hash::make((string) $data['password']);
        $data['status_account'] = array_key_exists('status_account', $data) ? (int) (bool) $data['status_account'] : 1;
        if (Schema::hasColumn('users', 'created_by')) {
            $data['created_by'] = $request->user()->username ?? (string) $request->user()->id;
        }

        if (Schema::hasColumn('users', 'password_changed_at')) {
            $data['password_changed_at'] = now();
        }

        $user = User::create($data);
        $user->syncRoles($role->name);

        return $this->ok(
            $request,
            new UserResource($user->fresh()->load('roles')),
            'Akun user berhasil dibuat.',
            201
        );
    }

    /**
     * POST /account/users/{id}
     * Update data user (tanpa ubah password).
     */
    public function update(Request $request, $id)
    {
        $user = User::with('roles')->find($id);

        if (! $user) {
            return $this->fail($request, 'User tidak ditemukan.', [], 404);
        }

        $this->authorize('update', $user);

        $validator = Validator::make(
            $request->all(),
            [
                'name' => ['sometimes', 'string', 'max:255'],
                'username' => [
                    'sometimes',
                    'string',
                    'max:50',
                    'alpha_dash',
                    Rule::unique('users', 'username')->ignore($user->id),
                ],
                'email' => [
                    'sometimes',
                    'email',
                    'max:255',
                    Rule::unique('users', 'email')->ignore($user->id),
                ],
                'status_account' => ['sometimes', 'boolean'],
                'phone_e164' => ['nullable', 'string', 'max:24', 'regex:/^\+?[1-9][0-9]{7,15}$/'],
                'alamat' => ['nullable', 'string', 'max:500'],
                'keterangan_alamat' => ['nullable', 'string', 'max:500'],
            ],
            [
                'phone_e164.regex' => 'Format nomor telepon E.164 tidak valid.',
            ]
        );

        if ($validator->fails()) {
            return $this->failValidation($request, $validator->errors()->toArray());
        }

        $data = $validator->validated();
        unset($data['password']);

        if (array_key_exists('status_account', $data)) {
            $data['status_account'] = (int) (bool) $data['status_account'];
        }
        if (Schema::hasColumn('users', 'updated_by')) {
            $data['updated_by'] = $request->user()->username ?? (string) $request->user()->id;
        }

        $wasActive = (int) ($user->status_account ?? 1) === 1;
        $user->update($data);

        if ($wasActive && (int) ($user->status_account ?? 1) === 0) {
            app(AuthSessionInvalidator::class)->invalidateAllForUser($user);
        }

        return $this->ok(
            $request,
            new UserResource($user->fresh()->load('roles')),
            'Data user berhasil diperbarui.'
        );
    }

    /**
     * POST /account/users/{id}/change-role
     * Ability khusus: changeRole (policy) + syncRoles
     */
    public function changeRole(Request $request, $id)
    {
        $user = User::with('roles')->find($id);

        if (! $user) {
            return $this->fail($request, 'User tidak ditemukan.', [], 404);
        }

        $validator = Validator::make($request->all(), [
            'role_name' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return $this->failValidation($request, $validator->errors()->toArray());
        }

        $newRole = (string) $validator->validated()['role_name'];

        $role = Role::query()
            ->where('name', $newRole)
            ->where('guard_name', 'web')
            ->first();

        if (! $role) {
            return $this->failValidation($request, [
                'role_name' => ['Role tidak valid atau tidak terdaftar.'],
            ]);
        }

        $this->authorize('changeRole', [$user, $newRole]);

        $user->syncRoles($newRole);

        return $this->ok(
            $request,
            new UserResource($user->fresh()->load('roles')),
            'Role user berhasil diubah.'
        );
    }

    /**
     * POST /account/users/delete
     * Batch soft delete user.
     */
    public function destroy(Request $request)
    {
        $auth = $request->user();
        if (! $auth) {
            return $this->fail($request, 'Unauthorized.', [], 401);
        }

        $validator = Validator::make(
            $request->all(),
            [
                'ids' => ['required', 'array', 'min:1', 'max:100'],
                'ids.*' => ['integer'],
            ],
            [
                'ids.required' => 'Field ids wajib dikirim.',
                'ids.array' => 'Field ids harus berupa array.',
                'ids.min' => 'Minimal 1 id dikirim.',
                'ids.max' => 'Maksimal 100 id per permintaan.',
            ]
        );

        if ($validator->fails()) {
            return $this->failValidation($request, $validator->errors()->toArray());
        }

        $ids = array_values(array_unique($validator->validated()['ids']));

        $successCount = 0;
        $notFoundCount = 0;
        $deniedCount = 0;
        $items = [];

        foreach ($ids as $id) {
            $user = User::withTrashed()->with('roles')->find($id);

            if (! $user) {
                $notFoundCount++;
                $items[] = [
                    'id' => $id,
                    'status' => false,
                    'message' => "Data dengan ID {$id} tidak ditemukan.",
                    'data' => null,
                ];

                continue;
            }

            try {
                $this->authorize('delete', $user);
            } catch (\Throwable) {
                $deniedCount++;
                $items[] = [
                    'id' => $user->id,
                    'status' => false,
                    'message' => 'Anda tidak diizinkan menghapus user ini.',
                    'data' => null,
                ];

                continue;
            }

            if ($user->trashed()) {
                $deniedCount++;
                $items[] = [
                    'id' => $user->id,
                    'status' => false,
                    'message' => "Data dengan ID {$user->id} sudah dalam status terhapus.",
                    'data' => null,
                ];

                continue;
            }

            $user->deleted_by = $auth->username ?? (string) $auth->id;
            $user->save();
            $user->delete();
            app(AuthSessionInvalidator::class)->invalidateAllForUser($user);

            $successCount++;
            $items[] = [
                'id' => $user->id,
                'status' => true,
                'message' => "Berhasil melakukan penghapusan data terhadap user {$user->username} ({$user->email}).",
                'data' => (new UserResource($user))->toArray($request),
            ];
        }

        $summaryMessage = sprintf(
            'Proses Penghapus Data Berhasil Dijalankan. Berhasil: %d, Tidak ditemukan: %d, Ditolak: %d.',
            $successCount,
            $notFoundCount,
            $deniedCount
        );

        return $this->ok($request, ['items' => $items], $summaryMessage);
    }

    /**
     * POST /account/users/restore
     * Batch restore user soft-deleted.
     */
    public function restore(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'ids' => ['required', 'array', 'min:1', 'max:100'],
                'ids.*' => ['integer'],
            ],
            [
                'ids.required' => 'Field ids wajib dikirim.',
                'ids.array' => 'Field ids harus berupa array.',
                'ids.min' => 'Minimal 1 id dikirim.',
                'ids.max' => 'Maksimal 100 id per permintaan.',
            ]
        );

        if ($validator->fails()) {
            return $this->failValidation($request, $validator->errors()->toArray());
        }

        $ids = array_values(array_unique($validator->validated()['ids']));

        $successCount = 0;
        $notFoundCount = 0;
        $deniedCount = 0;
        $items = [];

        foreach ($ids as $id) {
            $user = User::withTrashed()->with('roles')->find($id);

            if (! $user) {
                $notFoundCount++;
                $items[] = [
                    'id' => $id,
                    'status' => false,
                    'message' => "Data dengan ID {$id} tidak ditemukan.",
                    'data' => null,
                ];

                continue;
            }

            try {
                $this->authorize('restore', $user);
            } catch (\Throwable) {
                $deniedCount++;
                $items[] = [
                    'id' => $user->id,
                    'status' => false,
                    'message' => 'Anda tidak diizinkan merestore user ini.',
                    'data' => null,
                ];

                continue;
            }

            if (! $user->trashed()) {
                $deniedCount++;
                $items[] = [
                    'id' => $user->id,
                    'status' => false,
                    'message' => "Data dengan ID {$user->id} belum dihapus, sehingga tidak dapat direstore.",
                    'data' => null,
                ];

                continue;
            }

            $user->restore();

            $successCount++;
            $items[] = [
                'id' => $user->id,
                'status' => true,
                'message' => "Berhasil melakukan pemulihan data terhadap user {$user->username} ({$user->email}).",
                'data' => (new UserResource($user))->toArray($request),
            ];
        }

        $summaryMessage = sprintf(
            'Proses Pemulihan Data Berhasil Dijalankan. Berhasil: %d, Tidak ditemukan: %d, Ditolak: %d.',
            $successCount,
            $notFoundCount,
            $deniedCount
        );

        return $this->ok($request, ['items' => $items], $summaryMessage);
    }

    /**
     * POST /account/users/force-delete
     * Batch force delete user (hapus permanen).
     */
    public function forceDelete(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'ids' => ['required', 'array', 'min:1', 'max:100'],
                'ids.*' => ['integer'],
            ],
            [
                'ids.required' => 'Field ids wajib dikirim.',
                'ids.array' => 'Field ids harus berupa array.',
                'ids.min' => 'Minimal 1 id dikirim.',
                'ids.max' => 'Maksimal 100 id per permintaan.',
            ]
        );

        if ($validator->fails()) {
            return $this->failValidation($request, $validator->errors()->toArray());
        }

        $ids = array_values(array_unique($validator->validated()['ids']));

        $successCount = 0;
        $notFoundCount = 0;
        $deniedCount = 0;
        $items = [];

        foreach ($ids as $id) {
            $user = User::withTrashed()->with('roles')->find($id);

            if (! $user) {
                $notFoundCount++;
                $items[] = [
                    'id' => $id,
                    'status' => false,
                    'message' => "Data dengan ID {$id} tidak ditemukan.",
                    'data' => null,
                ];

                continue;
            }

            try {
                $this->authorize('forceDelete', $user);
            } catch (\Throwable) {
                $deniedCount++;
                $items[] = [
                    'id' => $user->id,
                    'status' => false,
                    'message' => 'Anda tidak diizinkan menghapus permanen user ini.',
                    'data' => null,
                ];

                continue;
            }

            $snapshot = clone $user;
            app(AuthSessionInvalidator::class)->invalidateAllForUser($user);
            $user->forceDelete();

            $successCount++;
            $items[] = [
                'id' => $snapshot->id,
                'status' => true,
                'message' => "Berhasil melakukan penghapusan permanen data terhadap user {$snapshot->username} ({$snapshot->email}).",
                'data' => (new UserResource($snapshot))->toArray($request),
            ];
        }

        $summaryMessage = sprintf(
            'Proses Penghapus Data Permanen Berhasil Dijalankan. Berhasil: %d, Tidak ditemukan: %d, Ditolak: %d.',
            $successCount,
            $notFoundCount,
            $deniedCount
        );

        return $this->ok($request, ['items' => $items], $summaryMessage);
    }

    /**
     * POST /account/users/{id}/toggle-status
     * Toggle status_account dan cabut sesi saat akun dinonaktifkan.
     */
    public function toggleStatus(Request $request, $id)
    {
        $user = User::with('roles')->find($id);

        if (! $user) {
            return $this->fail($request, 'User tidak ditemukan.', [], 404);
        }

        $this->authorize('toggleStatus', $user);

        $newStatus = ((int) ($user->status_account ?? 1) === 1) ? 0 : 1;
        $user->status_account = $newStatus;
        if (Schema::hasColumn('users', 'updated_by')) {
            $user->updated_by = $request->user()->username ?? (string) $request->user()->id;
        }
        $user->save();

        if ($newStatus === 0) {
            app(AuthSessionInvalidator::class)->invalidateAllForUser($user);
        }

        return $this->ok(
            $request,
            new UserResource($user->fresh()->load('roles')),
            'Status akun user berhasil diubah.'
        );
    }

    /**
     * POST /account/users/{id}/change-password
     * Ubah password user sesuai SecurityPolicyEnforcer & cabut sesi aktif.
     */
    public function changePassword(Request $request, $id)
    {
        $user = User::with('roles')->find($id);

        if (! $user) {
            return $this->fail($request, 'User tidak ditemukan.', [], 404);
        }

        $this->authorize('changePassword', $user);

        $enforcer = app(SecurityPolicyEnforcer::class);

        $validator = Validator::make(
            $request->all(),
            [
                'password' => $enforcer->passwordValidationRules(true),
                'password_confirmation' => ['required', 'string'],
            ]
        );

        if ($validator->fails()) {
            return $this->failValidation($request, $validator->errors()->toArray());
        }

        $plainPassword = (string) $request->input('password');
        if (method_exists($enforcer, 'isPasswordInHistory') && $enforcer->isPasswordInHistory($user, $plainPassword)) {
            return $this->failValidation($request, [
                'password' => ['Password baru tidak boleh sama dengan riwayat password sebelumnya.'],
            ]);
        }

        $hashed = Hash::make($plainPassword);
        $updates = [
            'password' => $hashed,
            'must_change_password' => false,
        ];
        if (Schema::hasColumn('users', 'updated_by')) {
            $updates['updated_by'] = $request->user()->username ?? (string) $request->user()->id;
        }
        if (Schema::hasColumn('users', 'password_changed_at')) {
            $updates['password_changed_at'] = now();
        }
        $user->forceFill($updates)->save();

        if (method_exists($enforcer, 'recordPasswordHistory')) {
            $enforcer->recordPasswordHistory($user, $hashed);
        }

        app(AuthSessionInvalidator::class)->invalidateAllForUser($user);

        return $this->ok(
            $request,
            new UserResource($user->fresh()->load('roles')),
            'Password user berhasil diubah.'
        );
    }
}
