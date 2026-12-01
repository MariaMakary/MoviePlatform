<?php

namespace App\Livewire\Concerns;

use App\Services\AuthSession;
use App\Services\Clients\SocialClient;

trait LoadsFollowStatus
{
    protected function followStatus(array $users): ?array
    {
        $me = app(AuthSession::class)->user();
        $ids = array_values(array_diff(array_column($users, 'id'), [$me['id'] ?? null]));

        if ($me === null || $ids === []) {
            return [];
        }

        $statuses = $this->fromService('follow', fn () => app(SocialClient::class)->followStatus($ids));

        return $statuses === null ? null : array_column($statuses, 'is_following', 'user_id');
    }
}
