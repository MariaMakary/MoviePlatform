# movieplatform/common

Technical code shared by the Gateway (Laravel 12) and the 6 services (Lumen 10). Business logic, models and database
access never go here (CLAUDE.md, golden rule 9).

## How a project loads it

Each project requires it as a local Composer package:

```json
"repositories": [{ "type": "path", "url": "../../packages/common" }],
"require": { "movieplatform/common": "^1.0" }
```

(The Gateway uses `../packages/common`.) Composer links the folder into `vendor/movieplatform/common`, so changes here
are picked up by every project without copying files.

- **Lumen services** register the provider in `bootstrap/app.php`:
  `$app->register(MoviePlatform\Common\CommonServiceProvider::class);`
- **The Gateway** (Laravel) finds it automatically through package discovery.

## Contents

| | |
|---|---|
| `src/secret.php` | `secret('name', $default)`: trimmed content of `<SECRETS_DIR>/<name>` (default `/run/secrets`, relative paths resolved from the project folder), or `env('NAME')` when the file is missing or empty. Only call it from `config/*.php`. |
| `src/CommonServiceProvider.php` | Registers the `jwt` guard and the `jwt`, `admin` and `service` route middleware, in Lumen and in Laravel, and the event consumer's commands and migration in consuming services. In Lumen only, it also registers the `throttle` route middleware and adds `ThrottleRequests` to every route (the Gateway keeps Laravel's own `throttle`). |
| `src/Http/Middleware/VerifyJwt.php` | Middleware `jwt`: no valid token → `401 {"message": "Unauthenticated."}`; otherwise `$request->user()` is the `JwtUser`. |
| `src/Http/Middleware/EnsureAdmin.php` | Middleware `admin`, always after `jwt` (`['middleware' => ['jwt', 'admin']]`): role not `admin` → `403 {"message": "This action is unauthorized."}`. |
| `src/Http/Middleware/ThrottleRequests.php` | Middleware `throttle:<name>` (task 1287) with the limits of `config('throttle.<name>')`: `attempts` in `minutes`, counted `by` `user` (the JWT `sub`; a request without a valid token is not limited, since the Gateway limits guests per IP) or `email` (the request's lowercase `email`, else the IP), and `clear_on_success` (a 2xx resets the counter). Over the limit: `429 {"message": "Too many attempts. Try again in N seconds."}` with `Retry-After`. Every service route gets `api` (`config/throttle.php`: 60 per minute per user); a service adds its own names in its `config/throttle.php` (Identity: the auth endpoints, per email). Counters live in the cache (Redis). |
| `src/Http/Middleware/VerifyServiceToken.php` | Middleware `service`, for `/api/internal/*` routes only: `X-Service-Token` header must equal the `service_token` secret, otherwise `401 {"message": "Unauthenticated."}`. An empty or missing secret rejects every call. |
| `src/Auth/JwtDecoder.php` | Verifies a token with Identity's public key: RS256 only, 30 s leeway, required claims `sub`, `role` (`user` or `admin`), `name`, `exp`. |
| `src/Auth/JwtUser.php` | The authenticated user from the token: `id`, `role` (a `Role`), `name`, `isAdmin()`. |
| `src/Auth/Role.php` | `enum Role: string` with `Role::User` (`'user'`) and `Role::Admin` (`'admin'`), the only values of the token's `role` claim and of Identity's `users.role`. Compare with `Role::Admin`, never with the string. |
| `src/Notifications/NotificationType.php` | `enum NotificationType: string` with `Welcome` (`'welcome'`), `NewFollower` (`'new_follower'`), `MovieNightInvite` (`'movie_night_invite'`), `MovieNightInviteAnswered` (`'movie_night_invite_answered'`) and `MovieNightFinalized` (`'movie_night_finalized'`), the only values of Notification's `notifications.type`. Notification creates notifications with it; the Gateway maps it to the page a notification opens (`NotificationType::tryFrom()`, so a type it does not know yet gives no link). Compare with the case, never with the string. |
| `src/MovieNights/MovieNightStatus.php` | `enum MovieNightStatus: string` with `Open` (`'open'`), `Finalized` (`'finalized'`) and `Cancelled` (`'cancelled'`), the only values of Social's `movie_nights.status`. Social casts the column with it; the Gateway reads a night's `status` with `MovieNightStatus::from()`. |
| `src/MovieNights/ParticipantStatus.php` | `enum ParticipantStatus: string` with `Pending` (`'pending'`), `Accepted` (`'accepted'`) and `Declined` (`'declined'`), the only values of Social's `participants.status` and of a night's `my_status`. Used by Social and the Gateway. |
| `src/Seeding/DemoData.php` | The demo data of `seeds/demo.json` for each service's `DemoSeeder` (task 1289). `DemoData::load()` refuses to run when `APP_ENV=production`, then reads the file (from `base_path('../../seeds/demo.json')`, or the path given). Read it like an array (`$demo['ratings']`, read-only); `user(n)` / `userId(n)` (the file's users are numbered from 1), `userIds()`, `movieId('inception')`, `genreId('drama')`, and `DemoData::at($time)` for a time in UTC. Only reads the file: each seeder writes its own database. |
| `config/jwt.php` | `public_key_path` (`JWT_PUBLIC_KEY_PATH`) and `leeway` defaults, merged with the project's own `config/jwt.php`. |
| `config/internal.php` | `service_token`, read with `secret('service_token')` (file `secrets/service_token`, the same value in every service); `services`, each service's base URL (`IDENTITY_URL` … `NOTIFICATION_URL`, default `http://127.0.0.1:8001` … `8006`); `timeout` (3 s) for `InternalClient`. |
| `src/Integration/InternalClient.php` | Service-to-service calls (below). `InternalClient::to('catalog')->get($path, $query)` or `->post($path, $data)`: sends `X-Service-Token`, 3 s timeout, retries a `GET` twice on connection errors only, returns the decoded JSON (`null` for 204 and for **404**, so the caller decides what "not found" means). A connection error, a timeout or a 5xx throws `ServiceUnavailable`; any other 4xx throws `InternalRequestFailed`. |
| `src/Exceptions/InternalRequestFailed.php` | The other service answered a 4xx other than 404 (401, 403, 422…): the call itself is wrong, the service is up. Carries `$service` and `$status`; renders as `500 {"message": "Server error."}`, so the other service's message never reaches a client (it is logged as a warning). |
| `src/Exceptions/ServiceUnavailable.php` | `HttpException` 503 `"<Service> is unavailable."`, with the service's name in `$service`. Thrown by `InternalClient`; `JsonExceptionRenderer` answers it as `503 {"message": …}`, so an endpoint that calls another service needs no try/catch to give a 503. |
| `src/Integration/Outbox.php` | `add($routingKey, $data)` (task 1319): writes the event into the service's `outbox` table and returns its envelope (`id` = the row id). Must run inside the transaction that saves the data, otherwise it throws `LogicException`. This is what business code calls; never RabbitMQ directly. |
| `src/Integration/OutboxRelay.php`, `src/Console/RelayEvents.php` | `php artisan events:relay` (`--once` to send what is waiting and stop): sends the unpublished rows in `position` order (`FOR UPDATE SKIP LOCKED`, 100 per batch) with publisher confirms, sets `published_at`, and on the first failure stops the batch, adds 1 to `attempts`, saves `last_error`, closes the connection and retries 5 s later. Every hour it deletes published rows older than 7 days (`prune()`). Registered, with the `outbox` migration (`database/outbox`), only in a service whose `config/events.php` has `'outbox' => true`. |
| `src/Testing/InteractsWithOutbox.php` | Test trait: `emptyOutbox()` in `setUp` (inside the test transaction, so local rows never count) and `outboxEvents()`: `[routing key, envelope]` pairs in the order they were written. |
| `src/Integration/EventPublisher.php` | Used by the relay. `send($routingKey, $envelope, confirm: true)` sends an envelope, persistent, to the `movieplatform.events` exchange and waits for RabbitMQ's confirm (5 s); `envelope($routingKey, $data, $id, $occurredAt)` builds the envelope of `docs/events.md` (`event` from the routing key, `occurred_at` in UTC); `publish()` does both at once, without the outbox. |
| `src/Integration/RabbitMqConnection.php` | One connection per process, opened on first use; declares the exchange (topic, durable). Shared by the publisher and the consumer. |
| `src/Integration/EventHandler.php` | Interface every event handler implements: `handle(array $data, array $envelope): void`. |
| `src/Integration/EventConsumer.php` | Declares the service's queue `<service>.events` (dead-lettering to `<service>.events.dlq`) and its bindings from `config/events.php`, consumes with prefetch 10 and manual acks. Per message: not JSON or no uuid `id` → DLQ; no handler → ack; `id` already in `processed_events` → ack; otherwise runs the handler in a transaction that also inserts into `processed_events`, retrying 3 times before rejecting to the DLQ. |
| `src/Console/ConsumeEvents.php`, `src/Console/ReplayDeadLetters.php` | `php artisan events:consume` and `php artisan events:replay-dlq`. Registered, together with the `processed_events` migration, only in a service whose `config/events.php` has a `queue`. |
| `database/migrations/…_create_processed_events_table.php` | `processed_events`: `event_id` (uuid, primary key), `event` (varchar 100), `processed_at` (timestamp), as in the ERDs. |
| `src/Http/Controllers/HealthController.php` | `GET /api/health` (route it with `'\MoviePlatform\Common\Http\Controllers\HealthController'` in Lumen): `200` when everything is ok, `503` otherwise, body `{status, service, database, rabbitmq}` (`docs/api/conventions.md`, section 9). |
| `src/Health/HealthCheck.php` | Runs the checks: `select 1` on a temporary copy of the default database connection, then an AMQP connect and close (`AmqpConnector`). Each check times out after 2 s; a failure answers `fail` and logs the real error (class and message only, no stack trace) as a warning, never in the response. |
| `src/Testing/FakesHealthDependencies.php` | Test trait: `fakeDatabase(bool $up)` (in-memory SQLite, or a missing file) and `fakeBroker(bool $up)`, so health tests need no Postgres or RabbitMQ. |
| `config/health.php` | `service` (`SERVICE_NAME`, default: the project folder name) and the per-check `timeout` (2 s). |
| `config/rabbitmq.php` | `host`, `port` and `vhost` (`RABBITMQ_HOST`, `RABBITMQ_PORT`, `RABBITMQ_VHOST`), `user` and `password` from `secret('rabbitmq_user')` and `secret('rabbitmq_password')` (empty when the file is missing, never a default), `exchange`. Used by the publisher, the consumer and the health check. |
| `src/Exceptions/JsonExceptionRenderer.php` | Turns any exception into the error JSON of `docs/api/conventions.md`, section 6: 401, 403, 404 (`"<Model> not found."` for `findOrFail`), 405, 422 with `errors`, any `HttpException` with its status and message, everything else `500 {"message": "Server error."}`. Every service's `app/Exceptions/Handler.php` calls it. In Lumen, the provider also hooks `Controller::buildResponseUsing()` so `$this->validate()` returns `message` + `errors`. |
| `src/Http/Resources/PaginatedCollection.php` | List responses: `PaginatedCollection::fromQuery($query, XyzResource::class, $request)` gives `{"data": […], "meta": {current_page, last_page, total}}`, reading `?page` and `?per_page` (default 20, max 100). |

