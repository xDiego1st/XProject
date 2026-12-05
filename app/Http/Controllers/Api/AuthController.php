<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Resources\UserResource;
use App\Models\User;
use App\Platform\Auth\AuthenticateAttemptGuard;
use App\Platform\Auth\AuthSessionInvalidator;
use App\Platform\Auth\AuthSettings;
use App\Rules\SecureProfilePhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Spatie\Permission\Models\Role;

class AuthController extends BaseController
{
    public function login(Request $request)
    {
        $loginUserData = $request->validate([
            'email' => 'required|string',
            'password' => 'required|string|min:6',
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
        $token = $user->createToken('api')->plainTextToken;
        $user->load('roles', 'permissions');

        return $this->sendResponse([
            'data' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
            'must_change_password' => (bool) ($attempt['must_change_password'] ?? false),
            'expires_in' => env('TOKEN_EXPIRES_IN'),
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
            $minLength = AuthSettings::minPasswordLength();

            $validator = Validator::make($request->all(), [
                'current_password' => ['required', 'string', 'current_password:sanctum'],
                'password' => ['required', 'string', Password::min($minLength)->mixedCase()->numbers()->symbols(), 'confirmed'],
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

            $user->forceFill([
                'password' => Hash::make((string) $request->password),
                'must_change_password' => false,
            ])->save();

            $currentToken = $user->currentAccessToken();
            $currentTokenId = $currentToken instanceof PersonalAccessToken ? $currentToken->id : null;
            app(AuthSessionInvalidator::class)->invalidateOnCredentialChange($user, null, $currentTokenId);

            return $this->sendResponse([], 'Berhasil mengubah password!');
        } catch (\Exception $ex) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengubah password !',
                'errors' => $ex->getMessage(),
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
            'expires_in' => config('TOKEN_EXPIRES_IN'),
        ], 'Update User Berhasil Dilakukan');
    }

    public function register(Request $request)
    {
        if (! AuthSettings::isRegistrationEnabled()) {
            return $this->sendError('Registrasi publik sedang dinonaktifkan.', [], 403);
        }

        try {
            $registerData = $request->validate([
                'name' => 'required|string|max:255',
                'phone_e164' => 'nullable|string|max:24',
                'email' => 'required|email|unique:users,email',
                'username' => 'required|unique:users,username|max:50|regex:/^\S*$/',
                'password' => 'required|min:8',
                'c_password' => 'required|min:8|same:password',
            ]);

            DB::beginTransaction();

            $akun = User::create([
                'name' => Str::title($registerData['name']),
                'username' => $registerData['username'],
                'email' => Str::lower($registerData['email']),
                'phone_e164' => $registerData['phone_e164'] ?? null,
                'password' => Hash::make($registerData['password']),
                'status_account' => 1,
                'must_change_password' => false,
            ]);

            $defaultRoleName = AuthSettings::defaultRegistrationRole();
            $role = Role::firstOrCreate(
                ['name' => $defaultRoleName, 'guard_name' => 'web'],
                ['level' => config("platform.role_scale.{$defaultRoleName}", 10)]
            );
            $akun->syncRoles([$role->name]);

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

            return $this->sendError('Terjadi kesalahan saat registrasi.', $th->getMessage(), 500);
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
            'expires_in' => config('TOKEN_EXPIRES_IN'),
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
