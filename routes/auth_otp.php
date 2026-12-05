<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\OtpPasswordResetController;
use App\Platform\Auth\EnsureAuthFeatureEnabled;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\EmailVerificationNotificationController;
use Laravel\Fortify\Http\Controllers\EmailVerificationPromptController;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;
use Laravel\Fortify\Http\Controllers\VerifyEmailController;

/*
|--------------------------------------------------------------------------
| OTP Password Recovery, Force Password Change & Dynamic Auth Feature Routes
|--------------------------------------------------------------------------
| Loaded by FortifyServiceProvider under the 'web' middleware group.
*/

$guard = (string) config('fortify.guard', 'web');
$authMiddleware = (string) config('fortify.auth_middleware', 'auth').':'.$guard;

Route::middleware(['guest:'.$guard])->prefix('forgot-password')->name('password.otp.')->group(function (): void {
    Route::post('/otp', [OtpPasswordResetController::class, 'requestOtp'])
        ->middleware('throttle:10,1')
        ->name('send');

    Route::get('/verify-otp', [OtpPasswordResetController::class, 'showVerifyForm'])
        ->name('verify.view');

    Route::post('/verify-otp', [OtpPasswordResetController::class, 'verifyOtp'])
        ->middleware('throttle:15,1')
        ->name('verify');

    Route::post('/resend-otp', [OtpPasswordResetController::class, 'resendOtp'])
        ->middleware('throttle:10,1')
        ->name('resend');

    Route::get('/reset-otp', [OtpPasswordResetController::class, 'showResetForm'])
        ->name('reset.view');

    Route::post('/reset-otp', [OtpPasswordResetController::class, 'resetPassword'])
        ->middleware('throttle:10,1')
        ->name('reset');
});

Route::middleware([$authMiddleware, config('jetstream.auth_session')])->group(function (): void {
    Route::get('/force-change-password', [OtpPasswordResetController::class, 'showForceChangeForm'])
        ->name('auth.password.force');

    Route::post('/force-change-password', [OtpPasswordResetController::class, 'updateForcedPassword'])
        ->name('auth.password.force.update');
});

if (! Route::has('register')) {
    Route::middleware(['guest:'.$guard, EnsureAuthFeatureEnabled::class.':registration'])->group(function (): void {
        Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
        Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');
    });
}

if (! Route::has('verification.notice')) {
    Route::middleware([$authMiddleware, EnsureAuthFeatureEnabled::class.':email_verification'])->group(function (): void {
        Route::get('/email/verify', [EmailVerificationPromptController::class, '__invoke'])
            ->name('verification.notice');

        Route::get('/email/verify/{id}/{hash}', [VerifyEmailController::class, '__invoke'])
            ->middleware(['signed', 'throttle:6,1'])
            ->name('verification.verify');

        Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
            ->middleware(['throttle:6,1'])
            ->name('verification.send');
    });
}
