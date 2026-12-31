<?php

namespace Happenv\FilamentUserProfile\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Laravel's `current_password` with a limit of attempts.
 *
 * The attempts are counted per user, not per session or address, and all sections
 * share one counter. The right password starts it anew.
 */
class CurrentPassword implements ValidationRule
{
    public const int MAX_ATTEMPTS = 5;

    public const int DECAY_SECONDS = 60;

    public function __construct(
        protected ?string $guard = null,
        protected ?string $incorrectMessage = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $user = Auth::guard($this->guard)->user();

        if (! $user) {
            $this->failAsIncorrect($fail);

            return;
        }

        $key = 'filament-user-profile:current-password:'.$user::class.':'.$user->getAuthIdentifier();

        // Counted before the password is checked, so parallel requests cannot all pass the limit.
        if (RateLimiter::increment($key, self::DECAY_SECONDS) > self::MAX_ATTEMPTS) {
            $fail(__('happenv-filament-user-profile::default.password_confirm.throttled', [
                'seconds' => RateLimiter::availableIn($key),
            ]));

            return;
        }

        if (! is_string($value) || ! Hash::check($value, $user->getAuthPassword())) {
            $this->failAsIncorrect($fail);

            return;
        }

        RateLimiter::clear($key);
    }

    protected function failAsIncorrect(Closure $fail): void
    {
        $fail($this->incorrectMessage ?? __('validation.current_password'));
    }
}