## Publishing an event

Write the event into the outbox **inside** the transaction that saves the data, so both are saved or neither is. The
payload is exactly the one in `docs/events.md`. The service's `events:relay` worker sends it to RabbitMQ.

```php
$user = DB::transaction(function () use ($validated) {
    $user = User::create($validated);
    $this->outbox->add('user.registered', [
        'user_id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
    ]);

    return $user;
});
```

`$this->outbox` is an `Outbox` injected in the constructor. A new publishing service adds `'outbox' => true` to its
`config/events.php` (and `$app->configure('events')` in `bootstrap/app.php`), runs `migrate`, and starts
`php artisan events:relay` from its `composer run dev`. In tests, `use InteractsWithOutbox`, call `emptyOutbox()` in
`setUp` and assert on `outboxEvents()`. PHP's `sockets` extension must be enabled (`README.md`, Requirements).

## Calling another service

Only through `/api/internal/*` routes guarded by the `service` middleware (`docs/api/conventions.md`), and only with
`InternalClient`, never with `Http::` directly. Wrap the calls in a client of your service, in
`app/Integration/Clients`:

```php
<?php

namespace App\Integration\Clients;

use MoviePlatform\Common\Integration\InternalClient;

class CatalogClient
{
    public function discover(array $genres, int $limit): array
    {
        return InternalClient::to('catalog')->get('/api/internal/discover', [
            'genres' => implode(',', $genres),
            'limit' => $limit,
        ])['data'];
    }
}
```

