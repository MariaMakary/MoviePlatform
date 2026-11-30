<?php

namespace App\Livewire\Social;

use App\Livewire\Concerns\LoadsFollowStatus;
use App\Livewire\Concerns\WithServiceFallback;
use App\Services\Clients\IdentityClient;
use App\Services\Clients\SocialClient;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('People')]
class FindPeople extends Component
{
    use LoadsFollowStatus;
    use WithServiceFallback;

    public const MIN_SEARCH_LENGTH = 2;

    #[Url(except: '')]
    public string $q = '';

    public function render(IdentityClient $identity, SocialClient $social): View
    {
        $query = mb_substr(trim($this->q), 0, 100);
        $searching = mb_strlen($query) >= self::MIN_SEARCH_LENGTH;

        $users = $searching
            ? $this->fromService('identity', fn () => $identity->searchUsers($query), [])
            : $this->activeUsers($identity, $social);

        return view('livewire.social.find-people', [
            'searching' => $searching,
            'users' => $users,
            'following' => $this->followStatus($users),
        ]);
    }

    private function activeUsers(IdentityClient $identity, SocialClient $social): array
    {
        $active = collect($this->fromService('active', fn () => $social->activeUsers(), []));

        if ($active->isEmpty()) {
            return [];
        }

        $people = collect($this->fromService('identity', fn () => $identity->users($active->pluck('user_id')->all()), []))->keyBy('id');

        return $active
            ->filter(fn (array $row) => $people->has($row['user_id']))
            ->map(fn (array $row) => [...$people->get($row['user_id']), 'activities' => $row['activities']])
            ->values()
            ->all();
    }
}
