<?php

namespace App\Livewire\Social;

use App\Exceptions\ServiceRequestException;
use App\Livewire\Concerns\AnswersInvitations;
use App\Livewire\Concerns\WithServiceFallback;
use App\Services\AuthSession;
use App\Services\Clients\CatalogClient;
use App\Services\Clients\IdentityClient;
use App\Services\Clients\SocialClient;
use App\Services\MovieNightSchedule;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use MoviePlatform\Common\MovieNights\MovieNightStatus;
use MoviePlatform\Common\MovieNights\ParticipantStatus;

#[Title('Movie nights')]
class MovieNights extends Component
{
    use AnswersInvitations;
    use WithServiceFallback;

    private const PER_PAGE = 100;

    private const PAST_SHOWN = 10;

    #[Url(except: 1)]
    public int $page = 1;

    public function goToPage(int $page): void
    {
        $this->page = max(1, $page);
    }

    public function render(SocialClient $social, IdentityClient $identity, CatalogClient $catalog, AuthSession $auth): View
    {
        $this->page = max(1, $this->page);
        $userId = $auth->user()['id'] ?? null;

        $result = $this->fromService('nights', fn () => $social->movieNights($this->page, self::PER_PAGE));
        $schedule = MovieNightSchedule::split($result['data'] ?? [], $userId);
        $schedule['past'] = $schedule['past']->take(self::PAST_SHOWN);

        $details = $this->details($social, $schedule['invitations']
            ->concat($schedule['upcoming']->reject(fn (array $night) => $this->status($night) === MovieNightStatus::Cancelled))
            ->concat($schedule['past']->filter(fn (array $night) => $this->status($night) === MovieNightStatus::Finalized)));

        $movieIds = $details->flatMap(fn (array $night) => collect($night['candidates'])->pluck('movie_id'))
            ->concat($schedule['upcoming']->concat($schedule['past'])->pluck('winner_movie_id'))
            ->filter()->unique()->values()->all();
        $movies = collect($movieIds === [] ? [] : $this->fromService('movies', fn () => $catalog->movies($movieIds), []))->keyBy('id');

        $peopleIds = collect($result['data'] ?? [])->pluck('host_id')
            ->concat($details->flatMap(fn (array $night) => $this->going($night)->pluck('user_id')))
            ->unique()->values()->all();
        $people = collect($peopleIds === [] ? [] : $this->fromService('people', fn () => $identity->users($peopleIds), []))->keyBy('id');

        return view('livewire.social.movie-nights', [
            'invitations' => $schedule['invitations'],
            'upcoming' => $schedule['upcoming']->map(fn (array $night) => $this->card($night, $details, $movies, $catalog))->values(),
            'past' => $schedule['past'],
            'details' => $details,
            'movies' => $movies,
            'people' => $people,
            'userId' => $userId,
            'lastPage' => $result['meta']['last_page'] ?? 1,
        ]);
    }

    protected function afterAnswerUrl(string $nightId): string
    {
        return route('movie-nights.index');
    }

    private function details(SocialClient $social, Collection $nights): Collection
    {
        return $nights->mapWithKeys(fn (array $night) => [$night['id'] => $this->fromService('details', fn () => $social->movieNight($night['id']))])
            ->filter();
    }

    private function card(array $night, Collection $details, Collection $movies, CatalogClient $catalog): array
    {
        $detail = $details->get($night['id']);
        $candidates = collect($detail['candidates'] ?? []);
        $status = $this->status($night);
        $leader = $candidates->sortByDesc('votes')->first();

        return [
            ...$night,
            'detail' => $detail,
            'covers' => $candidates->map(fn (array $candidate) => $movies->get($candidate['movie_id'])['poster_url'] ?? null)->filter()->take(3)->values()->all(),
            'leading' => $leader && $leader['votes'] > 0 ? ($movies->get($leader['movie_id'])['title'] ?? null) : null,
            'winner' => $status === MovieNightStatus::Finalized && $night['winner_movie_id'] ? $this->winner($catalog, $night['winner_movie_id'], $movies) : null,
        ];
    }

    private function winner(CatalogClient $catalog, string $movieId, Collection $movies): ?array
    {
        $movie = $this->fromService('winners', function () use ($catalog, $movieId) {
            try {
                return $catalog->movie($movieId);
            } catch (ServiceRequestException) {
                return null;
            }
        });

        return $movie ?? $movies->get($movieId);
    }

    private function going(array $night): Collection
    {
        return collect($night['participants'] ?? [])
            ->filter(fn (array $participant) => ParticipantStatus::tryFrom($participant['status']) === ParticipantStatus::Accepted)
            ->values();
    }

    private function status(array $night): ?MovieNightStatus
    {
        return MovieNightStatus::tryFrom($night['status']);
    }
}
