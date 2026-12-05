<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'name' => $this->name,
            'email' => $this->email,
            'phone_e164' => $this->phone_e164,
            'role' => $this->role_name,
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('name')->values()->all()),
            'profile_photo_url' => $this->profile_photo_url ?? null,
            'detail_information' => [
                'phone_e164' => $this->phone_e164,
                'alamat' => $this->alamat,
                'keterangan_alamat' => $this->keterangan_alamat,
            ],
            'status_account' => $this->status_account,
            'must_change_password' => (bool) $this->must_change_password,
            'email_verified_at' => $this->email_verified_at,
            'phone_verified_at' => $this->phone_verified_at,
            'two_factor_enabled' => $this->two_factor_confirmed_at !== null,
            'last_login_at' => $this->last_login_at,
            'last_login_ip' => $this->last_login_ip,
            'last_seen' => $this->last_seen,
        ];
    }
}
