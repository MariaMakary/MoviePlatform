<?php

namespace App\Livewire\Concerns;

use App\Services\Clients\CatalogClient;

trait LoadsListPosters
{
    protected function listPosters(CatalogClient $catalog, array $lists): array
    {
        $movieIds = array_values(array_unique(array_merge(...array_column($lists, 'first_movie_ids') ?: [[]])));

        if ($movieIds === []) {
            return [];
        }

        return array_column($this->fromService('posters', fn () => $catalog->movies($movieIds), []), 'poster_url', 'id');
    }
}
