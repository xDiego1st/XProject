<?php

declare(strict_types=1);

namespace App\Platform\Auth;

use Laravel\Fortify\Features;

class AuthFeatureService
{
    public function isRegistrationEnabled(): bool
    {
        return AuthSettings::isRegistrationEnabled();
    }

    public function isEmailVerificationRequired(): bool
    {
        return AuthSettings::isEmailVerificationRequired();
    }

    public function defaultRegistrationRole(): string
    {
        return AuthSettings::defaultRegistrationRole();
    }

    /**
     * Synchronize Fortify's runtime feature list with platform auth configuration and IamSetting.
     */
    public function syncFortifyFeatures(): void
    {
        $features = config('fortify.features', []);
        if (! is_array($features)) {
            $features = [];
        }

        $registrationFeature = Features::registration();
        $verificationFeature = Features::emailVerification();

        $features = array_values(array_filter(
            $features,
            static fn (mixed $feature): bool => $feature !== $registrationFeature && $feature !== $verificationFeature
        ));

        if ($this->isRegistrationEnabled()) {
            $features[] = $registrationFeature;
        }

        if ($this->isEmailVerificationRequired()) {
            $features[] = $verificationFeature;
        }

        config(['fortify.features' => $features]);
    }
}
