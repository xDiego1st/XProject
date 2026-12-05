<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Resources\UserResource;
use App\Models\User;
use App\Platform\Auth\AuthenticateAttemptGuard;
use App\Platform\Auth\AuthSessionInvalidator;
use App\Platform\Auth\AuthSettings;
use App\Platform\Security\SecurityPolicyEnforcer;
use App\Rules\SecureProfilePhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Sanctum\PersonalAccessToken;
use Spatie\Permission\Models\Role;

class AuthController extends BaseController
{
    private function tokenExpiresInSeconds(): ?int
    {
        $minutes = config('sanctum.expiration');

        return is_numeric($minutes) && (int) $minutes > 0 ? ((int) $minutes * 60) : null;
    }

    public function login(Request $request)
    {
        $loginUserData = $request->validate([
            'email' => 'required|string',
            'password' => 'required|string|min:6',
            'two_factor_code' => 'nullable|string|max:16',
        ], [
            'email.required' => 'Email / Username harus diisi.',
            'password.required' => 'Password harus diisi.',
            'password.min' => 'Password minimal harus 6 karakter.',
        ]);

        $attempt = app(AuthenticateAttemptGuard::class)->attemptApi(
            (string) $loginUserData['email'],
            (string) $loginUserData['password'],
            $request->getClientIp()
        );

        if (! $attempt['ok'] || ! ($attempt['user'] ?? null) instanceof User) {
            return $this->sendError($attempt['message'], [], $attempt['status']);
        }

        /** @var User $user */
        $user = $attempt['user'];

        // Enforce 2FA verification on API login if user has confirmed 2FA
        if ($user->two_factor_confirmed_at !== null && ! empty($user->two_factor_secret)) {
            $code = trim((string) ($loginUserData['two_factor_code'] ?? ''));
            if ($code === '') {
                return $this->sendError('Kode autentikasi dua faktor (2FA) diperlukan.', ['two_factor_required' => true], 403);
            }

            try {
                $secret = decrypt($user->two_factor_secret);
                $valid = app(TwoFactorAuthenticationProvider::class)->verify($secret, $code);
            } catch (\Throwable) {
                $valid = false;
            }

            if (! $valid) {
                return $this->sendError('Kode autentikasi dua faktor (2FA) tidak valid.', [], 422);
            }
        }

        $token = $user->createToken('api')->plainTextToken;
        $user->load('roles', 'permissions');

        return $this->sendResponse([
            'data' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
            'must_change_password' => (bool) ($attempt['must_change_password'] ?? false),
            'expires_in' => $this->tokenExpiresInSeconds(),
        ], 'Login Berhasil');
    }

    public function logout(Request $request)
    {
        if (Auth::user()) {
            $token = $request->user()?->currentAccessToken();
            if ($token instanceof PersonalAccessToken) {
                $token->delete();
            }

            return $this->sendResponse([], 'User berhasil logout.');
        }

        return $this->sendError('User tidak bisa logout.', [], 400);
    }

