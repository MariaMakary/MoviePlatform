<?php

namespace Tests;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Lumen\Testing\DatabaseTransactions;
use MoviePlatform\Common\Integration\Outbox;
use MoviePlatform\Common\Integration\OutboxRelay;
use MoviePlatform\Common\Integration\RabbitMqConnection;
use MoviePlatform\Common\Testing\InteractsWithOutbox;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Exception\AMQPIOException;
use PhpAmqpLib\Message\AMQPMessage;

class OutboxRelayTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithOutbox;

    private array $sent = [];

    private bool $rabbitMqDown = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->emptyOutbox();

        $channel = $this->createMock(AMQPChannel::class);
        $channel->method('basic_publish')->willReturnCallback(function (AMQPMessage $message, string $exchange, string $routingKey) {
            if ($this->rabbitMqDown) {
                throw new AMQPIOException('Connection refused');
            }

            $this->sent[] = [$routingKey, json_decode($message->getBody(), true), $message->get('message_id')];
        });

        $rabbitMq = $this->createMock(RabbitMqConnection::class);
        $rabbitMq->method('channel')->willReturn($channel);
        $rabbitMq->method('exchange')->willReturn('movieplatform.events');
        $this->app->instance(RabbitMqConnection::class, $rabbitMq);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function queue(string $routingKey, array $data): array
    {
        return DB::transaction(fn () => app(Outbox::class)->add($routingKey, $data));
    }

    private function row(string $id): object
    {
        return DB::table('outbox')->where('id', $id)->first();
    }

    public function test_the_table_matches_the_erd(): void
    {
        $columns = collect(DB::select(
            "select column_name, data_type, is_nullable from information_schema.columns where table_name = 'outbox' order by column_name"
        ))->mapWithKeys(fn ($c) => [$c->column_name => $c->data_type.($c->is_nullable === 'YES' ? ' null' : '')])->all();

        $this->assertSame([
            'attempts' => 'integer',
            'created_at' => 'timestamp without time zone',
            'id' => 'uuid',
            'last_error' => 'text null',
            'payload' => 'json',
            'position' => 'bigint',
            'published_at' => 'timestamp without time zone null',
            'routing_key' => 'character varying',
        ], $columns);
    }

    public function test_waiting_events_are_sent_in_order_with_the_row_id_as_event_id(): void
    {
        Carbon::setTestNow('2026-11-18T12:00:00Z');
        $first = $this->queue('user.registered', ['user_id' => 'a', 'name' => 'Maria', 'email' => 'maria@example.com']);
        $second = $this->queue('user.deleted', ['user_id' => 'a']);

        $result = app(OutboxRelay::class)->relay();

        $this->assertSame(['sent' => 2, 'error' => null], $result);
        $this->assertSame(['user.registered', 'user.deleted'], array_column($this->sent, 0));
        $this->assertSame($first, $this->sent[0][1]);
        $this->assertSame($first['id'], $this->sent[0][2]);
        $this->assertSame('2026-11-18T12:00:00Z', $this->sent[0][1]['occurred_at']);
        $this->assertSame($second['id'], $this->sent[1][1]['id']);
        $this->assertNotNull($this->row($first['id'])->published_at);
        $this->assertNotNull($this->row($second['id'])->published_at);
    }

    public function test_a_published_row_is_not_sent_again(): void
    {
        $this->queue('user.deleted', ['user_id' => 'a']);
        app(OutboxRelay::class)->relay();

        $this->assertSame(['sent' => 0, 'error' => null], app(OutboxRelay::class)->relay());
        $this->assertCount(1, $this->sent);
    }

    public function test_rabbitmq_down_keeps_the_rows_and_records_the_error_until_it_is_back(): void
    {
        $event = $this->queue('user.deleted', ['user_id' => 'a']);
        $this->rabbitMqDown = true;

        $result = app(OutboxRelay::class)->relay();

        $this->assertSame(0, $result['sent']);
        $this->assertInstanceOf(AMQPIOException::class, $result['error']);
        $row = $this->row($event['id']);
        $this->assertNull($row->published_at);
        $this->assertSame(1, $row->attempts);
        $this->assertStringContainsString('Connection refused', $row->last_error);

        $this->rabbitMqDown = false;

        $this->assertSame(['sent' => 1, 'error' => null], app(OutboxRelay::class)->relay());
        $this->assertNotNull($this->row($event['id'])->published_at);
    }

    public function test_a_failure_stops_the_batch_so_the_order_is_kept(): void
    {
        $this->queue('user.blocked', ['user_id' => 'a']);
        $this->queue('user.unblocked', ['user_id' => 'a']);
        $this->rabbitMqDown = true;

        app(OutboxRelay::class)->relay();

        $this->assertSame([1, 0], DB::table('outbox')->orderBy('position')->pluck('attempts')->all());
    }

    public function test_published_rows_older_than_7_days_are_deleted(): void
    {
        $old = $this->queue('user.deleted', ['user_id' => 'a']);
        $recent = $this->queue('user.deleted', ['user_id' => 'b']);
        $waiting = $this->queue('user.deleted', ['user_id' => 'c']);
        DB::table('outbox')->where('id', $old['id'])->update(['published_at' => Carbon::now('UTC')->subDays(8)]);
        DB::table('outbox')->where('id', $recent['id'])->update(['published_at' => Carbon::now('UTC')->subDays(6)]);

        $this->assertSame(1, app(OutboxRelay::class)->prune());
        $this->assertSame([$recent['id'], $waiting['id']], DB::table('outbox')->orderBy('position')->pluck('id')->all());
    }

    public function test_the_command_sends_what_is_waiting_once(): void
    {
        $this->queue('user.deleted', ['user_id' => 'a']);

        $this->assertSame(0, $this->artisan('events:relay', ['--once' => true]));
        $this->assertCount(1, $this->sent);
    }

    public function test_the_command_fails_once_when_rabbitmq_is_down(): void
    {
        $this->queue('user.deleted', ['user_id' => 'a']);
        $this->rabbitMqDown = true;

        $this->assertSame(1, $this->artisan('events:relay', ['--once' => true]));
    }
}
