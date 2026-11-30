# Catalog service

Lumen 10 service on port **8002**. Database: `catalog-db` (`catalog_db`, host port 5434). Owner: Joy.

TMDB integration, the local movie database, search, genres and people.

## Events

- Publishes: `movie.deleted`
- Consumes: nothing

Payloads and rules: `docs/events.md`.

## Notes

- TMDB is called only from a Client in `app/Integration/Clients`, with the key from `secret('tmdb_api_key')`. TMDB responses are cached in Redis.
- Every other service references a movie by Catalog's own `movies.id` (UUID), never by `tmdb_id`.
- Other services read movie data through `/api/internal/*` routes protected by the `service` middleware (`X-Service-Token`).

## Before coding

Read `docs/lumen.md` (how to write Lumen code here), `docs/api/catalog.md` (this service's endpoints),
`docs/database.md` and its ERD in `docs/erd/catalog-erd.drawio`.

## Running

`composer run dev` runs `composer install` and `php artisan migrate --force`, then starts `php -S 127.0.0.1:8002 -t public` and `php artisan events:relay` (it only publishes events, through its outbox). Tests: `vendor/bin/phpunit`.
The tests use the real `catalog-db` (CHECK constraints, full-text index, cascades), so run `docker compose up -d` and
`composer run dev` once first (it applies the migrations). They use `DatabaseTransactions`, so they leave no rows behind.

## TMDB

`App\Integration\Clients\TmdbClient` is the only code that calls TMDB (`en-US`, 5-second timeout). The key comes from
`secret('tmdb_api_key')` in `config/services.php`: either the v3 "API Key" (sent as `api_key`) or the "API Read Access
Token" (starts with `eyJ`, sent as `Authorization: Bearer`).

| Method | Returns (our column names, ready to save) |
|---|---|
| `popular($page)`, `upcoming($page)`, `search($query, $page)`, `discover($genreTmdbId, $year, $page)` | `['results' => [['movie' => […], 'genre_tmdb_ids' => […]]], 'page', 'total_pages', 'total_results']`. `upcoming` asks for `TMDB_REGION` (default `US`): without a region TMDB's `release_date` is the first release anywhere, usually already past. |
| `similar($tmdbId)` | the same list shape: TMDB's first page of recommendations (`/movie/{id}/recommendations`), or of similar movies (`/movie/{id}/similar`) when there are none (task 1333); cached together under `tmdb:similar:<tmdb_id>`; empty when TMDB doesn't know the movie |
| `movie($tmdbId)` | `['movie' => […incl. runtime, trailer_key], 'genres' => [['tmdb_id', 'name']], 'cast' => [['person' => […], 'character', 'cast_order']] (top 20), 'directors' => [['person' => […]]]]`, or `null` if TMDB has no such movie |
| `person($tmdbId)` | `['person' => […incl. biography, birthday], 'movies' => [['movie' => […], 'genre_tmdb_ids', 'role' (CreditRole), 'character']]]` (movies only, cast and director), or `null` |
| `genres()` | `[['tmdb_id', 'name']]` |

Any other TMDB error or timeout throws `TmdbUnavailable`, which the API returns as `503 {"message": "TMDB is
unavailable."}`. The key never reaches a log or a response: errors are logged with the path and status only.

### List cache

The list methods (`popular`, `upcoming`, `search`, `discover`, `similar`) cache their result in Redis for 2 hours
(`TmdbClient::LIST_CACHE_HOURS`), so every caller gets it and repeated page views stay under TMDB's rate limit. Keys
look like `tmdb:popular:page:1`, `tmdb:upcoming:US:page:1`, `tmdb:search:<sha1 of the lowercased query>:page:1`,
`tmdb:discover:genre:878:year:any:page:1` and `tmdb:similar:<tmdb_id>`, all under the cache tag `tmdb`. A failed call
is not cached. `movie()`,
`person()` and `genres()` are not cached: details live in the database (7-day re-sync in `MovieService`).

`php artisan catalog:clear-cache` forgets only the `tmdb` tagged lists (it never flushes the whole Redis database, which
other projects share). Redis is set up with `Illuminate\Redis\RedisServiceProvider` in `bootstrap/app.php`, the
`predis` client and `CACHE_DRIVER=redis` in `.env` (see `.env.example`). Tests use the `array` cache (`phpunit.xml`).

## Filling the database from TMDB

Each laptop has its own `catalog-db`, so run this once (needs your key in `secrets/tmdb_api_key`):

```powershell
php artisan catalog:sync-genres          # all TMDB genres (19)
php artisan catalog:sync-popular 5       # 5 pages × 20 = 100 popular movies, with cast, directors and trailer
```

Both are safe to run again: they update instead of duplicating. `App\Services\MovieSyncService::sync($tmdbId)`
upserts one movie by `tmdb_id`: its fields, genres, top 15 cast, director(s), trailer key and `synced_at`. A movie with
`is_edited = true` keeps its fields and genres (only `synced_at` and the credits change). Credits are upserted on
UNIQUE (`movie_id`, `person_id`, `role`); a credit that left TMDB's top 15 is removed. If TMDB is down, the commands
print "TMDB is unavailable." and exit with code 1; movies saved before the error are kept.

## Admin

`App\Services\AdminMovieService` (routes under `/api/admin/movies`, `jwt` + `admin` middleware): list with a title
search (`ilike`), edit (sets `is_edited = true`, which `MovieSyncService::sync` already respects), delete (publishes
`MovieDeleted` through the outbox in the same transaction; genres and credits go with the cascade) and import
(`MovieSyncService::sync`, `422` if the `tmdb_id` is already in the database). Tests sign tokens with the test keys in
`tests/Fixtures/jwt` and read what is published from the outbox (`InteractsWithOutbox`).

`App\Services\GenreStatsService` (`POST /api/admin/genre-counts`, admin) sums `{movie_id: count}` per genre name
through `movie_genre`: a movie counts for each of its genres, unknown ids are skipped. It never calls Engagement: the
Gateway brings the counts.

## Models

`Movie`, `Genre`, `Person` (table `people`) with factories in `database/factories`. Credits live in `movie_person`
through the `Credit` pivot (its own UUID `id`): use `$movie->cast()` (ordered by `cast_order`, with `character`) and
`$movie->directors()`. They set `role` on attach, so `$movie->cast()->attach($personId, ['character' => …,
'cast_order' => 0])` is all you need.

A credit's role is the enum `App\Enums\CreditRole` (`Cast = 'cast'`, `Director = 'director'`), cast on the `Credit`
pivot: `$movie->cast()->first()->pivot->role` and the pivot of `$person->movies()` are `CreditRole` cases, so compare
with `=== CreditRole::Director`. Never write `'cast'` or `'director'` in code: use the case, and `->value` only where
the model is bypassed (`DB::table('movie_person')`, string keys). The `movie_person` column stays `varchar` with its
CHECK (`docs/database.md`).
