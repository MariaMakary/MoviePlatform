<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Follow;
use App\Models\Message;
use App\Models\MovieNight;
use App\Models\Participant;
use App\Models\PrivacySetting;
use App\Models\Vote;

class UserDataService
{
    public function setActivityHidden(string $userId, bool $hidden): void
    {
        Activity::where('user_id', $userId)->update(['author_blocked' => $hidden]);
    }

    public function deleteAll(string $userId): void
    {
        MovieNight::where('host_id', $userId)->delete();
        Vote::where('user_id', $userId)->delete();
        Participant::where('user_id', $userId)->delete();
        Message::where('user_id', $userId)->delete();
        Follow::where('follower_id', $userId)->orWhere('following_id', $userId)->delete();
        PrivacySetting::where('user_id', $userId)->delete();
        Activity::where('user_id', $userId)->delete();
    }
}
