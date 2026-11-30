<?php

namespace Tests;

use App\Models\ListItem;
use App\Models\MovieList;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Lumen\Testing\DatabaseTransactions;

/** GET /api/movies/{id}/lists: the public lists containing a movie (task 1328). */
class MovieListsApiTest extends TestCase
{
    use DatabaseTransactions;

    private const AUTHOR = '0193a7c0-1111-7aaa-8bbb-000000000001';

    private string $movie;

    protected function setUp(): void
    {
        parent::setUp();

        // A movie id of its own, so lists already in the local engagement-db never match.
        $this->movie = (string) Str::uuid();
    }

    private function list(string $title, array $attributes = [], bool $withMovie = true): MovieList
    {
        $list = MovieList::forceCreate(array_merge([
            'user_id' => self::AUTHOR, 'title' => $title, 'description' => null, 'is_public' => true,
        ], $attributes));

        if ($withMovie) {
            ListItem::forceCreate(['list_id' => $list->id, 'movie_id' => $this->movie]);
        }

        return $list;
    }

    private function lists(array $query = []): array
    {
        $this->get("/api/movies/{$this->movie}/lists".($query === [] ? '' : '?'.http_build_query($query)));

        return json_decode($this->response->getContent(), true);
    }

    public function test_a_guest_gets_the_public_lists_containing_the_movie_newest_first(): void
    {
        Carbon::setTestNow('2026-11-10T10:00:00Z');
        $older = $this->list('Weekend rewatches');
        ListItem::forceCreate(['list_id' => $older->id, 'movie_id' => (string) Str::uuid()]);
        Carbon::setTestNow('2026-11-12T10:00:00Z');
        $newer = $this->list('Best superhero films');
        Carbon::setTestNow();
        $this->list('Without this movie', withMovie: false);

        $body = $this->lists();

        $this->seeStatusCode(200);
        $this->assertSame([$newer->id, $older->id], array_column($body['data'], 'id'));
        $this->assertSame(2, $body['data'][1]['movie_count']);
        $this->assertSame([$this->movie], $body['data'][0]['first_movie_ids']);
        $this->assertSame(['current_page' => 1, 'last_page' => 1, 'total' => 2], $body['meta']);
    }

    public function test_private_lists_and_lists_of_blocked_authors_are_never_returned(): void
    {
        $public = $this->list('Public');
        $this->list('Private', ['is_public' => false]);
        $this->list('Blocked author', ['author_blocked' => true]);

        $this->assertSame([$public->id], array_column($this->lists()['data'], 'id'));
    }

    public function test_it_is_paginated(): void
    {
        foreach (range(1, 3) as $i) {
            $this->list("List $i");
        }

        $body = $this->lists(['per_page' => 2, 'page' => 2]);

        $this->assertCount(1, $body['data']);
        $this->assertSame(['current_page' => 2, 'last_page' => 2, 'total' => 3], $body['meta']);
    }

    public function test_no_list_gives_an_empty_page(): void
    {
        $this->assertSame([], $this->lists()['data']);
        $this->seeStatusCode(200);
    }

    public function test_an_invalid_movie_id_is_refused(): void
    {
        $this->get('/api/movies/not-a-uuid/lists')->seeStatusCode(422);
        $this->seeJsonStructure(['errors' => ['movie_id']]);
    }
}
