<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\RateLimiter;

trait ThrottlesByIp
{
    protected function tooManyAttempts(string $action): bool
    {
        $limit = config("throttle.$action");
        $key = $this->throttleKey($action);

        if (RateLimiter::tooManyAttempts($key, $limit['attempts'])) {
            $this->addError('form', 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.');

            return true;
        }

        RateLimiter::hit($key, $limit['minutes'] * 60);

        return false;
    }

    protected function clearAttempts(string $action): void
    {
        RateLimiter::clear($this->throttleKey($action));
    }

    private function throttleKey(string $action): string
    {
        return "throttle:$action:".request()->ip();
    }
}
