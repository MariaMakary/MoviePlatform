<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class LoginCodeService
{
    public const TTL_SECONDS = 60;

    private const PREFIX = 'login_code:';

    public function issue(User $user, string $nonce): string
    {
        $code = Str::random(64);

        Cache::put(self::PREFIX.$code, ['user_id' => $user->id, 'nonce' => $nonce], self::TTL_SECONDS);

        return $code;
    }

    public function redeem(string $code, string $nonce): ?string
    {
        $entry = Cache::pull(self::PREFIX.$code);

        if (! is_array($entry) || ! hash_equals($entry['nonce'], $nonce)) {
            return null;
        }

        return $entry['user_id'];
    }
}
