<?php

namespace App\Services;

use App\Integration\Clients\SentimentClient;
use App\Integration\Events\ReviewAnalyzed;
use App\Models\SentimentResult;
use Illuminate\Support\Facades\DB;
use MoviePlatform\Common\Integration\Outbox;

class SentimentService
{
    public function __construct(private SentimentClient $client, private Outbox $outbox) {}

    public function analyze(string $text): array
    {
        return $this->client->analyze($text);
    }

    public function analyzeReview(string $reviewId, string $body): SentimentResult
    {
        $sentiment = $this->client->analyze($body);

        return DB::transaction(function () use ($reviewId, $sentiment) {
            $result = SentimentResult::updateOrCreate(
                ['review_id' => $reviewId],
                ['label' => $sentiment['label'], 'score' => round($sentiment['score'], 4)],
            );

            $this->outbox->add(ReviewAnalyzed::ROUTING_KEY, ReviewAnalyzed::data($result));

            return $result;
        });
    }
}
