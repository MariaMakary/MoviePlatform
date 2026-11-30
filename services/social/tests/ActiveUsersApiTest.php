<?php

namespace Tests;

use Firebase\JWT\JWT;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Lumen\Testing\DatabaseTransactions;

class ActiveUsersApiTest extends TestCase
{
    use DatabaseTransactions;

    private const MARIA = '0193a7c0-1111-7aaa-8bbb-000000000001';

    private const JOE = '0193a7c0-2222-7aaa-8bbb-000000000002';

    private const TONIO = '0193a7c0-3333-7aaa-8bbb-000000000003';

    private const JOY = '0193a7c0-4444-7aaa-8bbb-000000000004';

    protected function setUp(): void
    {
        parent::setUp();

        config(['jwt.public_key_path' => base_path('tests/Fixtures/jwt/test-public.pem')]);
        Carbon::setTestNow('2026-11-18T12:00:00Z');

        DB::table('activities')->delete();
        DB::table('privacy_settings')->delete();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function token(string $userId = self::MARIA): array
    {
        $this->app['auth']->forgetGuards();

        $token = JWT::encode(
            ['sub' => $userId, 'role' => 'user', 'name' => 'Maria', 'exp' => time() + 1800],
            file_get_contents(base_path('tests/Fixtures/jwt/test-private.pem')),
            'RS256',
        );

        return ['Authorization' => "Bearer $token"];
    }

    private function activity(string $userId, string $at, string $type = 'rating', bool $authorBlocked = false): void
    {
        DB::table('activities')->insert([
            'id' => (string) Str::uuid(),
            'event_id' => (string) Str::uuid(),
            'user_id' => $userId,
            'type' => $type,
            'subject_id' => (string) Str::uuid(),
            'movie_id' => (string) Str::uuid(),
            'data' => '{}',
            'author_blocked' => $authorBlocked,
            'created_at' => $at,
        ]);
    }

    private function active(string $userId = self::MARIA): array
    {
        $this->json('GET', '/api/users/active', [], $this->token($userId));
        $this->seeStatusCode(200);

        return json_decode($this->response->getContent(), true)['data'];
    }

    public function test_a_guest_gets_401(): void
    {
        $this->json('GET', '/api/users/active');

        $this->seeStatusCode(401);
    }

    public function test_most_active_of_the_last_7_days_first_with_ties_by_id(): void
    {
        $this->activity(self::TONIO, '2026-11-17T10:00:00Z');
        $this->activity(self::TONIO, '2026-11-16T10:00:00Z');
        $this->activity(self::JOY, '2026-11-15T10:00:00Z');
        $this->activity(self::JOE, '2026-11-12T10:00:00Z');
        $this->activity(self::JOE, '2026-11-01T10:00:00Z');

        $this->assertSame([
            ['user_id' => self::TONIO, 'activities' => 2],
            ['user_id' => self::JOE, 'activities' => 1],
            ['user_id' => self::JOY, 'activities' => 1],
        ], $this->active());
    }

    public function test_the_caller_blocked_users_and_hidden_activity_are_left_out(): void
    {
        $this->activity(self::MARIA, '2026-11-17T10:00:00Z');
        $this->activity(self::JOE, '2026-11-17T10:00:00Z', authorBlocked: true);
        $this->activity(self::JOY, '2026-11-17T10:00:00Z', 'rating');
        $this->activity(self::TONIO, '2026-11-17T10:00:00Z', 'watched');
        DB::table('privacy_settings')->insert([
            'user_id' => self::JOY,
            'show_ratings' => false,
            'show_reviews' => true,
            'show_lists' => true,
            'show_history' => true,
        ]);

        $this->assertSame([['user_id' => self::TONIO, 'activities' => 1]], $this->active());
    }

    public function test_at_most_8_users(): void
    {
        foreach (range(1, 10) as $number) {
            $this->activity(sprintf('0193a7c0-5555-7aaa-8bbb-%012d', $number), '2026-11-17T10:00:00Z');
        }

        $this->assertCount(8, $this->active());
    }
}
