<?php

namespace App\Services;

use Illuminate\Support\Collection;
use MoviePlatform\Common\MovieNights\MovieNightStatus;
use MoviePlatform\Common\MovieNights\ParticipantStatus;

class MovieNightSchedule
{
    public static function split(array $nights, ?string $userId): array
    {
        [$past, $coming] = collect($nights)->partition(fn (array $night) => DisplayTime::fromService($night['scheduled_at'])->isPast());

        [$invitations, $upcoming] = $coming->partition(fn (array $night) => self::isInvitation($night, $userId));

        return [
            'invitations' => $invitations->values(),
            'upcoming' => $upcoming->values(),
            'past' => $past->reverse()->values(),
        ];
    }

    public static function going(Collection $upcoming, ?string $userId): Collection
    {
        return $upcoming->filter(fn (array $night) => MovieNightStatus::tryFrom($night['status']) !== MovieNightStatus::Cancelled
            && ($night['host_id'] === $userId || ParticipantStatus::tryFrom($night['my_status']) === ParticipantStatus::Accepted))->values();
    }

    private static function isInvitation(array $night, ?string $userId): bool
    {
        return $night['host_id'] !== $userId
            && ParticipantStatus::tryFrom($night['my_status']) === ParticipantStatus::Pending
            && MovieNightStatus::tryFrom($night['status']) === MovieNightStatus::Open;
    }
}
