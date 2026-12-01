<?php

namespace App\Services;

use App\Integration\Events\UserFollowed;
use App\Models\Follow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use MoviePlatform\Common\Auth\JwtUser;
use MoviePlatform\Common\Integration\Outbox;

class FollowService
{
    public function __construct(private Outbox $outbox) {}

    public function follow(JwtUser $follower, string $userId): Follow
    {
        if ($follower->id === $userId) {
            throw ValidationException::withMessages(['user_id' => ['You cannot follow yourself.']]);
        }

        $follow = new Follow(['follower_id' => $follower->id, 'following_id' => $userId, 'created_at' => Carbon::now()]);

        DB::transaction(function () use ($follow, $follower) {
            if (Follow::query()->insertOrIgnore($follow->getAttributes()) === 0) {
                throw ValidationException::withMessages(['user_id' => ['You are already following this user.']]);
            }

            $this->outbox->add(UserFollowed::ROUTING_KEY, UserFollowed::data($follow, $follower->name));
        });

        return $follow;
    }

    public function unfollow(string $followerId, string $userId): void
    {
        Follow::followedBy($followerId)->where('following_id', $userId)->delete();
    }

    public function followers(string $userId): Builder
    {
        return Follow::followersOf($userId)
            ->select(['follower_id as user_id', 'created_at'])
            ->orderByDesc('created_at')
            ->orderBy('follower_id');
    }

    public function following(string $userId): Builder
    {
        return Follow::followedBy($userId)
            ->select(['following_id as user_id', 'created_at'])
            ->orderByDesc('created_at')
            ->orderBy('following_id');
    }

    public function stats(string $userId, ?string $viewerId): array
    {
        return [
            'followers' => Follow::followersOf($userId)->count(),
            'following' => Follow::followedBy($userId)->count(),
            'is_following' => $viewerId === null
                ? null
                : Follow::followedBy($viewerId)->where('following_id', $userId)->exists(),
        ];
    }

    public function statuses(string $viewerId, array $userIds): array
    {
        $followed = Follow::followedBy($viewerId)
            ->whereIn('following_id', array_unique($userIds))
            ->pluck('following_id')
            ->map(fn (string $id) => strtolower($id))
            ->flip();

        return array_map(fn (string $id) => [
            'user_id' => $id,
            'is_following' => $followed->has(strtolower($id)),
        ], $userIds);
    }
}
