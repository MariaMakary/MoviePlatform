<?php

namespace MoviePlatform\Common\Testing;

use Illuminate\Support\Carbon;
use MoviePlatform\Common\Integration\EventPublisher;
use MoviePlatform\Common\Integration\Outbox;

trait InteractsWithOutbox
{
    protected function emptyOutbox(): void
    {
        app('db')->table(Outbox::TABLE)->delete();
    }

    protected function outboxEvents(): array
    {
        return app('db')->table(Outbox::TABLE)
            ->orderBy('position')
            ->get()
            ->map(fn (object $row) => [
                $row->routing_key,
                EventPublisher::envelope($row->routing_key, json_decode($row->payload, true), $row->id, Carbon::parse($row->created_at, 'UTC')),
            ])
            ->all();
    }
}
