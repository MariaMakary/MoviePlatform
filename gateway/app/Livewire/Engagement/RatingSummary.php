<?php

namespace App\Livewire\Engagement;

use App\Livewire\Concerns\WithServiceFallback;
use App\Services\Clients\EngagementClient;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * "4.2 from 18 KAIA members" in the movie page header (1340), shown apart from TMDB's rating. Reloads after the user
 * rates (RateMovie dispatches `movie-rated`). No ratings yet, or Engagement down: nothing here; the "Your rating" box
 * shows the notice.
 */
class RatingSummary extends Component
{
    use WithServiceFallback;

    #[Locked]
    public string $movieId;

    public function render(EngagementClient $engagement): View
    {
        return view('livewire.engagement.rating-summary', [
            'summary' => $this->fromService('rating', fn () => $engagement->ratingSummary($this->movieId)),
        ]);
    }

    #[On('movie-rated')]
    public function rated(string $movieId): void
    {
        // Rendering again loads the new average.
    }

    public function placeholder(): string
    {
        return '<span></span>';
    }
}
