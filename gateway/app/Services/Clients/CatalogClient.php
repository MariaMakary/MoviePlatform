<?php

namespace App\Services\Clients;

class CatalogClient extends BaseClient
{
    protected string $service = 'catalog';

    private const MAX_IDS = 100;

    public function movies(array $ids): array
    {
        $cards = [];

        foreach (array_chunk(array_values($ids), self::MAX_IDS) as $chunk) {
            $cards = [...$cards, ...$this->get('/api/movies', ['ids' => implode(',', $chunk)])['data']];
        }

        return $cards;
    }

    public function movie(string $id): array
    {
        return $this->get('/api/movies/'.rawurlencode($id))['data'];
    }

    public function similar(string $id): array
    {
        return $this->get('/api/movies/'.rawurlencode($id).'/similar')['data'];
    }

    public function popular(int $page = 1): array
    {
        return $this->get('/api/movies/popular', ['page' => $page]);
    }

    public function upcoming(int $page = 1): array
    {
        return $this->get('/api/movies/upcoming', ['page' => $page]);
    }

    public function search(array $filters, int $page = 1): array
    {
        return $this->get('/api/movies/search', [...$filters, 'page' => $page]);
    }

    public function genres(): array
    {
        return $this->get('/api/genres')['data'];
    }

    public function adminMovies(string $query, int $page = 1): array
    {
        return $this->get('/api/admin/movies', array_filter(['q' => $query, 'page' => $page]));
    }

    public function updateMovie(string $id, array $data): array
    {
        return $this->put('/api/admin/movies/'.rawurlencode($id), $data)['data'];
    }

    public function deleteMovie(string $id): void
    {
        $this->delete('/api/admin/movies/'.rawurlencode($id));
    }

    public function importMovie(int $tmdbId): array
    {
        return $this->post('/api/admin/movies/import', ['tmdb_id' => $tmdbId])['data'];
    }

    public function genreMovies(string $genreId, string $sort, int $page = 1): array
    {
        return $this->get('/api/genres/'.rawurlencode($genreId).'/movies', ['sort' => $sort, 'page' => $page]);
    }

    public function person(string $id): array
    {
        return $this->get('/api/people/'.rawurlencode($id))['data'];
    }

    public function genreCounts(array $movieCounts): array
    {
        return $this->post('/api/admin/genre-counts', ['movie_counts' => (object) $movieCounts])['data'];
    }
}
