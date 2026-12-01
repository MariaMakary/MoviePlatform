<?php

namespace App\Integration\Events;

use App\Models\Review;

final class ReviewUpdated
{
    public const ROUTING_KEY = 'review.updated';

    public static function data(Review $review): array
    {
        return ReviewCreated::data($review);
    }
}
