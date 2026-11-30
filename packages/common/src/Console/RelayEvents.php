<?php

namespace MoviePlatform\Common\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use MoviePlatform\Common\Integration\OutboxRelay;
use MoviePlatform\Common\Integration\RabbitMqConnection;
use Throwable;

class RelayEvents extends Command
{
    private const IDLE_SECONDS = 1;

    private const RETRY_SECONDS = 5;

    private const PRUNE_MINUTES = 60;

    protected $signature = 'events:relay {--once : Send what is waiting, then stop}';

    protected $description = 'Send the events waiting in the outbox table to RabbitMQ, in order';

    public function handle(OutboxRelay $relay, RabbitMqConnection $rabbitMq): int
    {
        $this->info('Relaying the outbox to RabbitMQ (Ctrl+C to stop)');
        $prunedAt = null;

        while (true) {
            if ($prunedAt === null || $prunedAt->diffInMinutes(Carbon::now()) >= self::PRUNE_MINUTES) {
                $pruned = $relay->prune();
                $prunedAt = Carbon::now();

                if ($pruned > 0) {
                    $this->line("Deleted $pruned published event(s) older than ".OutboxRelay::KEEP_DAYS.' days');
                }
            }

            ['sent' => $sent, 'error' => $error] = $relay->relay();

            if ($sent > 0) {
                $this->line("Sent $sent event(s)");
            }

            if ($error !== null) {
                $this->failed($error, $rabbitMq);

                if ($this->option('once')) {
                    return self::FAILURE;
                }

                sleep(self::RETRY_SECONDS);

                continue;
            }

            if ($sent === 0) {
                if ($this->option('once')) {
                    return self::SUCCESS;
                }

                sleep(self::IDLE_SECONDS);
            }
        }
    }

    private function failed(Throwable $error, RabbitMqConnection $rabbitMq): void
    {
        $message = get_class($error).': '.$error->getMessage();
        $this->warn("RabbitMQ is unavailable, retrying in ".self::RETRY_SECONDS." s ($message)");
        Log::warning('Outbox relay could not publish', ['error' => $message]);

        try {
            $rabbitMq->close();
        } catch (Throwable) {
        }
    }
}
