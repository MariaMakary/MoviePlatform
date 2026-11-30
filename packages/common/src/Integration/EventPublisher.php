<?php

namespace MoviePlatform\Common\Integration;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use PhpAmqpLib\Message\AMQPMessage;
use RuntimeException;

class EventPublisher
{
    private const CONFIRM_TIMEOUT = 5;

    public function __construct(private RabbitMqConnection $rabbitMq)
    {
    }

    public function publish(string $routingKey, array $data): array
    {
        $envelope = self::envelope($routingKey, $data);

        $this->send($routingKey, $envelope);

        return $envelope;
    }

    public function send(string $routingKey, array $envelope, bool $confirm = false): void
    {
        $channel = $this->rabbitMq->channel();

        $message = new AMQPMessage(
            json_encode([...$envelope, 'data' => (object) $envelope['data']], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            [
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
                'content_type' => 'application/json',
                'message_id' => $envelope['id'],
            ],
        );

        if ($confirm) {
            $channel->confirm_select();
            $channel->set_nack_handler(function () use ($envelope) {
                throw new RuntimeException("RabbitMQ refused event {$envelope['id']}.");
            });
        }

        $channel->basic_publish($message, $this->rabbitMq->exchange(), $routingKey);

        if ($confirm) {
            $channel->wait_for_pending_acks(self::CONFIRM_TIMEOUT);
        }
    }

    public static function envelope(string $routingKey, array $data, ?string $id = null, ?Carbon $occurredAt = null): array
    {
        return [
            'event' => self::eventName($routingKey),
            'id' => $id ?? (string) Str::uuid(),
            'occurred_at' => ($occurredAt ?? Carbon::now())->utc()->toIso8601ZuluString(),
            'data' => $data,
        ];
    }

    public static function eventName(string $routingKey): string
    {
        return Str::studly(str_replace('.', '_', $routingKey));
    }
}
