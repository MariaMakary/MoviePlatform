<?php

namespace MoviePlatform\Common\Tests;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use LogicException;
use MoviePlatform\Common\Integration\Outbox;
use PHPUnit\Framework\TestCase;

class OutboxTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_refuses_to_write_outside_a_transaction(): void
    {
        $db = $this->createMock(ConnectionInterface::class);
        $db->method('transactionLevel')->willReturn(0);
        $db->expects($this->never())->method('table');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage("Outbox::add('user.followed') must run inside the transaction");

        (new Outbox($db))->add('user.followed', ['follower_id' => 'a']);
    }

    public function test_it_writes_one_row_whose_id_is_the_event_id(): void
    {
        Carbon::setTestNow('2026-11-18T12:00:00Z');
        $inserted = null;

        $query = $this->createMock(Builder::class);
        $query->expects($this->once())->method('insert')->willReturnCallback(function (array $row) use (&$inserted) {
            $inserted = $row;

            return true;
        });

        $db = $this->createMock(ConnectionInterface::class);
        $db->method('transactionLevel')->willReturn(1);
        $db->method('table')->with('outbox')->willReturn($query);

        $envelope = (new Outbox($db))->add('user.followed', ['follower_id' => 'a', 'name' => 'Joé']);

        $this->assertTrue(Str::isUuid($envelope['id']));
        $this->assertSame('UserFollowed', $envelope['event']);
        $this->assertSame('2026-11-18T12:00:00Z', $envelope['occurred_at']);
        $this->assertSame($envelope['id'], $inserted['id']);
        $this->assertSame('user.followed', $inserted['routing_key']);
        $this->assertSame('{"follower_id":"a","name":"Joé"}', $inserted['payload']);
        $this->assertTrue(Carbon::parse('2026-11-18T12:00:00Z')->eq($inserted['created_at']));
    }

    public function test_empty_data_is_stored_as_an_object(): void
    {
        $inserted = null;

        $query = $this->createMock(Builder::class);
        $query->method('insert')->willReturnCallback(function (array $row) use (&$inserted) {
            $inserted = $row;

            return true;
        });

        $db = $this->createMock(ConnectionInterface::class);
        $db->method('transactionLevel')->willReturn(1);
        $db->method('table')->willReturn($query);

        (new Outbox($db))->add('movie.deleted', []);

        $this->assertSame('{}', $inserted['payload']);
    }
}
