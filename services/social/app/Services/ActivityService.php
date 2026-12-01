<?php

namespace App\Services;

use App\Enums\ActivityType;
use App\Models\Activity;
use App\Models\Follow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ActivityService
{
    public const EXCERPT_LENGTH = 280;

    public const ACTIVE_DAYS = 7;

    public const ACTIVE_LIMIT = 8;

    public function record(string $event, array $data, array $envelope): void
    {
        $at = Carbon::parse($envelope['occurred_at'] ?? 'now')->utc();

        match ($event) {
            'RatingAdded' => $this->rated($data, $envelope['id'], $at),
            'ReviewCreated' => $this->reviewCreated($data, $envelope['id'], $at),
            'ReviewUpdated' => $this->reviewUpdated($data, $envelope['id'], $at),
            'MovieWatched' => $this->create(ActivityType::Watched, $envelope['id'], $data['user_id'], $data['movie_id'], $data['movie_id'], ['watched_at' => $data['watched_at'] ?? null], $at),
            'ListCreated' => $this->listCreated($data, $envelope['id'], $at),
            default => null,
        };
    }

    public function feedFor(string $userId): Builder
    {
        return Activity::allowedByPrivacy()
            ->authorNotBlocked()
            ->whereIn('activities.user_id', Follow::followedBy($userId)->select('following_id'))
            ->newestFirst();
    }

    public function ofUser(string $userId, ?string $viewerId): Builder
    {
        $query = $viewerId === $userId ? Activity::query() : Activity::allowedByPrivacy();

        return $query->authorNotBlocked()->where('activities.user_id', $userId)->newestFirst();
    }

    public function mostActive(string $exceptUserId): array
    {
        return Activity::allowedByPrivacy()
            ->authorNotBlocked()
            ->where('activities.created_at', '>=', Carbon::now()->subDays(self::ACTIVE_DAYS))
            ->where('activities.user_id', '!=', $exceptUserId)
            ->toBase()
            ->select('activities.user_id')
            ->selectRaw('count(*) as activities')
            ->groupBy('activities.user_id')
            ->orderByDesc('activities')
            ->orderBy('activities.user_id')
            ->limit(self::ACTIVE_LIMIT)
            ->get()
            ->map(fn (object $row) => ['user_id' => $row->user_id, 'activities' => (int) $row->activities])
            ->all();
    }

    public function removeMovie(string $movieId): void
    {
        Activity::where('movie_id', $movieId)->delete();
    }

    private function rated(array $data, string $eventId, Carbon $at): void
    {
        $existing = $this->find(ActivityType::Rating, $data['rating_id']);

        if ($existing !== null) {
            $existing->update(['data' => ['score' => (int) $data['score']], 'created_at' => $at]);

            return;
        }

        $this->create(ActivityType::Rating, $eventId, $data['user_id'], $data['rating_id'], $data['movie_id'], ['score' => (int) $data['score']], $at);
    }

    private function reviewCreated(array $data, string $eventId, Carbon $at): void
    {
        $this->create(ActivityType::Review, $eventId, $data['user_id'], $data['review_id'], $data['movie_id'], ['excerpt' => $this->excerpt($data['body'])], $at);
    }

    private function reviewUpdated(array $data, string $eventId, Carbon $at): void
    {
        $existing = $this->find(ActivityType::Review, $data['review_id']);

        if ($existing !== null) {
            $existing->update(['data' => ['excerpt' => $this->excerpt($data['body'])]]);

            return;
        }

        $this->reviewCreated($data, $eventId, $at);
    }

    private function listCreated(array $data, string $eventId, Carbon $at): void
    {
        if (($data['is_public'] ?? false) === true) {
            $this->create(ActivityType::List, $eventId, $data['user_id'], $data['list_id'], null, ['title' => $data['title']], $at);
        }
    }

    private function create(ActivityType $type, string $eventId, string $userId, string $subjectId, ?string $movieId, array $data, Carbon $at): void
    {
        Activity::firstOrCreate(['event_id' => $eventId], [
            'user_id' => $userId, 'type' => $type, 'subject_id' => $subjectId, 'movie_id' => $movieId, 'data' => $data, 'created_at' => $at,
        ]);
    }

    private function find(ActivityType $type, string $subjectId): ?Activity
    {
        return Activity::where('type', $type)->where('subject_id', $subjectId)->first();
    }

    private function excerpt(string $body): string
    {
        return Str::limit(trim($body), self::EXCERPT_LENGTH);
    }
}