If Catalog is down (no connection, timeout or 5xx), `ServiceUnavailable` reaches the exception handler and the
endpoint answers `503 {"message": "Catalog is unavailable."}`; in an event handler, it makes the event retry and then
go to the DLQ. Catch it only to fall back to something else. A **404** returns `null`: handle "not found" yourself
(`?->` or `?? null`). Any other 4xx means the call is wrong and throws `InternalRequestFailed` (a 500). The target URL
comes from `CATALOG_URL` in `.env` (default `http://127.0.0.1:8002`). In tests, fake the calls with `Http::fake()`.

## Consuming an event

Only engagement, social, intelligence and notification consume. Each has a `config/events.php` (loaded with
`$app->configure('events')`) with its queue, the routing keys bound to it (`docs/events.md`, section 1) and the handler of
each event, keyed by event name:

```php
'handlers' => [
    'UserDeleted' => App\Integration\Handlers\UserDeletedHandler::class,
],
```

A handler implements `EventHandler` and reads only the fields it needs from `$data`:

```php
<?php

namespace App\Integration\Handlers;

use App\Models\Notification;
use MoviePlatform\Common\Integration\EventHandler;

class UserDeletedHandler implements EventHandler
{
    public function handle(array $data, array $envelope): void
    {
        Notification::where('user_id', $data['user_id'])->delete();
    }
}
```

`php artisan events:consume` (started by `composer run dev`) runs each handler inside a database transaction and
records the envelope `id` in `processed_events` in the same transaction, so an event that arrives twice runs once.
A handler that throws is tried again up to 3 times (4 runs in all), each time on a rolled-back transaction, then the
message goes to `<service>.events.dlq`. After fixing the bug, `php artisan events:replay-dlq` moves the dead letters
back to the main queue. Run `php artisan migrate` once to create `processed_events`.

## Rules

- **Works in both frameworks.** Only use features that exist in Illuminate 10 **and** 12. Something new from
  Laravel 11/12 breaks every Lumen service.
- **Test both.** The package's own tests run on Laravel 12 (Orchestra Testbench). Lumen is covered by the services'
  tests, for example Identity's `JwtMiddlewareTest`. Run both before opening a PR.

```powershell
cd packages/common
composer update
composer test
```

This folder's `composer.lock` is not committed (it is a library), so use `composer update` here, not `composer install`:
an old local lock file makes `install` fail as soon as someone adds a dependency. The root `composer install` already
does this for you.
