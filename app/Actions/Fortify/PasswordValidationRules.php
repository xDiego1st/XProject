<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Platform\Security\SecurityPolicyEnforcer;
use Illuminate\Contracts\Validation\Rule;

trait PasswordValidationRules
{
    /**
     * Get the validation rules used to validate passwords, dynamically enforced
     * from IamSetting via SecurityPolicyEnforcer.
     *
     * @return array<int, Rule|array|string>
     */
    protected function passwordRules(): array
    {
        return app(SecurityPolicyEnforcer::class)->passwordValidationRules(confirmed: true);
    }
}
