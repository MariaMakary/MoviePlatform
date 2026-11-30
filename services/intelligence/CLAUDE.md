# Intelligence service

Lumen 10 service on port **8005**. Database: `intelligence-db` (`intelligence_db`, host port 5437). Owner: Joe.

Recommendations, review sentiment, weather and calendar.

## Events

- Publishes: `review.analyzed`
- Consumes: `user.genres_updated`, `user.deleted`, `movie.deleted`, `rating.added`, `review.created`, `review.updated`, `movie.watched`

Payloads and rules: `docs/events.md`.

## Notes

- External APIs only through Clients in `app/Integration/Clients`: Azure AI Language for sentiment
  (`secret('azure_language_key')`), Open-Meteo and OpenStreetMap Nominatim for weather (no key).
- Cache: Redis (`illuminate/redis` + `predis/predis`, `CACHE_DRIVER=redis` in `.env`); tests use the `array` cache
  (`phpunit.xml`).

## Weather

- `WeatherClient::current($lat, $lon)` returns `['icon_code' => int, 'phrase' => string, 'temp' => float, 'city' => ?string]`.
- Weather: Open-Meteo `/v1/forecast?current=temperature_2m,weather_code` (°C). `icon_code` is the WMO weather code,
  `phrase` its English text from the `WeatherCode` enum.
- City: Open-Meteo has none, so Nominatim reverse geocoding gives it (`city`, else `town`, `village` or `municipality`,
  in English; `null` when there is none). Nominatim allows one request a second and wants an identifying
  `User-Agent`, set in `config/services.php`.
- Coordinates are rounded to 2 decimals (about 1 km), so nearby users share one call: the weather is cached 30 minutes,
  the city 7 days, in two separate cache entries.
- Any Open-Meteo failure (timeout, 4xx/429, 5xx, unexpected answer, unknown weather code) throws `WeatherUnavailable`
  (`HttpException(503)`) and is not cached.
- A Nominatim failure (same cases) only loses the city: `city` is `null`, a warning is logged and nothing is cached,
  so the next call asks again (task 1335). A place with no name is cached like a city.
- Why these APIs: both are free with no key or billing account. Azure Maps was tried first, but Azure for Students
  offers it in none of its allowed regions; OpenWeatherMap was dropped to avoid another key.
- `GET /api/suggestions/weather` (`WeatherSuggestionService`):
  - `WeatherCondition::fromCode()` sorts the WMO code into `clear`, `clouds`, `rain`, `storm` or `snow` (unknown →
    `clouds`); `genres()` gives that condition's genres.
  - `CatalogClient::discover()` asks Catalog's `GET /api/internal/discover` for 10 movies.
  - Weather down → `WeatherUnavailable`, Catalog down → `ServiceUnavailable`: both answer 503.
  - The task was written for Azure Maps icon codes; the same five conditions come from WMO codes instead.

## Sentiment

- `SentimentClient::analyze($text)` returns `['label' => SentimentLabel, 'score' => float]`: the highest of Azure's
  three confidence scores, so Azure's `mixed` answer never reaches us.
- One free F0 resource for the team (`kaia-language`, UAE North): 5,000 texts a month, one text = up to 1,000
  characters. Reviews are cut at 1,000 characters (`MAX_CHARACTERS`) and analyzed as English. Past the limit Azure
  refuses calls (403/429) instead of charging. (Hugging Face was dropped: its free accounts no longer get credits.)
- Any failure (timeout, bad key, limit, refused document) throws `SentimentUnavailable` (`HttpException(503)`): in the
  consumer the event retries, then goes to the DLQ; in `POST /api/sentiment/analyze` (admin only) it answers 503. The
  log never holds the key or the review text.
- `AnalyzeReviewHandler` handles `ReviewCreated` and `ReviewUpdated` (both carry the current text) through
  `SentimentService::analyzeReview()`:
  - one `sentiment_results` row per review (`updateOrCreate` on the unique `review_id`, Engagement's `reviews.id`, no
    foreign key), so an edit replaces the result;
  - it runs inside the consumer's transaction, so `ReviewAnalyzed` is published with `DB::afterCommit`;
  - tests: the test's own transaction never commits, so `SentimentTest` swaps in a transaction manager that treats
    getting back to level 1 as the commit.

## Recommendations

- Recomputed **only in the background**: the `RatingAdded`, `MovieWatched` and `UserGenresUpdated` handlers update the
  taste profile, then call `RecommendationService::refreshAfterCommit($userId)`, which runs `recompute()` with
  `DB::afterCommit` and only logs a warning if it fails.
- One recompute is about 38 Catalog calls (some reach TMDB), so never recompute in a request:
  `GET /api/recommendations/{userId}` only reads the stored rows (`stored()`); the Gateway gives up after 3 seconds.
- Tests that need the recompute swap in the transaction manager of `RecommendationRefreshTest`, like `SentimentTest`.
- `MovieDeleted`: removes the movie from every user's `seen_movie_ids` (one SQL update with the jsonb `-` operator;
  `jsonb_exists` instead of `?`, which PDO reads as a placeholder) and deletes its recommendations. Genre and people
  weights stay: they describe the user's taste, not the movie.
- `UserDeleted`: deletes the user's taste profile and recommendations. Neither handler calls Catalog.

## Catalog calls

- Movie details come only from Catalog's `/api/internal/*` routes with `X-Service-Token`, never from its database.
- Every call is a method of the one `CatalogClient` (built on `InternalClient`, `CATALOG_URL`):
  - `discover()` by genre names (weather suggestions);
  - `discoverByGenreIds()`, `similar()`, `movies()` and `genreIdsByName()` (recommendation scoring);
  - `movieFeatures()` (taste profiles): `null` when Catalog answers 404 (the movie was deleted; `similar()` then
    gives `[]`).
- Catalog down throws `ServiceUnavailable`, so an event retries and then goes to the DLQ.

## Before coding

Read `docs/lumen.md` (how to write Lumen code here), `docs/api/intelligence.md` (this service's endpoints),
`docs/database.md` and its ERD in `docs/erd/intelligence-erd.drawio`.

## Running

`composer run dev` runs `composer install` and `php artisan migrate --force`, then starts `php -S 127.0.0.1:8005 -t public` + `php artisan events:consume`. Tests: `vendor/bin/phpunit`.
