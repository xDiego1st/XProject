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
            'role' => $this->role_name,
            'profile_photo_url' => $this->profile_photo_url ?? null,
            'detail_information' => [
                'nik' => $this->nik,
                'nip' => $this->nip,
                'jk' => $this->jk,
                'no_wa' => $this->no_wa,
                'rt' => $this->rt,
                'rw' => $this->rw,
                'kelurahan' => $this->kelurahan,
                'kecamatan' => $this->kecamatan,
            ],
            'status_account' => $this->status_account,
            'last_login_at' => $this->last_login_at,
            'last_login_ip' => $this->last_login_ip,
            'last_seen' => $this->last_seen,
        ];
    }
}
