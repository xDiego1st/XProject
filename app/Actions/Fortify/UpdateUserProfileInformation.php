<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Models\User;
use App\Rules\SecureProfilePhoto;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Validate and update the given user's profile information.
     *
     * @param  array<string, mixed>  $input
     */
    public function update(User $user, array $input): void
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'photo' => [
                'nullable',
                'file',
                new SecureProfilePhoto,
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'phone_e164' => ['nullable', 'string', 'max:24'],
            'phone' => ['nullable', 'string', 'max:24'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'keterangan_alamat' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.string' => 'Nama lengkap harus berupa teks.',
            'name.max' => 'Nama lengkap tidak boleh lebih dari 255 karakter.',
            'email.required' => 'Alamat email resmi wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email tidak boleh lebih dari 255 karakter.',
            'email.unique' => 'Alamat email ini sudah terdaftar untuk pengguna lain.',
            'photo.file' => 'Berkas foto profil yang diunggah harus berupa berkas yang sah.',
            'photo.image' => 'Berkas foto profil harus berupa gambar asli.',
            'photo.mimes' => 'Format berkas foto profil hanya boleh bertipe JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran berkas foto profil tidak boleh melebihi 2 MB (2.048 KB).',
            'phone_e164.string' => 'Nomor telepon harus berupa teks.',
            'phone_e164.max' => 'Nomor telepon tidak boleh lebih dari 24 karakter.',
            'alamat.string' => 'Alamat harus berupa teks.',
            'alamat.max' => 'Alamat tidak boleh lebih dari 500 karakter.',
            'keterangan_alamat.string' => 'Keterangan alamat harus berupa teks.',
            'keterangan_alamat.max' => 'Keterangan alamat tidak boleh lebih dari 500 karakter.',
        ], [
            'name' => 'Nama Lengkap',
            'email' => 'Alamat Email',
            'photo' => 'Foto Profil',
            'phone_e164' => 'Nomor Telepon',
            'alamat' => 'Alamat',
            'keterangan_alamat' => 'Keterangan Alamat',
        ])->validateWithBag('updateProfileInformation');

        if (isset($input['photo'])) {
            $user->updateProfilePhoto($input['photo']);
        }

        $phone = $input['phone_e164'] ?? ($input['phone'] ?? $user->phone_e164);

        $fillData = [
            'name' => $input['name'],
            'email' => $input['email'],
            'phone_e164' => $phone,
            'alamat' => array_key_exists('alamat', $input) ? $input['alamat'] : $user->alamat,
            'keterangan_alamat' => array_key_exists('keterangan_alamat', $input) ? $input['keterangan_alamat'] : $user->keterangan_alamat,
        ];

        if ($input['email'] !== $user->email && $user instanceof MustVerifyEmail) {
            $this->updateVerifiedUser($user, $fillData);
        } else {
            $user->forceFill($fillData)->save();
        }
    }

    /**
     * Update the given verified user's profile information.
     *
     * @param  array<string, mixed>  $fillData
     */
    protected function updateVerifiedUser(User $user, array $fillData = []): void
    {
        $data = array_merge($fillData, [
            'email_verified_at' => null,
        ]);

        $user->forceFill($data)->save();

        $user->sendEmailVerificationNotification();
    }
}
