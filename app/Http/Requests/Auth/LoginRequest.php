<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Failed attempts allowed before the lock.
     */
    public const MAX_ATTEMPTS = 5;

    /**
     * Lock time in seconds.
     */
    public const DECAY_SECONDS = 60;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => 'Enter your username.',
            'password.required' => 'Enter your password.',
        ];
    }

    /**
     * Try to sign in. Only active users can sign in.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = [
            'username' => $this->string('username')->trim()->toString(),
            'password' => $this->string('password')->toString(),
            'is_active' => true,
        ];

        if (! Auth::attempt($credentials, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS);

            // The 5th failure starts the lock at once.
            $this->ensureIsNotRateLimited();

            // One generic message for every failure (wrong data or inactive account).
            throw ValidationException::withMessages([
                'username' => 'The username or password is not correct.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Stop the request when there are too many failed attempts.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'username' => "Too many sign-in attempts. Try again in {$seconds} seconds.",
        ])->status(429);
    }

    /**
     * Key for the rate limiter: username + IP address.
     */
    public function throttleKey(): string
    {
        return 'login|'.Str::transliterate(Str::lower($this->string('username')->trim()->toString())).'|'.$this->ip();
    }
}
