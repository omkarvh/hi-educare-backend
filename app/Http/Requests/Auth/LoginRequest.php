<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\Auth\LoginIdentifierResolver;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string'], // May be an email, admission no, or staff ID.
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Validate the credentials and return the user they belong to.
     *
     * Returns the User rather than logging them in: the caller still has
     * authorization checks to run (revoked access, tenant, active student records)
     * and must be able to reject without ever having established a session.
     *
     * This method used to exist but was never called — AuthenticatedSessionController
     * re-implemented the attempt inline, which silently disabled both the rate
     * limiting below and admission-no / staff-ID login.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): User
    {
        $this->ensureIsNotRateLimited();

        $identifier = (string) $this->input('email');
        $currentSchool = config('app.current_school');

        $result = app(LoginIdentifierResolver::class)->resolve(
            $identifier,
            (string) $this->input('password'),
            $currentSchool?->id,
        );

        // The same ID (e.g. "EMP001") authenticated against accounts in more than one
        // school. Refusing is the only safe answer — picking one would be a coin flip
        // between tenants. Email is unique, so it always disambiguates.
        if ($result['reason'] === LoginIdentifierResolver::AMBIGUOUS) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => 'This ID is registered at more than one school. Please sign in with your email address instead.',
            ]);
        }

        if (! $result['user']) {
            RateLimiter::hit($this->throttleKey());

            // Keep the failed-login tripwire (SendFailedLoginAlert) firing now that we
            // no longer go through Auth::attempt(), which used to raise this for us.
            event(new Failed('web', null, [
                'email' => $identifier,
                'password' => '',
            ]));

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        return $result['user'];
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')) . '|' . $this->ip());
    }
}