    public function changePassword(Request $request)
    {
        try {
            /** @var User $user */
            $user = $request->user();
            $enforcer = app(SecurityPolicyEnforcer::class);

            $validator = Validator::make($request->all(), [
                'current_password' => ['required', 'string', 'current_password:sanctum'],
                'password' => $enforcer->passwordValidationRules(true),
                'password_confirmation' => ['required'],
            ], [
                'required' => ':attribute mohon diisi!',
                'min' => ':attribute minimal :min karakter!',
                'string' => 'Tipe :attribute harus berupa string!',
                'confirmed' => 'Konfirmasi password tidak sama!',
                'current_password.current_password' => 'Password yang dimasukkan tidak cocok dengan password saat ini!',
                'password.mixed' => ':attribute membutuhkan setidaknya satu huruf besar dan satu huruf kecil!',
                'password.symbols' => ':attribute membutuhkan setidaknya satu spesial karakter!',
                'password.numbers' => ':attribute membutuhkan setidaknya satu angka!',
            ], [
                'current_password' => 'Password Saat Ini',
                'password' => 'Password',
                'password_confirmation' => 'Konfirmasi Password',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terdapat beberapa isian form yang tidak valid !',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $plainPassword = (string) $request->password;
            if (method_exists($enforcer, 'isPasswordInHistory') && $enforcer->isPasswordInHistory($user, $plainPassword)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terdapat beberapa isian form yang tidak valid !',
                    'errors' => ['password' => ['Password baru tidak boleh sama dengan riwayat password sebelumnya.']],
                ], 422);
            }

            $hashed = Hash::make($plainPassword);
            $updates = [
                'password' => $hashed,
                'must_change_password' => false,
            ];
            if (Schema::hasColumn('users', 'password_changed_at')) {
                $updates['password_changed_at'] = now();
            }
            $user->forceFill($updates)->save();

            if (method_exists($enforcer, 'recordPasswordHistory')) {
                $enforcer->recordPasswordHistory($user, $hashed);
            }

            $currentToken = $user->currentAccessToken();
            $currentTokenId = $currentToken instanceof PersonalAccessToken ? $currentToken->id : null;
            app(AuthSessionInvalidator::class)->invalidateOnCredentialChange($user, null, $currentTokenId);

            return $this->sendResponse([], 'Berhasil mengubah password!');
        } catch (\Throwable $ex) {
            report($ex);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengubah password !',
                'errors' => config('app.debug') ? $ex->getMessage() : 'Terjadi kesalahan internal server.',
            ], 500);
        }
    }

    public function updateProfile(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'username' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'phone_e164' => 'sometimes|string|regex:/^\+?[1-9][0-9]{7,15}$/',
            'photo' => [
                'sometimes',
                'file',
                'image',
                'mimes:jpeg,png,jpg,webp',
                'max:2048',
                new SecureProfilePhoto,
            ],
        ], [
            'name.string' => 'Nama lengkap harus berupa teks.',
            'name.max' => 'Nama lengkap tidak boleh lebih dari 255 karakter.',
            'username.string' => 'Username harus berupa teks.',
            'username.max' => 'Username tidak boleh lebih dari 255 karakter.',
            'username.unique' => 'Username sudah digunakan oleh pengguna lain.',
            'phone_e164.regex' => 'Format nomor telepon E.164 tidak valid.',
            'photo.file' => 'Berkas foto profil yang diunggah harus berupa berkas yang sah.',
            'photo.image' => 'Berkas foto profil harus berupa citra gambar asli (dokumen PDF tidak diizinkan).',
            'photo.mimes' => 'Format berkas foto profil hanya boleh bertipe JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran berkas foto profil tidak boleh melebihi 2 MB (2.048 KB).',
        ]);

        $data = $request->only([
            'name',
            'username',
            'phone_e164',
        ]);

        if ($request->hasFile('photo')) {
            $user->updateProfilePhoto($request->photo);
        }

        $user->forceFill($data)->save();

        $token = $request->bearerToken();
        $user->load('roles', 'permissions');

        return $this->sendResponse([
            'data' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => $this->tokenExpiresInSeconds(),
        ], 'Update User Berhasil Dilakukan');
    }

    public function register(Request $request)
    {
        if (! AuthSettings::isRegistrationEnabled()) {
            return $this->sendError('Registrasi publik sedang dinonaktifkan.', [], 403);
        }

        try {
            $enforcer = app(SecurityPolicyEnforcer::class);
            $registerData = $request->validate([
                'name' => 'required|string|max:255',
                'phone_e164' => 'nullable|string|max:24',
                'email' => 'required|email|unique:users,email',
                'username' => 'required|unique:users,username|max:50|regex:/^\S*$/',
                'password' => $enforcer->passwordValidationRules(false),
                'c_password' => 'required|same:password',
            ]);

            DB::beginTransaction();

            $hashed = Hash::make($registerData['password']);
            $attributes = [
                'name' => Str::title($registerData['name']),
                'username' => $registerData['username'],
                'email' => Str::lower($registerData['email']),
                'phone_e164' => $registerData['phone_e164'] ?? null,
                'password' => $hashed,
                'status_account' => 1,
                'must_change_password' => false,
            ];
            if (Schema::hasColumn('users', 'password_changed_at')) {
                $attributes['password_changed_at'] = now();
            }

            $akun = User::create($attributes);

            $defaultRoleName = AuthSettings::defaultRegistrationRole();
            if (strtoupper($defaultRoleName) === 'SUPER-ADMIN') {
                $defaultRoleName = 'USER';
            }
            $role = Role::firstOrCreate(
                ['name' => $defaultRoleName, 'guard_name' => 'web'],
                ['level' => config("platform.role_scale.{$defaultRoleName}", 10)]
            );
            $akun->syncRoles([$role->name]);

            if (method_exists($enforcer, 'recordPasswordHistory')) {
                $enforcer->recordPasswordHistory($akun, $hashed);
            }

            $token = $akun->createToken('api')->plainTextToken;

            DB::commit();

            $akun->load('roles', 'permissions');

            return $this->sendResponse([
                'id' => $akun->id,
                'name' => $akun->name,
                'email' => $akun->email,
                'role_name' => $akun->roles->first()?->name,
                'role_names' => $akun->getRoleNames(),
                'token' => $token,
            ], 'Akun Berhasil Dibuat.');
        } catch (ValidationException $e) {
            DB::rollBack();

            return $this->sendErrorSimple(collect($e->errors())->first()[0], [], 422);
        } catch (\Throwable $th) {
            DB::rollBack();
            report($th);

            return $this->sendError(
                'Terjadi kesalahan saat registrasi.',
                config('app.debug') ? $th->getMessage() : 'Terjadi kesalahan internal server.',
                500
            );
        }
    }

    public function detail(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        $token = $request->bearerToken();

        $user->load('roles', 'permissions');

        return $this->sendResponse([
            'data' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => $this->tokenExpiresInSeconds(),
        ], 'Detail User Berhasil Didapatkan');
    }

    public function deleteProfilePhoto(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->profile_photo_path) {
            $user->deleteProfilePhoto();

            $user->forceFill([
                'profile_photo_path' => null,
            ])->save();

            $user->load('roles', 'permissions');

            return $this->sendResponse(
                (new UserResource($user))->toArray($request),
                'Photo Profile Berhasil Dihapus.'
            );
        }

        return $this->sendError('Pengguna tidak memiliki foto profil.', [], 404);
    }
}
