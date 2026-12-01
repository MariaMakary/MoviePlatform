<?php

namespace App\Enums;

enum ActivityType: string
{
    case Rating = 'rating';
    case Review = 'review';
    case Watched = 'watched';
    case List = 'list';

    public function privacyField(): string
    {
        return match ($this) {
            self::Rating => 'show_ratings',
            self::Review => 'show_reviews',
            self::Watched => 'show_history',
            self::List => 'show_lists',
        };
    }
}
