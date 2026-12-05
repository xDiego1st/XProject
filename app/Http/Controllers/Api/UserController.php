<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Models\WebSettings;
use App\Policies\UserPolicy;
use App\Traits\ApiResponder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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
        $this->authorize('viewAny', User::class);

        $auth = $request->user();
        $search = $request->get('search');
        $roleName = $request->get('role'); // role spatie name
        $status = $request->get('status_account');
        $perPage = (int) $request->get('per_page', 15);
        $includeDeleted = $request->boolean('include_deleted', false);

        $kelurahan = $request->get('kelurahan');
        $kecamatan = $request->get('kecamatan');
        $rt = $request->get('rt');
        $rw = $request->get('rw');

        $query = User::query()
            ->with('roles')
            ->forActor($auth);

        if ($includeDeleted) {
            $query->withTrashed();
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        // Filter role via Spatie
        if ($roleName) {
            $query->whereHas('roles', fn ($r) => $r->where('name', $roleName));
        }

        if (! is_null($status)) {
            $query->where('status_account', (bool) $status);
        }

        // Filter wilayah (sesuaikan field kamu: string atau *_id)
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
     *
     * Body: gunakan "role_name" (nama role spatie), bukan "role".
     */
    public function store(Request $request)
    {
        $this->authorize('create', User::class);

        $validator = Validator::make(
            $request->all(),
            [
                'name' => ['nullable', 'string', 'max:255'],
                'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],

                'role_name' => ['required', 'string'],

                'status_account' => ['nullable', 'boolean'],

                'nik' => ['nullable', 'string', 'max:50'],
                'nip' => ['nullable', 'string', 'max:50'],
                'jk' => ['nullable', 'in:L,P'],
                'no_wa' => ['nullable', 'string', 'max:20', 'regex:/^62[0-9]{8,13}$/'],
                'pekerjaan' => ['nullable', 'string'],
                'agama' => ['nullable', 'string'],
                'tempat_lahir' => ['nullable', 'string'],
                'tanggal_lahir' => ['nullable', 'date'],

                'alamat' => ['nullable', 'string'],
                'rt' => ['nullable', 'string', 'max:5'],
                'rw' => ['nullable', 'string', 'max:5'],
                'kelurahan' => ['nullable', 'string'],
                'kecamatan' => ['nullable', 'string'],
                'kota' => ['nullable', 'string'],
                'provinsi' => ['nullable', 'string'],
                'negara' => ['nullable', 'string'],
                'kode_pos' => ['nullable', 'string', 'max:10'],
            ],
            [
                'no_wa.regex' => 'Nomor WhatsApp harus diawali 62 dan hanya angka.',
            ]
        );

        if ($validator->fails()) {
            return $this->failValidation($request, $validator->errors()->toArray());
        }

        $data = $validator->validated();

        // Validasi role_name harus ada di tabel roles (guard web)
        $roleName = $data['role_name'];
        $role = Role::query()
            ->where('name', $roleName)
            ->where('guard_name', 'web')
            ->first();

        if (! $role) {
            return $this->failValidation($request, [
                'role_name' => ['Role tidak valid atau tidak terdaftar.'],
            ]);
        }

        // Policy berbasis payload (wajib kamu siapkan)
        $ok = app(UserPolicy::class)->createWithPayload($request->user(), $data);
        abort_unless($ok, 403);

        unset($data['role_name']);

        $data['password'] = Hash::make($data['password']);

        $user = User::create($data);
        $user->syncRoles($roleName);

        return $this->ok(
            $request,
            new UserResource($user->fresh()->load('roles')),
            'Akun user berhasil dibuat.',
            201
        );
    }

    /**
     * POST /account/google-forms/users (contoh endpoint kamu)
     * Auto create akun dari Google Forms. Role selalu USER.
     * Biasanya endpoint ini publik/ber-token, jadi policy bisa berbeda sesuai kebutuhanmu.
     */
    public function googleFormsAutoCreateAccount(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'name' => ['required', 'string', 'max:255'],
                'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],
                'no_wa' => ['required', 'string', 'max:20', 'regex:/^62[0-9]{8,13}$/'],
                'rt' => ['nullable', 'string', 'max:5'],
                'rw' => ['required', 'string', 'max:5'],
                'kelurahan' => ['nullable', 'string'],
                'kecamatan' => ['nullable', 'string'],
            ],
            [
                'no_wa.regex' => 'Nomor WhatsApp harus diawali 62 dan hanya angka.',
            ]
        );

        if ($validator->fails()) {
            return $this->failValidation($request, $validator->errors()->toArray());
        }

        $data = $validator->validated();

        $data['password'] = Hash::make($data['password']);
        $data['status_account'] = true;

        $user = User::create($data);

        // Assign role USER via Spatie
        $user->syncRoles('USER');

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
     * Role diubah via endpoint changeRole() khusus.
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
                'name' => ['nullable', 'string', 'max:255'],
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

                'nik' => ['nullable', 'string', 'max:50'],
                'nip' => ['nullable', 'string', 'max:50'],
                'jk' => ['nullable', 'in:L,P'],
                'no_wa' => ['nullable', 'string', 'max:20', 'regex:/^62[0-9]{8,13}$/'],
                'pekerjaan' => ['nullable', 'string'],
                'agama' => ['nullable', 'string'],
                'tempat_lahir' => ['nullable', 'string'],
                'tanggal_lahir' => ['nullable', 'date'],

                'alamat' => ['nullable', 'string'],
                'rt' => ['nullable', 'string', 'max:5'],
                'rw' => ['nullable', 'string', 'max:5'],
                'kelurahan' => ['nullable', 'string'],
                'kecamatan' => ['nullable', 'string'],
                'kota' => ['nullable', 'string'],
                'provinsi' => ['nullable', 'string'],
                'negara' => ['nullable', 'string'],
                'kode_pos' => ['nullable', 'string', 'max:10'],
            ],
            [
                'no_wa.regex' => 'Nomor WhatsApp harus diawali 62 dan hanya angka.',
            ]
        );

        if ($validator->fails()) {
            return $this->failValidation($request, $validator->errors()->toArray());
        }

        $data = $validator->validated();

        // Jangan izinkan password lewat update profile
        unset($data['password']);

        $user->update($data);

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

        $newRole = $validator->validated()['role_name'];

        // Role harus terdaftar
        $role = Role::query()
            ->where('name', $newRole)
            ->where('guard_name', 'web')
            ->first();

        if (! $role) {
            return $this->failValidation($request, [
                'role_name' => ['Role tidak valid atau tidak terdaftar.'],
            ]);
        }

        // Ability khusus (policy)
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
                'ids' => ['required', 'array', 'min:1'],
                'ids.*' => ['integer'],
            ],
            [
                'ids.required' => 'Field ids wajib dikirim.',
                'ids.array' => 'Field ids harus berupa array.',
                'ids.min' => 'Minimal 1 id dikirim.',
            ]
        );

        if ($validator->fails()) {
            return $this->failValidation($request, $validator->errors()->toArray());
        }

        $ids = $validator->validated()['ids'];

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

            // Authorization per item (policy)
            try {
                $this->authorize('delete', $user);
            } catch (\Throwable $e) {
                $deniedCount++;
                $items[] = [
                    'id' => $user->id,
                    'status' => false,
                    'message' => 'Anda tidak diizinkan menghapus user ini.',
                    'data' => (new UserResource($user))->toArray($request),
                ];

                continue;
            }

            if ($user->trashed()) {
                $deniedCount++;
                $items[] = [
                    'id' => $user->id,
                    'status' => false,
                    'message' => "Data dengan ID {$user->id} sudah dalam status terhapus.",
                    'data' => (new UserResource($user))->toArray($request),
                ];

                continue;
            }

            $user->deleted_by = $auth->username ?? (string) $auth->id;
            $user->save();
            $user->delete();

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
                'ids' => ['required', 'array', 'min:1'],
                'ids.*' => ['integer'],
            ],
            [
                'ids.required' => 'Field ids wajib dikirim.',
                'ids.array' => 'Field ids harus berupa array.',
                'ids.min' => 'Minimal 1 id dikirim.',
            ]
        );

        if ($validator->fails()) {
            return $this->failValidation($request, $validator->errors()->toArray());
        }

        $ids = $validator->validated()['ids'];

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
            } catch (\Throwable $e) {
                $deniedCount++;
                $items[] = [
                    'id' => $user->id,
                    'status' => false,
                    'message' => 'Anda tidak diizinkan merestore user ini.',
                    'data' => (new UserResource($user))->toArray($request),
                ];

                continue;
            }

            if (! $user->trashed()) {
                $deniedCount++;
                $items[] = [
                    'id' => $user->id,
                    'status' => false,
                    'message' => "Data dengan ID {$user->id} belum dihapus, sehingga tidak dapat direstore.",
                    'data' => (new UserResource($user))->toArray($request),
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
                'ids' => ['required', 'array', 'min:1'],
                'ids.*' => ['integer'],
            ],
            [
                'ids.required' => 'Field ids wajib dikirim.',
                'ids.array' => 'Field ids harus berupa array.',
                'ids.min' => 'Minimal 1 id dikirim.',
            ]
        );

        if ($validator->fails()) {
            return $this->failValidation($request, $validator->errors()->toArray());
        }

        $ids = $validator->validated()['ids'];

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
            } catch (\Throwable $e) {
                $deniedCount++;
                $items[] = [
                    'id' => $user->id,
                    'status' => false,
                    'message' => 'Anda tidak diizinkan menghapus permanen user ini.',
                    'data' => (new UserResource($user))->toArray($request),
                ];

                continue;
            }

            $snapshot = clone $user;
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
     * Toggle status_account.
     */
    public function toggleStatus(Request $request, $id)
    {
        $user = User::with('roles')->find($id);

        if (! $user) {
            return $this->fail($request, 'User tidak ditemukan.', [], 404);
        }

        $this->authorize('toggleStatus', $user);

        $user->status_account = ! $user->status_account;
        $user->save();

        return $this->ok(
            $request,
            new UserResource($user->fresh()->load('roles')),
            'Status akun user berhasil diubah.'
        );
    }

    /**
     * POST /account/users/{id}/change-password
     * Ubah password user.
     */
    public function changePassword(Request $request, $id)
    {
        $user = User::with('roles')->find($id);

        if (! $user) {
            return $this->fail($request, 'User tidak ditemukan.', [], 404);
        }

        $this->authorize('changePassword', $user);

        $validator = Validator::make(
            $request->all(),
            [
                'password' => ['required', 'string', 'min:8', 'confirmed'],
                'password_confirmation' => ['required', 'string', 'min:8'],
            ]
        );

        if ($validator->fails()) {
            return $this->failValidation($request, $validator->errors()->toArray());
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return $this->ok(
            $request,
            new UserResource($user->fresh()->load('roles')),
            'Password user berhasil diubah.'
        );
    }

    public function notifikasi(Request $request)
    {
        // 1. Ambil semua settings dalam bentuk key-value
        $allSettings = WebSettings::pluck('value', 'key')->toArray();

        // 2. Pisahkan data login_notice (untuk ditaruh di level utama 'data')
        $loginData = array_filter($allSettings, function ($key) {
            return str_contains($key, 'login_notice');
        }, ARRAY_FILTER_USE_KEY);

        // 3. Ambil sisa data lainnya (Facebook, Twitter, dll)
        $otherData = array_diff_key($allSettings, $loginData);
        ksort($otherData); // Urutkan sisa data A-Z

        // 4. Susun struktur custom: login_notice di root 'data', sisanya di 'meta'
        $result = array_merge($loginData, [
            'media' => $otherData,
        ]);

        return $this->ok($request, $result, 'Meta Data Berhasil Didapatkan');
    }
}
