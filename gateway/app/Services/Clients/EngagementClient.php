<?php

namespace App\Services\Clients;

class EngagementClient extends BaseClient
{
    private const MAX_IDS = 100;

    protected string $service = 'engagement';

    public function ratingSummary(string $movieId): array
    {
        return $this->get('/api/movies/'.rawurlencode($movieId).'/rating-summary')['data'];
    }

    public function rate(string $movieId, int $score): array
    {
        return $this->post('/api/ratings', ['movie_id' => $movieId, 'score' => $score])['data'];
    }

    public function watchlist(int $page = 1, int $perPage = 20): array
    {
        return $this->get('/api/watchlist', ['page' => $page, 'per_page' => $perPage]);
    }

    public function movieReviews(string $movieId, int $page = 1, int $perPage = 10): array
    {
        return $this->get('/api/movies/'.rawurlencode($movieId).'/reviews', ['page' => $page, 'per_page' => $perPage]);
    }

    public function userReviews(string $userId, int $page = 1, int $perPage = 20): array
    {
        return $this->get('/api/users/'.rawurlencode($userId).'/reviews', ['page' => $page, 'per_page' => $perPage]);
    }

    public function createReview(string $movieId, string $body): array
    {
        return $this->post('/api/reviews', ['movie_id' => $movieId, 'body' => $body])['data'];
    }

    public function updateReview(string $reviewId, string $body): array
    {
        return $this->put('/api/reviews/'.rawurlencode($reviewId), ['body' => $body])['data'];
    }

    public function deleteReview(string $reviewId): void
    {
        $this->delete('/api/reviews/'.rawurlencode($reviewId));
    }

    public function addToWatchlist(string $movieId): array
    {
        return $this->post('/api/watchlist', ['movie_id' => $movieId])['data'];
    }

    public function removeFromWatchlist(string $movieId): void
    {
        $this->delete('/api/watchlist/'.rawurlencode($movieId));
    }

    public function watchlistContains(array $movieIds): array
    {
        return $this->contains('/api/watchlist/contains', $movieIds);
    }

    public function history(int $page = 1, int $perPage = 20): array
    {
        return $this->get('/api/history', ['page' => $page, 'per_page' => $perPage]);
    }

    public function markWatched(string $movieId, ?string $watchedAt = null): array
    {
        return $this->post('/api/history', array_filter(['movie_id' => $movieId, 'watched_at' => $watchedAt]))['data'];
    }

    public function historyContains(array $movieIds): array
    {
        return array_column($this->contains('/api/history/contains', $movieIds), 'watched_at', 'movie_id');
    }

    public function publicLists(?string $search, int $page = 1, int $perPage = 20): array
    {
        return $this->get('/api/lists/public', array_filter(['q' => $search, 'page' => $page, 'per_page' => $perPage]));
    }

    public function movieLists(string $movieId, int $page = 1, int $perPage = 20): array
    {
        return $this->get('/api/movies/'.rawurlencode($movieId).'/lists', ['page' => $page, 'per_page' => $perPage]);
    }

    public function lists(int $page = 1, int $perPage = 20, ?string $movieId = null): array
    {
        return $this->get('/api/lists', array_filter(['page' => $page, 'per_page' => $perPage, 'movie_id' => $movieId]));
    }

    public function userLists(string $userId, int $page = 1, int $perPage = 20): array
    {
        return $this->get('/api/users/'.rawurlencode($userId).'/lists', ['page' => $page, 'per_page' => $perPage]);
    }

    public function list(string $listId): array
    {
        return $this->get('/api/lists/'.rawurlencode($listId))['data'];
    }

    public function createList(array $data): array
    {
        return $this->post('/api/lists', $data)['data'];
    }

    public function updateList(string $listId, array $data): array
    {
        return $this->put('/api/lists/'.rawurlencode($listId), $data)['data'];
    }

    public function deleteList(string $listId): void
    {
        $this->delete('/api/lists/'.rawurlencode($listId));
    }

    public function addToList(string $listId, string $movieId): array
    {
        return $this->post('/api/lists/'.rawurlencode($listId).'/movies', ['movie_id' => $movieId])['data'];
    }

    public function removeFromList(string $listId, string $movieId): void
    {
        $this->delete('/api/lists/'.rawurlencode($listId).'/movies/'.rawurlencode($movieId));
    }

    public function adminReviews(array $filters, int $page = 1, int $perPage = 20): array
    {
        if (isset($filters['hidden'])) {
            $filters['hidden'] = $filters['hidden'] ? 'true' : 'false';
        }

        return $this->get('/api/admin/reviews', [...array_filter($filters, fn ($value) => $value !== null && $value !== ''), 'page' => $page, 'per_page' => $perPage]);
    }

    public function hideReview(string $reviewId): array
    {
        return $this->patch('/api/admin/reviews/'.rawurlencode($reviewId).'/hide')['data'];
    }

    public function unhideReview(string $reviewId): array
    {
        return $this->patch('/api/admin/reviews/'.rawurlencode($reviewId).'/unhide')['data'];
    }

    public function adminDeleteReview(string $reviewId): void
    {
        $this->delete('/api/admin/reviews/'.rawurlencode($reviewId));
    }

    private function contains(string $path, array $movieIds): array
    {
        $found = [];

        foreach (array_chunk(array_values(array_unique($movieIds)), self::MAX_IDS) as $chunk) {
            $found = [...$found, ...$this->get($path, ['ids' => implode(',', $chunk)])['data']];
        }

        return $found;
    }

    public function stats(): array
    {
        return $this->get('/api/stats')['data'];
    }
}
