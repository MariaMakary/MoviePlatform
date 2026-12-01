<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use MoviePlatform\Common\Auth\JwtUser;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('view-recommendations', fn (JwtUser $user, string $userId) => $user->id === $userId || $user->isAdmin());
    }
}
