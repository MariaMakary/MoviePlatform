<?php

namespace App\Services;

use App\Integration\Clients\CatalogClient;
use App\Models\UserTasteProfile;
use Illuminate\Support\Facades\DB;

class TasteProfileService
{
    private const NEUTRAL_SCORE = 3;

    private const WATCHED_WEIGHT = 1;

    public function __construct(private CatalogClient $catalog) {}

    public function rated(string $userId, string $movieId, int $score): void
    {
        $profile = $this->lockedProfile($userId);
        $seen = $profile->seen_movie_ids;
        $lastScore = $seen[$movieId] ?? null;

        $delta = ($score - self::NEUTRAL_SCORE) - ($lastScore === null ? 0 : $lastScore - self::NEUTRAL_SCORE);

        if ($delta !== 0 && ! $this->addToMovieFeatures($profile, $movieId, $delta)) {
            return;
        }

        $profile->seen_movie_ids = [...$seen, $movieId => $score];
        $profile->save();
    }

    public function watched(string $userId, string $movieId): void
    {
        $profile = $this->lockedProfile($userId);

        if (array_key_exists($movieId, $profile->seen_movie_ids)) {
            return;
        }

        if (! $this->addToMovieFeatures($profile, $movieId, self::WATCHED_WEIGHT)) {
            return;
        }

        $profile->seen_movie_ids = [...$profile->seen_movie_ids, $movieId => null];
        $profile->save();
    }

    public function setFavoriteGenres(string $userId, array $genreIds): void
    {
        $profile = $this->lockedProfile($userId);
        $profile->favorite_genre_ids = array_values(array_unique($genreIds));
        $profile->save();
    }

    public function forgetMovie(string $movieId): void
    {
        DB::update(
            'update user_taste_profiles set seen_movie_ids = seen_movie_ids - ?::text where jsonb_exists(seen_movie_ids, ?)',
            [$movieId, $movieId],
        );
    }

    public function forgetUser(string $userId): void
    {
        UserTasteProfile::where('user_id', $userId)->delete();
    }

    private function lockedProfile(string $userId): UserTasteProfile
    {
        return UserTasteProfile::where('user_id', $userId)->lockForUpdate()->first()
            ?? UserTasteProfile::create(['user_id' => $userId]);
    }

    private function addToMovieFeatures(UserTasteProfile $profile, string $movieId, int $weight): bool
    {
        $features = $this->catalog->movieFeatures($movieId);

        if ($features === null) {
            return false;
        }

        $profile->genre_weights = $this->addWeight($profile->genre_weights, $features['genre_ids'], $weight);
        $profile->people_weights = $this->addWeight(
            $profile->people_weights,
            array_unique([...$features['cast_ids'], ...$features['director_ids']]),
            $weight,
        );

        return true;
    }

    private function addWeight(array $weights, array $ids, int $weight): array
    {
        foreach ($ids as $id) {
            $weights[$id] = ($weights[$id] ?? 0) + $weight;

            if ($weights[$id] === 0) {
                unset($weights[$id]);
            }
        }

        return $weights;
    }
}
