<?php

namespace Tests;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Lumen\Testing\DatabaseTransactions;
use MoviePlatform\Common\Auth\Role;
use MoviePlatform\Common\Integration\Outbox;
use MoviePlatform\Common\Integration\RabbitMqConnection;
use MoviePlatform\Common\Testing\InteractsWithOutbox;
use PhpAmqpLib\Exception\AMQPIOException;
use RuntimeException;

class RegisterTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithOutbox;

    protected function setUp(): void
    {
        parent::setUp();

        $fixtures = base_path('tests/Fixtures/jwt');
        config([
            'jwt.private_key' => file_get_contents($fixtures.'/test-private.pem'),
            'jwt.public_key_path' => $fixtures.'/test-public.pem',
        ]);

        $this->emptyOutbox();
    }

    private function register(array $fields = []): void
    {
        $this->json('POST', '/api/register', [
            'name' => 'Maria Makary',
            'email' => 'maria@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            ...$fields,
        ]);
    }

    public function test_register_succeeds_with_rabbitmq_down_and_queues_the_event(): void
    {
        $rabbitMq = $this->createMock(RabbitMqConnection::class);
        $rabbitMq->method('channel')->willThrowException(new AMQPIOException('Connection refused'));
        $this->app->instance(RabbitMqConnection::class, $rabbitMq);

        $this->register();

        $this->seeStatusCode(201);
        $this->assertSame(['user.registered'], array_column($this->outboxEvents(), 0));
    }

    public function test_a_failed_save_keeps_neither_the_user_nor_the_event(): void
    {
        $this->app->instance(Outbox::class, new class(app('db')->connection()) extends Outbox
        {
            public function add(string $routingKey, array $data): array
            {
                parent::add($routingKey, $data);

                throw new RuntimeException('The save failed after the event was written.');
            }
        });

        $this->register();

        $this->seeStatusCode(500);
        $this->assertNull(User::firstWhere('email', 'maria@example.com'));
        $this->assertSame([], $this->outboxEvents());
    }

    public function test_register_returns_201_with_a_token_the_jwt_middleware_accepts(): void
    {
        $this->register();

        $this->seeStatusCode(201)->seeJson(['user' => [
            'id' => User::firstWhere('email', 'maria@example.com')->id,
            'name' => 'Maria Makary', 'email' => 'maria@example.com', 'avatar' => null, 'bio' => null, 'role' => 'user',
        ]]);
        $data = $this->response->getData(true)['data'];
        $this->assertArrayHasKey('expires_at', $data);

        $this->get('/api/me', ['Authorization' => "Bearer {$data['token']}"])
            ->seeStatusCode(200)
            ->seeJson(['email' => 'maria@example.com']);
    }

    public function test_the_user_is_saved_with_a_hashed_password_and_a_lowercase_email(): void
    {
        $this->register(['email' => 'Maria@Example.COM']);

        $this->seeStatusCode(201);
        $user = User::firstWhere('email', 'maria@example.com');
        $this->assertNotNull($user);
        $this->assertNotSame('password123', $user->password);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_role_and_is_blocked_cannot_be_set_by_the_request(): void
    {
        $this->register(['role' => 'admin', 'is_blocked' => true]);

        $user = User::firstWhere('email', 'maria@example.com');
        $this->assertSame(Role::User, $user->role);
        $this->assertFalse($user->is_blocked);
    }

    public function test_user_registered_is_published_with_the_agreed_payload(): void
    {
        $this->register();

        $user = User::firstWhere('email', 'maria@example.com');
        $this->assertCount(1, $this->outboxEvents());
        [$routingKey, $envelope] = $this->outboxEvents()[0];
        $this->assertSame('user.registered', $routingKey);
        $this->assertSame('UserRegistered', $envelope['event']);
        $this->assertSame(['user_id' => $user->id, 'name' => 'Maria Makary', 'email' => 'maria@example.com'], $envelope['data']);
    }

    public function test_a_taken_email_in_any_case_gets_422_on_email_and_publishes_nothing(): void
    {
        User::factory()->create(['email' => 'maria@example.com']);

        $this->register(['email' => 'MARIA@example.com']);

        $this->seeStatusCode(422)
            ->seeJsonEquals(['message' => 'The given data was invalid.', 'errors' => ['email' => ['The email has already been taken.']]]);
        $this->assertSame(1, User::where('email', 'maria@example.com')->count());
        $this->assertSame([], $this->outboxEvents());
    }

    public function test_register_validates_its_fields(): void
    {
        $this->register([
            'name' => str_repeat('a', 101),
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ]);

        $this->seeStatusCode(422)->seeJsonStructure(['message', 'errors' => ['name', 'email', 'password']]);
        $this->assertSame([], $this->outboxEvents());
    }

    public function test_a_password_longer_than_bcrypt_reads_gets_422(): void
    {
        $password = str_repeat('a', 73);

        $this->register(['password' => $password, 'password_confirmation' => $password]);

        $this->seeStatusCode(422);
        $this->assertSame(['password'], array_keys($this->response->getData(true)['errors']));
        $this->assertSame([], $this->outboxEvents());

        $password = str_repeat('a', 72);
        $this->register(['password' => $password, 'password_confirmation' => $password]);
        $this->seeStatusCode(201);
    }

    public function test_the_password_must_be_confirmed(): void
    {
        $this->register(['password_confirmation' => 'password124']);

        $this->seeStatusCode(422)->seeJsonStructure(['errors' => ['password']]);
    }
}
