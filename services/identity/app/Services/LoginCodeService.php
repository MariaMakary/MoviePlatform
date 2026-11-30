<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class LoginCodeService
{
    public const TTL_SECONDS = 60;

    private const PREFIX = 'login_code:';

    public function issue(User $user): string
    {
        $code = Str::random(64);

        Cache::put(self::PREFIX.$code, $user->id, self::TTL_SECONDS);

        return $code;
    }

    public function redeem(string $code): ?string
    {
        return Cache::pull(self::PREFIX.$code);
    }
}
