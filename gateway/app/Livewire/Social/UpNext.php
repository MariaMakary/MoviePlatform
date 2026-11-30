<?php

namespace App\Livewire\Social;

use App\Livewire\Concerns\AnswersInvitations;
use App\Livewire\Concerns\WithServiceFallback;
use App\Services\AuthSession;
use App\Services\Clients\IdentityClient;
use App\Services\Clients\SocialClient;
use App\Services\MovieNightSchedule;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use MoviePlatform\Common\MovieNights\ParticipantStatus;

class UpNext extends Component
{
    use AnswersInvitations;
    use WithServiceFallback;

    private const NIGHTS = 100;

    public function placeholder(): View
    {
        return view('livewire.social.up-next-placeholder');
    }

    public function render(SocialClient $social, IdentityClient $identity, AuthSession $auth): View
    {
        $userId = $auth->user()['id'] ?? null;
        $result = $this->fromService('nights', fn () => $social->movieNights(1, self::NIGHTS));
        $schedule = MovieNightSchedule::split($result['data'] ?? [], $userId);
        $invitation = $schedule['invitations']->first();
        $next = MovieNightSchedule::going($schedule['upcoming'], $userId)->first();

        if ($next !== null) {
            $next = $this->fromService('night', fn () => $social->movieNight($next['id']), $next);
        }

        $going = collect($next['participants'] ?? [])
            ->filter(fn (array $participant) => ParticipantStatus::tryFrom($participant['status']) === ParticipantStatus::Accepted)
            ->pluck('user_id');
        $ids = $going->concat([$invitation['host_id'] ?? null])->filter()->unique()->values()->all();
        $people = collect($ids === [] ? [] : $this->fromService('people', fn () => $identity->users($ids), []))->keyBy('id');

        return view('livewire.social.up-next', [
            'next' => $next,
            'invitation' => $invitation,
            'going' => $going->values(),
            'people' => $people,
            'firstTime' => $result !== null && ($result['meta']['total'] ?? 0) === 0,
        ]);
    }

    protected function afterAnswerUrl(string $nightId): string
    {
        return route('home');
    }
}
