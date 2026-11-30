<?php

namespace App\Services;

use App\Integration\Events\UserRegistered;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use MoviePlatform\Common\Auth\JwtUser;
use MoviePlatform\Common\Integration\Outbox;

class AuthService
{
    public const DUMMY_HASH = '$2y$10$cf5AjmmM59rn2YPlJxMtOuWeqL7t108JbnNVIHe7XkWJnTG9dPZO2';

    public function __construct(private TokenService $tokens, private Outbox $outbox, private LoginCodeService $codes) {}

    public function register(array $data): IssuedToken
    {
        $user = DB::transaction(function () use ($data) {
            $user = User::create($data);
            $this->outbox->add(UserRegistered::ROUTING_KEY, UserRegistered::data($user));

            return $user;
        });

        return $this->tokens->issue($user);
    }

    public function login(string $email, string $password): IssuedToken
    {
        $user = User::firstWhere('email', User::normalizeEmail($email));

        $matches = Hash::check($password, $user?->password ?? self::DUMMY_HASH);

        if (! $matches || $user?->password === null) {
            abort(401, 'Invalid credentials.');
        }

        $this->ensureNotBlocked($user);

        return $this->tokens->issue($user);
    }

    public function exchange(string $code, string $nonce): IssuedToken
    {
        $userId = $this->codes->redeem($code, $nonce);
        $user = $userId === null ? null : User::find($userId);

        if ($user === null) {
            abort(401, 'Invalid or expired code.');
        }

        $this->ensureNotBlocked($user);

        return $this->tokens->issue($user);
    }

    public function refresh(JwtUser $jwt): IssuedToken
    {
        return $this->tokens->issue($this->current($jwt));
    }

    public function current(JwtUser $jwt): User
    {
        $user = User::find($jwt->id);

        if ($user === null) {
            abort(401, 'Unauthenticated.');
        }

        $this->ensureNotBlocked($user);

        return $user;
    }

    private function ensureNotBlocked(User $user): void
    {
        if ($user->is_blocked) {
            abort(403, 'Account blocked.');
        }
    }
}
