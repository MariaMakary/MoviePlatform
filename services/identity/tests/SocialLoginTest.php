<?php

namespace Tests;

use App\Enums\SocialLoginError;
use App\Enums\SocialProvider;
use App\Exceptions\SocialLoginFailed;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\SocialLoginService;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Psr7\Request as PsrRequest;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Lumen\Testing\DatabaseTransactions;
use Laravel\Socialite\Contracts\Factory;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Mockery\MockInterface;
use MoviePlatform\Common\Testing\InteractsWithOutbox;

class SocialLoginTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithOutbox;

    private const STATE = 'state-from-the-redirect-0123456789abcdef';

    private const NONCE = 'GatewaySessionNonce0123456789abcdefXYZ';

    private const OTHER_NONCE = 'AttackersSessionNonce0123456789abcdefXY';

    private MockInterface $provider;

    private ?string $sentState = null;

    protected function setUp(): void
    {
        parent::setUp();

        $fixtures = base_path('tests/Fixtures/jwt');
        config([
            'jwt.private_key' => file_get_contents($fixtures.'/test-private.pem'),
            'jwt.public_key_path' => $fixtures.'/test-public.pem',
            'mail.gateway_url' => 'http://gateway.test',
        ]);

        $this->emptyOutbox();

        $this->provider = Mockery::mock(AbstractProvider::class);
        $this->provider->shouldReceive('stateless')->andReturnSelf();
        $this->provider->shouldReceive('with')->andReturnUsing(function (array $parameters) {
            $this->sentState = $parameters['state'];

            return $this->provider;
        });

        $socialite = Mockery::mock(Factory::class);
        $socialite->shouldReceive('driver')->andReturn($this->provider);
        $this->app->instance(Factory::class, $socialite);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function google(array $fields = [], array $raw = ['email_verified' => true]): SocialiteUser
    {
        return (new SocialiteUser)->setRaw($raw)->map([
            'id' => '104857600000000000001',
            'name' => 'Maria Makary',
            'nickname' => null,
            'email' => 'Maria@Example.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/maria',
            ...$fields,
        ]);
    }

    private function github(array $fields = []): SocialiteUser
    {
        return (new SocialiteUser)->setRaw([])->map([
            'id' => 5150197,
            'name' => null,
            'nickname' => 'mariamakary',
            'email' => 'maria@example.com',
            'avatar' => 'https://avatars.githubusercontent.com/u/5150197',
            ...$fields,
        ]);
    }

    private function login(SocialProvider $provider, SocialiteUser $social): User
    {
        return app(SocialLoginService::class)->login($provider, $social);
    }

    private function failure(callable $login): SocialLoginError
    {
        try {
            $login();
        } catch (SocialLoginFailed $e) {
            return $e->error;
        }

        $this->fail('The social login did not fail.');
    }

    private function socialCallback(string $provider, SocialiteUser $social, array $query = ['code' => 'from-provider'], ?string $cookie = self::STATE, string $nonce = self::NONCE): string
    {
        $this->provider->shouldReceive('user')->andReturn($social);
        Cache::put(SocialLoginService::STATE_PREFIX.self::STATE, $nonce, 600);

        $this->call('GET', "/api/auth/$provider/callback?".http_build_query($query + ['state' => self::STATE]), [], array_filter([SocialLoginService::STATE_COOKIE => $cookie]));
        $this->seeStatusCode(302);

        return $this->response->headers->get('Location');
    }

    private function codeFrom(string $location): string
    {
        $this->assertStringStartsWith('http://gateway.test/auth/callback?code=', $location);
        parse_str(parse_url($location, PHP_URL_QUERY), $query);

        return $query['code'];
    }

    public function test_the_table_matches_the_erd(): void
    {
        $columns = collect(DB::select(
            "select column_name, data_type, character_maximum_length, is_nullable from information_schema.columns
             where table_schema = current_schema() and table_name = 'social_accounts' order by ordinal_position"
        ))->mapWithKeys(fn ($c) => [$c->column_name => $c->data_type.($c->character_maximum_length ? "({$c->character_maximum_length})" : '').($c->is_nullable === 'YES' ? ' null' : '')])->all();

        $this->assertSame([
            'id' => 'uuid',
            'user_id' => 'uuid',
            'provider' => 'character varying(20)',
            'provider_id' => 'character varying(255)',
            'created_at' => 'timestamp without time zone null',
            'updated_at' => 'timestamp without time zone null',
        ], $columns);

        $this->assertContains('social_accounts_provider_provider_id_unique', collect(DB::select("select indexname from pg_indexes where tablename = 'social_accounts'"))->pluck('indexname'));
    }

    public function test_the_database_refuses_an_unknown_provider(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('social_accounts_provider_check');

        DB::table('social_accounts')->insert(['id' => '0193a7c0-9999-7aaa-8bbb-000000000001', 'user_id' => User::factory()->create()->id, 'provider' => 'facebook', 'provider_id' => '1']);
    }

    public function test_a_first_google_login_creates_the_user_once_and_queues_user_registered(): void
    {
        $user = $this->login(SocialProvider::Google, $this->google());

        $this->assertSame('maria@example.com', $user->email);
        $this->assertSame('Maria Makary', $user->name);
        $this->assertSame('https://lh3.googleusercontent.com/a/maria', $user->avatar);
        $this->assertNull($user->fresh()->password);
        $this->assertSame([[SocialProvider::Google, '104857600000000000001']], $user->socialAccounts->map(fn ($a) => [$a->provider, $a->provider_id])->all());

        [$routingKey, $envelope] = $this->outboxEvents()[0];
        $this->assertSame('user.registered', $routingKey);
        $this->assertSame(['user_id' => $user->id, 'name' => 'Maria Makary', 'email' => 'maria@example.com'], $envelope['data']);
    }

    public function test_the_second_login_finds_the_same_user(): void
    {
        $first = $this->login(SocialProvider::Google, $this->google());
        $second = $this->login(SocialProvider::Google, $this->google(['email' => 'changed@example.com', 'name' => 'Someone Else']));

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, User::where('email', 'maria@example.com')->count());
        $this->assertSame(1, SocialAccount::where('user_id', $first->id)->count());
        $this->assertCount(1, $this->outboxEvents());
    }

    public function test_an_existing_email_account_is_linked_not_duplicated(): void
    {
        $existing = User::factory()->create(['email' => 'maria@example.com', 'password' => 'password123']);

        $user = $this->login(SocialProvider::Google, $this->google());

        $this->assertSame($existing->id, $user->id);
        $this->assertSame(1, User::where('email', 'maria@example.com')->count());
        $this->assertSame(1, $existing->socialAccounts()->count());
        $this->assertSame([], $this->outboxEvents());
    }

    public function test_google_and_github_link_to_the_same_account(): void
    {
        $google = $this->login(SocialProvider::Google, $this->google());
        $github = $this->login(SocialProvider::Github, $this->github());

        $this->assertSame($google->id, $github->id);
        $this->assertEqualsCanonicalizing([SocialProvider::Google, SocialProvider::Github], $google->socialAccounts()->get()->pluck('provider')->all());
    }

    public function test_a_github_user_without_a_name_uses_the_nickname(): void
    {
        $this->assertSame('mariamakary', $this->login(SocialProvider::Github, $this->github())->name);
    }

    public function test_a_github_account_without_a_verified_email_is_refused(): void
    {
        $this->assertSame(SocialLoginError::NoEmail, $this->failure(fn () => $this->login(SocialProvider::Github, $this->github(['email' => null]))));

        $this->assertSame(0, User::where('email', 'maria@example.com')->count());
        $this->assertSame([], $this->outboxEvents());
    }

    public function test_an_unverified_google_email_is_never_linked(): void
    {
        User::factory()->create(['email' => 'maria@example.com']);
        $before = SocialAccount::count();

        $error = $this->failure(fn () => $this->login(SocialProvider::Google, $this->google(raw: ['email_verified' => false])));

        $this->assertSame(SocialLoginError::NoEmail, $error);
        $this->assertSame($before, SocialAccount::count());
    }

    public function test_a_blocked_user_cannot_log_in_or_link_an_account(): void
    {
        $linked = $this->login(SocialProvider::Google, $this->google());
        $linked->is_blocked = true;
        $linked->save();

        $this->assertSame(SocialLoginError::Blocked, $this->failure(fn () => $this->login(SocialProvider::Google, $this->google())));

        $byEmail = User::factory()->blocked()->create(['email' => 'joe@example.com']);
        $this->assertSame(SocialLoginError::Blocked, $this->failure(fn () => $this->login(SocialProvider::Github, $this->github(['email' => 'joe@example.com']))));
        $this->assertSame(0, $byEmail->socialAccounts()->count());
    }

    public function test_the_redirect_sends_the_browser_to_the_provider(): void
    {
        $this->provider->shouldReceive('redirect')->andReturn(new RedirectResponse('https://accounts.google.com/o/oauth2/auth?client_id=test'));

        $this->get('/api/auth/google/redirect?nonce='.self::NONCE);

        $this->seeStatusCode(302);
        $this->assertSame('https://accounts.google.com/o/oauth2/auth?client_id=test', $this->response->headers->get('Location'));

        $cookie = collect($this->response->headers->getCookies())->firstWhere(fn ($c) => $c->getName() === SocialLoginService::STATE_COOKIE);
        $this->assertSame(40, strlen($this->sentState));
        $this->assertSame($this->sentState, $cookie->getValue(), 'The state sent to the provider is the one bound to this browser.');
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertSame('/api/auth', $cookie->getPath());
        $this->assertSame(self::NONCE, Cache::get(SocialLoginService::STATE_PREFIX.$this->sentState), 'The Gateway session nonce is kept with the state.');
    }

    public function test_the_redirect_needs_the_gateway_nonce(): void
    {
        $this->get('/api/auth/google/redirect')->seeStatusCode(422);
        $this->get('/api/auth/google/redirect?nonce=short')->seeStatusCode(422);
        $this->get('/api/auth/google/redirect?nonce='.str_repeat('a', 32).'%3Cx%3E')->seeStatusCode(422);
    }

    public function test_a_state_is_used_once(): void
    {
        $this->codeFrom($this->socialCallback('google', $this->google()));

        $this->call('GET', '/api/auth/google/callback?code=from-provider&state='.self::STATE, [], [SocialLoginService::STATE_COOKIE => self::STATE]);

        $this->assertSame('http://gateway.test/login?error=cancelled', $this->response->headers->get('Location'));
    }

    public function test_a_callback_without_the_browsers_state_is_refused(): void
    {
        $this->assertSame('http://gateway.test/login?error=cancelled', $this->socialCallback('google', $this->google(), cookie: null));
        $this->assertSame('http://gateway.test/login?error=cancelled', $this->socialCallback('google', $this->google(), cookie: 'another-browsers-state'));

        $this->assertSame(0, User::where('email', 'maria@example.com')->count());
    }

    public function test_the_callback_clears_the_state_cookie(): void
    {
        $this->socialCallback('google', $this->google());

        $cookie = collect($this->response->headers->getCookies())->firstWhere(fn ($c) => $c->getName() === SocialLoginService::STATE_COOKIE);
        $this->assertTrue($cookie->isCleared());
    }

    public function test_an_unknown_provider_is_404(): void
    {
        $this->get('/api/auth/facebook/redirect')->seeStatusCode(404);
    }

    public function test_the_callback_sends_a_one_time_code_to_the_gateway_never_the_token(): void
    {
        $location = $this->socialCallback('google', $this->google());

        $code = $this->codeFrom($location);
        $this->assertStringNotContainsString('eyJ', $location);
        $this->assertSame(64, strlen($code));
    }

    public function test_a_cancelled_login_goes_back_to_the_login_page(): void
    {
        $before = SocialAccount::count();

        $location = $this->socialCallback('github', $this->github(), ['error' => 'access_denied']);

        $this->assertSame('http://gateway.test/login?error=cancelled', $location);
        $this->assertSame($before, SocialAccount::count());
    }

    public function test_a_code_the_provider_rejects_counts_as_cancelled(): void
    {
        $this->provider->shouldReceive('user')->andThrow(new ClientException('bad_verification_code', new PsrRequest('POST', 'https://github.com/login/oauth/access_token'), new PsrResponse(400)));

        Cache::put(SocialLoginService::STATE_PREFIX.self::STATE, self::NONCE, 600);

        $this->call('GET', '/api/auth/github/callback?code=reused&state='.self::STATE, [], [SocialLoginService::STATE_COOKIE => self::STATE]);

        $this->assertSame('http://gateway.test/login?error=cancelled', $this->response->headers->get('Location'));
    }

    public function test_the_callback_sends_blocked_and_no_email_back_to_the_login_page(): void
    {
        User::factory()->blocked()->create(['email' => 'maria@example.com']);

        $this->assertSame('http://gateway.test/login?error=blocked', $this->socialCallback('google', $this->google()));
    }

    public function test_the_callback_reports_a_github_account_without_email(): void
    {
        $this->assertSame('http://gateway.test/login?error=no_email', $this->socialCallback('github', $this->github(['email' => null])));
    }

    public function test_a_code_is_exchanged_for_a_token_once(): void
    {
        $code = $this->codeFrom($this->socialCallback('google', $this->google()));
        $user = User::firstWhere('email', 'maria@example.com');

        $this->json('POST', '/api/auth/exchange', ['code' => $code, 'nonce' => self::NONCE])
            ->seeStatusCode(200)
            ->seeJson(['user' => ['id' => $user->id, 'name' => 'Maria Makary', 'email' => 'maria@example.com', 'avatar' => 'https://lh3.googleusercontent.com/a/maria', 'bio' => null, 'role' => 'user']]);
        $token = $this->response->getData(true)['data']['token'];
        $this->get('/api/me', ['Authorization' => "Bearer $token"])->seeStatusCode(200);

        $this->json('POST', '/api/auth/exchange', ['code' => $code, 'nonce' => self::NONCE])
            ->seeStatusCode(401)
            ->seeJsonEquals(['message' => 'Invalid or expired code.']);
    }

    public function test_a_code_older_than_60_seconds_is_refused(): void
    {
        Carbon::setTestNow('2026-12-01T10:00:00Z');
        $code = $this->codeFrom($this->socialCallback('google', $this->google()));

        Carbon::setTestNow('2026-12-01T10:01:01Z');

        $this->json('POST', '/api/auth/exchange', ['code' => $code, 'nonce' => self::NONCE])->seeStatusCode(401);
    }

    public function test_an_unknown_code_is_401_and_a_missing_one_422(): void
    {
        $this->json('POST', '/api/auth/exchange', ['code' => 'made-up', 'nonce' => self::NONCE])->seeStatusCode(401);
        $this->json('POST', '/api/auth/exchange', [])->seeStatusCode(422);
    }

    public function test_a_user_blocked_after_the_callback_cannot_exchange_the_code(): void
    {
        $code = $this->codeFrom($this->socialCallback('google', $this->google()));
        $user = User::firstWhere('email', 'maria@example.com');
        $user->is_blocked = true;
        $user->save();

        $this->json('POST', '/api/auth/exchange', ['code' => $code, 'nonce' => self::NONCE])->seeStatusCode(403);
    }

    public function test_a_code_made_for_another_session_cannot_be_redeemed_and_is_burned(): void
    {
        $code = $this->codeFrom($this->socialCallback('google', $this->google(), nonce: self::OTHER_NONCE));

        $this->json('POST', '/api/auth/exchange', ['code' => $code, 'nonce' => self::NONCE])->seeStatusCode(401);
        $this->json('POST', '/api/auth/exchange', ['code' => $code, 'nonce' => self::OTHER_NONCE])->seeStatusCode(401);
    }

    public function test_the_exchange_needs_a_valid_nonce(): void
    {
        $this->json('POST', '/api/auth/exchange', ['code' => 'made-up'])->seeStatusCode(422);
        $this->json('POST', '/api/auth/exchange', ['code' => 'made-up', 'nonce' => 'short'])->seeStatusCode(422);
    }
}
