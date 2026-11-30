<?php

namespace MoviePlatform\Common\Integration;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use LogicException;

class Outbox
{
    public const TABLE = 'outbox';

    public function __construct(private ConnectionInterface $db)
    {
    }

    public function add(string $routingKey, array $data): array
    {
        if ($this->db->transactionLevel() === 0) {
            throw new LogicException("Outbox::add('$routingKey') must run inside the transaction that saves the data.");
        }

        $now = Carbon::now('UTC');
        $envelope = EventPublisher::envelope($routingKey, $data, occurredAt: $now);

        $this->db->table(self::TABLE)->insert([
            'id' => $envelope['id'],
            'routing_key' => $routingKey,
            'payload' => json_encode((object) $data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
        ]);

        return $envelope;
    }
}
