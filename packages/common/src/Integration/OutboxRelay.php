<?php

namespace MoviePlatform\Common\Integration;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Throwable;

class OutboxRelay
{
    public const BATCH = 100;

    public const KEEP_DAYS = 7;

    private const ERROR_LENGTH = 1000;

    public function __construct(private ConnectionInterface $db, private EventPublisher $publisher)
    {
    }

    public function relay(int $limit = self::BATCH): array
    {
        return $this->db->transaction(function () use ($limit) {
            $rows = $this->db->table(Outbox::TABLE)
                ->whereNull('published_at')
                ->orderBy('position')
                ->limit($limit)
                ->lock('for update skip locked')
                ->get();

            $sent = 0;

            foreach ($rows as $row) {
                try {
                    $this->publisher->send($row->routing_key, $this->envelope($row), confirm: true);
                } catch (Throwable $e) {
                    $this->db->table(Outbox::TABLE)->where('id', $row->id)->update([
                        'attempts' => $this->db->raw('attempts + 1'),
                        'last_error' => Str::limit(get_class($e).': '.$e->getMessage(), self::ERROR_LENGTH, ''),
                    ]);

                    return ['sent' => $sent, 'error' => $e];
                }

                $this->db->table(Outbox::TABLE)->where('id', $row->id)->update(['published_at' => Carbon::now('UTC')]);
                $sent++;
            }

            return ['sent' => $sent, 'error' => null];
        });
    }

    public function prune(): int
    {
        return $this->db->table(Outbox::TABLE)
            ->whereNotNull('published_at')
            ->where('published_at', '<', Carbon::now('UTC')->subDays(self::KEEP_DAYS))
            ->delete();
    }

    private function envelope(object $row): array
    {
        return EventPublisher::envelope(
            $row->routing_key,
            json_decode($row->payload, true, flags: JSON_THROW_ON_ERROR),
            $row->id,
            Carbon::parse($row->created_at, 'UTC'),
        );
    }
}
