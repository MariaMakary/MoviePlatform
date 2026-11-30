<?php

namespace App\Livewire;

use App\Exceptions\ServiceRequestException;
use App\Livewire\Concerns\WithServiceFallback;
use App\Services\AuthSession;
use App\Services\Clients\CatalogClient;
use App\Services\Clients\EngagementClient;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Home')]
class Home extends Component
{
    use WithServiceFallback;

    private const SECTIONS = ['popular', 'upcoming'];

    private const FEATURED_TRIES = 3;

    public ?array $featured = null;

    public bool $featuredChecked = false;

    public array $movies = ['popular' => [], 'upcoming' => []];

    public array $page = ['popular' => 0, 'upcoming' => 0];

    public array $lastPage = ['popular' => 1, 'upcoming' => 1];

    /** Movie id => in the user's watchlist, for the cards shown so far (logged-in users only). */
    public array $inWatchlist = [];

    public function render(): View
    {
        $down = null;

        foreach (self::SECTIONS as $section) {
            if ($this->page[$section] !== 0) {
                continue;
            }

            if ($down !== null) {
                $this->unavailable[$section] = $down;

                continue;
            }

            $this->loadNextPage($section);
            $down = $this->unavailable[$section] ?? null;
        }

        $this->loadFeatured();

        $loggedIn = app(AuthSession::class)->check();

        if ($loggedIn) {
            $this->loadWatchlistStates();
        }

        return view('livewire.home', ['loggedIn' => $loggedIn])
            ->layoutData(['overlayHeader' => $this->featured !== null]);
    }

    private function loadFeatured(): void
    {
        if ($this->featuredChecked || $this->movies['popular'] === []) {
            return;
        }

        foreach (array_slice($this->movies['popular'], 0, self::FEATURED_TRIES) as $card) {
            try {
                $movie = $this->fromService('featured', fn () => app(CatalogClient::class)->movie($card['id']));
            } catch (ServiceRequestException) {
                continue;
            }

            if ($movie === null) {
                return;
            }

            if ($movie['backdrop_url'] !== null) {
                $this->featured = $movie;

                break;
            }
        }

        $this->featuredChecked = true;
    }

    public function loadMore(string $section): void
    {
        if (in_array($section, self::SECTIONS, true) && $this->hasMore($section)) {
            $this->loadNextPage($section);
        }
    }

    public function hasMore(string $section): bool
    {
        return $this->page[$section] < $this->lastPage[$section];
    }

    private function loadNextPage(string $section): void
    {
        $next = $this->page[$section] + 1;

        try {
            $result = $this->fromService($section, fn () => app(CatalogClient::class)->$section($next));
        } catch (ServiceRequestException $e) {
            Log::warning("Home section {$section} failed", ['status' => $e->getStatusCode(), 'message' => $e->getMessage()]);
            $this->unavailable[$section] = $e->service;

            return;
        }

        if ($result === null) {
            return;
        }

        $shown = array_column($this->movies[$section], 'id');

        foreach ($result['data'] as $movie) {
            if (! in_array($movie['id'], $shown, true)) {
                $this->movies[$section][] = $movie;
                $shown[] = $movie['id'];
            }
        }

        $this->page[$section] = $result['meta']['current_page'];
        $this->lastPage[$section] = $result['meta']['last_page'];
    }

    // One Engagement call for every card whose state is not known yet (first load, "Load more" or "Try again").
    private function loadWatchlistStates(): void
    {
        $shown = array_column(array_merge(...array_values($this->movies)), 'id');
        $unknown = array_values(array_diff($shown, array_keys($this->inWatchlist)));

        if ($unknown === []) {
            return;
        }

        $found = $this->fromService('watchlist', fn () => app(EngagementClient::class)->watchlistContains($unknown));

        if ($found === null) {
            return;
        }

        foreach ($unknown as $id) {
            $this->inWatchlist[$id] = in_array($id, $found, true);
        }
    }
}
