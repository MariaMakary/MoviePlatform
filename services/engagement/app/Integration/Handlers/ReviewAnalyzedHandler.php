<?php

namespace App\Integration\Handlers;

use App\Enums\SentimentLabel;
use App\Models\Review;
use InvalidArgumentException;
use MoviePlatform\Common\Integration\EventHandler;

class ReviewAnalyzedHandler implements EventHandler
{
    public function handle(array $data, array $envelope): void
    {
        $review = Review::find($data['review_id']);

        if ($review === null) {
            return;
        }

        $review->sentiment_label = SentimentLabel::from($data['label']);
        $review->sentiment_score = $this->score($data['score'] ?? null);

        $review->timestamps = false;
        $review->save();
    }

    private function score(mixed $score): float
    {
        if (! is_int($score) && ! is_float($score) || $score < 0 || $score > 1) {
            throw new InvalidArgumentException('ReviewAnalyzed score must be a number from 0 to 1.');
        }

        return round((float) $score, 4);
    }
}
