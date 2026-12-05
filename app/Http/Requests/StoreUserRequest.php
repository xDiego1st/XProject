<?php

namespace App\Http\Requests;

use App\Platform\Security\SecurityPolicyEnforcer;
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
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => app(SecurityPolicyEnforcer::class)->passwordValidationRules(false),
            'role_name' => ['required', 'string', 'exists:roles,name'],
            'status_account' => ['sometimes', 'boolean'],
            'phone_e164' => ['nullable', 'string', 'max:24', 'regex:/^\+?[1-9][0-9]{7,15}$/'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'keterangan_alamat' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone_e164.regex' => 'Format nomor telepon E.164 tidak valid.',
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
