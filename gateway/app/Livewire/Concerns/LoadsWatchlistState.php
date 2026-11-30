<?php

namespace App\Livewire\Concerns;

use App\Services\AuthSession;
use App\Services\Clients\EngagementClient;

/**
 * The bookmark state of a page's movie cards (task 1339), in one Engagement call for all of them. Pass the result to
 * every card: `<x-movie-card :movie="$movie" :watchlist="$watchlist" />`. Needs WithServiceFallback.
 */
trait LoadsWatchlistState
{
    /**
     * Movie id => in the logged-in user's watchlist. Empty for guests (their bookmark sends them to log in) and when
     * Engagement is down (the cards then show no bookmark rather than a wrong one).
     *
     * @param  array<array{id: string}>  $movies  movie cards
     */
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
