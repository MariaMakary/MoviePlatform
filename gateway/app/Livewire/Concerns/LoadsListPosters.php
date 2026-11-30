<?php

namespace App\Livewire\Concerns;

use App\Services\Clients\CatalogClient;

/**
 * Posters for list cards (Engagement's `first_movie_ids`), in one Catalog call for every list shown: the browse page
 * and the movie page's "In lists". Catalog down: an empty map, the lists still show. Needs WithServiceFallback.
 */
trait LoadsListPosters
{
    /** @return array<string, string|null> movie id => poster URL */
    protected function listPosters(CatalogClient $catalog, array $lists): array
    {
        $movieIds = array_values(array_unique(array_merge(...array_column($lists, 'first_movie_ids') ?: [[]])));

        if ($movieIds === []) {
            return [];
        }

        return array_column($this->fromService('posters', fn () => $catalog->movies($movieIds), []), 'poster_url', 'id');
    }
}
