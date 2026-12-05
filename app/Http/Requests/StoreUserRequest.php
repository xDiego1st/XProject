<?php

namespace App\Http\Requests;

use App\Traits\ApiResponder;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreUserRequest extends FormRequest
{
    use ApiResponder;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['sometimes', 'in:SUPER-ADMIN,USER'],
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
        ];
    }

    public function messages(): array
    {
        return [
            'no_wa.regex' => 'Nomor WhatsApp harus diawali dengan 62 dan hanya angka.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        // lempar response JSON dengan format failValidation()
        throw new HttpResponseException(
            $this->failValidation($this, $validator->errors()->toArray())
        );
    }
}
