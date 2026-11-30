# Engagement service

Lumen 10 service on port **8003**. Database: `engagement-db` (`engagement_db`, host port 5435). Owner: Tonio.

Ratings, reviews, watchlist, watch history, custom lists and moderation.

## Events

- Publishes: `rating.added`, `review.created`, `review.updated`, `movie.watched`, `list.created`
- Consumes: `user.blocked`, `user.unblocked`, `user.deleted`, `movie.deleted`, `review.analyzed`

Payloads and rules: `docs/events.md`.

## Notes

- One rating and one review per user and movie: changing a rating publishes `rating.added` again with the new score.
- Two separate flags hide a review: `is_hidden` (admin moderation) and `author_blocked` (set by `user.blocked`, cleared by `user.unblocked`). Show a review only when both are false. Public lists have the same `author_blocked` flag.
- User events go through `App\Services\UserDataService`: `UserBlocked` / `UserUnblocked` only change
  `author_blocked` on the user's reviews and lists (never `is_hidden`, and without touching `updated_at`, since it is
  not an edit by the author); `UserDeleted` deletes the user's ratings, reviews, watchlist, history and lists (their
  items go with them by cascade). The consumer runs each handler in one transaction and skips an event id it has
  already processed.
- `MovieDeleted` goes through `App\Services\MovieDataService`: it deletes the movie's ratings, reviews, watchlist and
  history entries and list items; the lists themselves stay.
- Moderation (`/api/admin/reviews`, `App\Http\Controllers\Api\AdminReviewController`): `ReviewService::forAdmin()`
  lists every review (no `visible()` scope) and `setHidden()` changes only `is_hidden` with a query, without touching
  `updated_at`, like `UserDataService`. `AdminReviewResource` extends `ReviewResource` with both flags.
- Review sentiment is not computed here: Intelligence sends it back with `review.analyzed`, stored as `sentiment_label` / `sentiment_score`.
- Admin stats (`GET /api/stats`, `App\Services\StatsService`) are computed with grouped queries on every call, no
  cache. Limits are the constants `TOP` (10), `MIN_RATINGS` (3) and `MOVIE_COUNTS` (200). Tests empty the tables
  inside their transaction first, so local data never changes the numbers.

## Lists

- `App\Services\ListService` does every list query: always reuse it. `listFor($userId, $movieId)` is the owner's own
  lists (with `contains_movie` for the "Add to list" dropdown); `publicLists($search, $movieId)` is every public list of
  a non-blocked author, newest first, with `movie_count` and `first_movie_ids` (the first `COLLAGE_SIZE` = 4 movies, in
  the list's order, for the poster collage). It serves the browse page (`GET /api/lists/public`, optional title search)
  and the movie page's "In lists" (`GET /api/movies/{id}/lists`, task 1328), both through `PublicListResource`.
- Who sees a list: `MovieList::isVisibleTo($userId)`: the owner always, everyone else only when it is public and the
  author is not blocked (`publiclyVisible()` scope). Any other caller gets `404`, like an unknown id, so nobody can
  tell that a private list exists. Only the owner changes or deletes a list, an admin included.
- Adding or removing a movie updates the list's `updated_at`; adding one that is already there is a `422`, removing one
  that is not there is a `204`. Catalog is never called: movie ids are not checked against it.
- `POST /api/lists` publishes `list.created` for public and private lists alike; Social ignores the private ones.

## Models

- `Rating`, `Review`, `WatchlistItem`, `WatchHistoryEntry` and `MovieList` use UUID keys (`HasUuids`); every one keeps
  `user_id` (Identity) and `movie_id` (Catalog) as plain UUIDs, no foreign key (golden rule 2). Each has an
  `ownedBy($userId)` scope.
- `Rating`: one per user and movie (unique), `score` 1–5 with a CHECK.
- `Review`: one per user and movie. `sentiment_label` is the `App\Enums\SentimentLabel` enum (`positive`, `neutral`,
  `negative`, null until Intelligence answers), `sentiment_score` a float. `is_hidden` and `author_blocked` are not
  fillable. `visible()` keeps the reviews shown in public lists (both flags false); `withAuthorScore()` adds the
  author's rating of the same movie as `author_score`.
- `WatchlistItem` (`watchlist`): one per user and movie. `WatchHistoryEntry` (`watch_history`): one row per watch, no
  timestamps of its own, only `watched_at`.
- `MovieList` (`lists`; not `List`, a reserved word in PHP): `is_public` false by default, `author_blocked` not
  fillable. Its movies are `ListItem` rows (`list_movie`: primary key `list_id` + `movie_id`, deleted with the list by
  cascade), through `items()`.
- Only `UserFactory` exists: tests create rows with `forceCreate()` and fixed UUIDs.

## Before coding

Read `docs/lumen.md` (how to write Lumen code here), `docs/api/engagement.md` (this service's endpoints),
`docs/database.md` and its ERD in `docs/erd/engagement-erd.drawio`.

## Running

`composer run dev` runs `composer install` and `php artisan migrate --force`, then starts `php -S 127.0.0.1:8003 -t public` + `php artisan events:consume` + `php artisan events:relay`. Tests: `vendor/bin/phpunit`.
