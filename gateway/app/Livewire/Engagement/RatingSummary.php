<?php

namespace App\Livewire\Engagement;

use App\Livewire\Concerns\WithServiceFallback;
use App\Services\Clients\EngagementClient;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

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
    }

    public function placeholder(): string
    {
        return '<span></span>';
    }
}
