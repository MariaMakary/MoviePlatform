<?php

namespace App\Livewire\Concerns;

use App\Services\AuthSession;
use App\Services\Clients\EngagementClient;

trait LoadsWatchlistState
{
    protected function watchlistFor(array $movies): array
    {
        $ids = array_values(array_unique(array_column($movies, 'id')));

        if ($ids === [] || ! app(AuthSession::class)->check()) {
            return [];
        }

        $found = $this->fromService('watchlist', fn () => app(EngagementClient::class)->watchlistContains($ids));

        return $found === null ? [] : array_combine($ids, array_map(fn (string $id) => in_array($id, $found, true), $ids));
    }
}
