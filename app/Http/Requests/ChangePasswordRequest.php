<?php

namespace App\Http\Requests;

use App\Platform\Security\SecurityPolicyEnforcer;
use App\Traits\ApiResponder;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ChangePasswordRequest extends FormRequest
{
    use ApiResponder;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'password' => app(SecurityPolicyEnforcer::class)->passwordValidationRules(true),
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->failValidation($this, $validator->errors()->toArray())
        );
    }
}
