<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:auth-register');

    // Support endpoints for the AJAX signup wizard. Throttled more loosely than the actual
    // registration (which is 5/min) because they fire as the user types, but still capped —
    // /register/check reveals whether an email is registered, so it must not become a
    // bulk-harvesting oracle.
    Route::post('register/validate-step', [RegisteredUserController::class, 'validateStep'])
        ->middleware('throttle:30,1')
        ->name('register.validate-step');

    Route::post('register/check', [RegisteredUserController::class, 'check'])
        ->middleware('throttle:30,1')
        ->name('register.check');

    Route::get('register/captcha', [RegisteredUserController::class, 'captcha'])
        ->middleware('throttle:30,1')
        ->name('register.captcha');

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    // Two layers on purpose: LoginRequest::ensureIsNotRateLimited() throttles at 5/min
    // per identifier+IP and answers with a friendly "try again in N seconds" error on the
    // login page; auth-login-web sits above it (10/min) as a backstop that also covers
    // malformed posts which never reach the FormRequest.
    Route::post('login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:auth-login-web');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:auth-otp-send')
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');

    // OTP Verification Routes (2-step: after password)
    Route::get('otp/verify', [\App\Http\Controllers\Auth\OtpController::class, 'create'])->name('otp.verify');
    Route::post('otp/verify', [\App\Http\Controllers\Auth\OtpController::class, 'store'])->middleware('throttle:auth-login')->name('otp.check');
    Route::post('otp/resend', [\App\Http\Controllers\Auth\OtpController::class, 'resend'])->middleware('throttle:auth-otp-send')->name('otp.resend');

    // Passwordless OTP Login Routes (1-step: phone/email → OTP → login)
    // The routes that actually dispatch an SMS/WhatsApp get the tighter send limiter.
    Route::post('otp-login/request', [\App\Http\Controllers\Auth\OtpPasswordlessController::class, 'requestOtp'])->middleware('throttle:auth-otp-send')->name('otp-login.request');
    Route::post('otp-login/select', [\App\Http\Controllers\Auth\OtpPasswordlessController::class, 'selectAccount'])->middleware('throttle:auth-otp-send')->name('otp-login.select');
    Route::post('otp-login/verify', [\App\Http\Controllers\Auth\OtpPasswordlessController::class, 'verifyOtp'])->middleware('throttle:auth-login')->name('otp-login.verify');
    Route::post('otp-login/resend-web', [\App\Http\Controllers\Auth\OtpPasswordlessController::class, 'resendOtp'])->middleware('throttle:auth-otp-send')->name('otp-login.resend-web');
    Route::post('otp-login/cancel', [\App\Http\Controllers\Auth\OtpPasswordlessController::class, 'cancel'])->name('otp-login.cancel');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});

// Guest-accessible verification (Secured by 'signed' signature)
Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');
