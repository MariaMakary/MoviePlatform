<?php

namespace App\Livewire\Engagement;

use App\Livewire\Concerns\LoadsListPosters;
use App\Livewire\Concerns\WithServiceFallback;
use App\Services\Clients\CatalogClient;
use App\Services\Clients\EngagementClient;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class MovieLists extends Component
{
    use LoadsListPosters;
    use WithServiceFallback;

    private const SHOWN = 5;

    private const STACKED_POSTERS = 3;

    #[Locked]
    public string $movieId;

    public function render(EngagementClient $engagement, CatalogClient $catalog): View
    {
        $result = $this->fromService('lists', fn () => $engagement->movieLists($this->movieId, 1, self::SHOWN));
        $lists = $result['data'] ?? [];

        return view('livewire.engagement.movie-lists', [
            'lists' => $lists,
            'total' => $result['meta']['total'] ?? 0,
            'posters' => $this->listPosters($catalog, array_map(
                fn (array $list) => [...$list, 'first_movie_ids' => array_slice($list['first_movie_ids'], 0, self::STACKED_POSTERS)],
                $lists,
            )),
            'stacked' => self::STACKED_POSTERS,
        ]);
    }
}
