<?php

namespace App\Services;

use App\Enums\SocialLoginError;
use App\Enums\SocialProvider;
use App\Exceptions\SocialLoginFailed;
use App\Integration\Events\UserRegistered;
use App\Models\SocialAccount;
use App\Models\User;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\AbstractUser as SocialUser;
use Laravel\Socialite\Contracts\Factory as Socialite;
use Laravel\Socialite\Contracts\Provider;
use MoviePlatform\Common\Integration\Outbox;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RedirectResponse;

class SocialLoginService
{
    public function __construct(private Socialite $socialite, private Outbox $outbox, private LoginCodeService $codes) {}

    public const STATE_COOKIE = 'oauth_state';

    public const STATE_COOKIE_PATH = '/api/auth';

    public const STATE_PREFIX = 'oauth_state:';

    private const STATE_MINUTES = 10;

    public function redirect(SocialProvider $provider, Request $request, string $nonce): RedirectResponse
    {
        $state = Str::random(40);
        Cache::put(self::STATE_PREFIX.$state, $nonce, self::STATE_MINUTES * 60);

        $response = $this->driver($provider)->with(['state' => $state])->redirect();
        $response->headers->setCookie(Cookie::create(self::STATE_COOKIE, $state)
            ->withExpires(time() + self::STATE_MINUTES * 60)
            ->withPath(self::STATE_COOKIE_PATH)
            ->withSecure($request->isSecure())
            ->withHttpOnly(true)
            ->withSameSite(Cookie::SAMESITE_LAX));

        return $response;
    }

    public function callback(SocialProvider $provider, Request $request): string
    {
        if ($request->has('error') || ! $request->filled('code')) {
            throw new SocialLoginFailed(SocialLoginError::Cancelled);
        }

        $expected = (string) $request->cookie(self::STATE_COOKIE, '');

        if ($expected === '' || ! hash_equals($expected, (string) $request->query('state', ''))) {
            throw new SocialLoginFailed(SocialLoginError::Cancelled);
        }

        $nonce = Cache::pull(self::STATE_PREFIX.$expected);

        if (! is_string($nonce)) {
            throw new SocialLoginFailed(SocialLoginError::Cancelled);
        }

        try {
            $social = $this->driver($provider)->user();
        } catch (ClientException) {
            throw new SocialLoginFailed(SocialLoginError::Cancelled);
        }

        return $this->codes->issue($this->login($provider, $social), $nonce);
    }

    public function login(SocialProvider $provider, SocialUser $social): User
    {
        return DB::transaction(function () use ($provider, $social) {
            $account = SocialAccount::with('user')
                ->where('provider', $provider->value)
                ->where('provider_id', (string) $social->getId())
                ->first();

            if ($account !== null) {
                return $this->ensureNotBlocked($account->user);
            }

            $email = $this->verifiedEmail($provider, $social);

            if ($email === null) {
                throw new SocialLoginFailed(SocialLoginError::NoEmail);
            }

            $user = User::where('email', $email)->lockForUpdate()->first() ?? $this->createUser($social, $email);

            $this->ensureNotBlocked($user);

            $user->socialAccounts()->create(['provider' => $provider, 'provider_id' => (string) $social->getId()]);

            return $user;
        });
    }

    private function createUser(SocialUser $social, string $email): User
    {
        $avatar = $social->getAvatar();

        $user = User::create([
            'name' => Str::limit(trim($social->getName() ?: $social->getNickname() ?: Str::before($email, '@')), 100, ''),
            'email' => $email,
            'avatar' => is_string($avatar) && strlen($avatar) <= 255 ? $avatar : null,
        ]);

        $this->outbox->add(UserRegistered::ROUTING_KEY, UserRegistered::data($user));

        return $user;
    }

    private function verifiedEmail(SocialProvider $provider, SocialUser $social): ?string
    {
        $email = $social->getEmail();

        if (! is_string($email) || trim($email) === '') {
            return null;
        }

        $verified = match ($provider) {
            SocialProvider::Google => ($social->getRaw()['email_verified'] ?? false) === true,
            SocialProvider::Github => true,
        };

        return $verified ? User::normalizeEmail($email) : null;
    }

    private function ensureNotBlocked(User $user): User
    {
        if ($user->is_blocked) {
            throw new SocialLoginFailed(SocialLoginError::Blocked);
        }

        return $user;
    }

    private function driver(SocialProvider $provider): Provider
    {
        return $this->socialite->driver($provider->value)->stateless();
    }
}
