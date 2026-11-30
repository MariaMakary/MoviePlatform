# Identity service

Lumen 10 service on port **8001**. Database: `identity-db` (`identity_db`, host port 5433). Owner: Maria.

Users, authentication, social login (Google/GitHub), roles and JWT issuing.

## Events

- Publishes: `user.registered`, `user.genres_updated`, `user.blocked`, `user.unblocked`, `user.deleted`
- Consumes: nothing

Payloads and rules: `docs/events.md`.

## Notes

- Outgoing events are classes in `app/Integration/Events` with the routing key and the payload of `docs/events.md`,
  written to the `outbox` table inside the transaction that saves the data (task 1319, `docs/events.md`):
  `$this->outbox->add(UserRegistered::ROUTING_KEY, UserRegistered::data($user))`; the `relay` worker sends them.
  Social login (1149) reuses `UserRegistered`.
- `App\Services\AuthService` does register, login, refresh and "current user": always reuse it. On an unknown email it still
  runs `Hash::check` against a fixed dummy hash, so a login takes the same time whether the email exists or not.
  Emails go through `User::normalizeEmail()` (trim + lowercase) when saved, looked up and checked for uniqueness.
- `App\Services\TokenService::issue()` returns an `IssuedToken` (`user`, `token`, `expiresAt`), output with
  `TokenResource` (`{token, expires_at, user}`). It signs RS256 tokens with `secret('jwt_private_key')`. Every service verifies them with the committed `keys/jwt_public.pem`. Never generate a new key pair without telling the team.
- `composer.json` ignores advisory `PKSA-zwc5-qtrz-zm1n` (CVE-2026-48019: Laravel's `email` rule lets line breaks through, which can add mail headers such as Bcc) because Lumen 10 has no patched `illuminate/mail`. We are protected only by `EmailRules::NO_CONTROL_CHARACTERS` on every email field and by mailing `$user->email` from the database, never the request field: never remove either one.
- It is the only service that stores users. Other services only keep `user_id` (a UUID) and read the user from the token.
- Anything about another user goes out through `PublicUserResource` (`id`, `name`, `avatar`, `bio`, `created_at`),
  from `App\Services\UserService`. `UserResource` (with `email` and `role`) is only for the user's own account.
- `App\Services\ProfileService` changes the logged-in user's own profile: name and bio, avatar, password and favorite
  genres. For genres it locks the user row while replacing the `user_genres` rows, so two saves at the same time cannot
  collide, and writes `UserGenresUpdated` with the full new list to the outbox in that transaction.
- Avatars are files in `public/avatars/<uuid>.<ext>` (gitignored, so they stay on the laptop that runs Identity),
  served by `php -S`; `users.avatar` holds the full URL built from `APP_URL`. `ProfileService` deletes a previous avatar
  only when its URL points to that folder, never an avatar from Google or GitHub. Deleting a user (1271) deletes
  the file the same way (`ProfileService::deleteAvatarFile`, after the commit). Uploads are checked by content (`mimes:jpg,png`); in tests build a real
  `new UploadedFile($tempPath, $name, null, null, true)`, because `UploadedFile::fake()` reports its type from the file
  name.
- User management (`/api/admin/users`, 1271): `App\Services\AdminUserService` lists users (`AdminUserResource`, with
  email, role and `is_blocked`), blocks, unblocks and deletes. Each change locks the user row and publishes
  `UserBlocked` / `UserUnblocked` / `UserDeleted` to the outbox in the same transaction, only when something changed. An admin cannot block
  or delete their own account (`422`). Login and refresh already refuse blocked users (`AuthService::ensureNotBlocked`).
- `Database\Seeders\AdminSeeder` (`php artisan db:seed --class=AdminSeeder`) creates `admin@kaia.com` with role admin
  from `config/admin.php`; the password is `secret('admin_password')`, at least 8 characters, or the seeder stops. If
  the email already exists it changes nothing, so it never turns someone else's account into an admin.
- `App\Services\StatsService` builds `GET /api/stats` (admin): the totals in one query (`count(*) filter (where …)`)
  and the signups of the last 30 UTC days, grouped by `created_at::date` and filled with `0` in PHP for empty days.
- Social login (1149–1151) uses Laravel Socialite in **stateless** mode (Lumen has no sessions):
  `SocialiteServiceProvider` is registered in `bootstrap/app.php` and the providers are in `config/services.php`
  (client ids in `.env`, secrets in `secret('google_client_secret')` / `secret('github_client_secret')`).
  `App\Services\SocialLoginService` does find-or-link-or-create for both providers (`App\Enums\SocialProvider`) in one
  transaction, links only a verified email, and refuses a blocked user before linking anything. It throws
  `SocialLoginFailed` with a `SocialLoginError` (`blocked`, `cancelled`, `no_email`), which `SocialLoginController`
  turns into `GATEWAY_URL/login?error=…`. A successful login redirects to `GATEWAY_URL/auth/callback?code=…`: the code
  comes from `LoginCodeService` (64 random characters in the cache for 60 seconds, bound to the Gateway's `nonce`
  from `/redirect`, kept with the `state`; `Cache::pull` so it works once) and `AuthService::exchange($code, $nonce)`
  turns it into a token only with the same `nonce`. Never put the JWT in a URL. Stateless mode skips Socialite's own
  `state` check, so the redirect sets a random `state` in an `oauth_state` cookie and the callback compares it with
  `hash_equals` (no match = `cancelled`): without it, a link carrying someone else's code would log a victim into
  that account (login CSRF). Tests mock the Socialite `Factory` and
  build `Laravel\Socialite\Two\User` objects (`tests/SocialLoginTest.php`).
- Rate limits (task 1287): the `throttle:<name>` middleware of `packages/common` limits each public auth endpoint per
  lowercase email, with Identity's names in `config/throttle.php` (table in `docs/api/identity.md`); every other route
  gets the common `api` limit (60 per minute per user). Counters are in Redis (`CACHE_DRIVER=redis`; `array` in tests,
  so they start empty in every test). A new public endpoint that takes an email gets its own entry there.

## Before coding

Read `docs/lumen.md` (how to write Lumen code here), `docs/api/identity.md` (this service's endpoints),
`docs/database.md` and its ERD in `docs/erd/identity-erd.drawio`.

## Running

`composer run dev` runs `composer install` and `php artisan migrate --force`, then starts `php -S 127.0.0.1:8001 -t public`, `php artisan events:relay` (sends the outbox) and the `mail` worker (`php artisan queue:work --tries=3 --backoff=30`). Identity publishes events but consumes none. Tests: `vendor/bin/phpunit`.

Emails are queued, never sent during the request: `Mail::to(...)->queue(...)` puts them in the `jobs` table
(`QUEUE_CONNECTION=database`) and the worker sends them. Sending through a real SMTP server takes several seconds,
longer than the Gateway's 3 s timeout, and the time would also show which emails have an account. A failed email is
retried 3 times, then kept in `failed_jobs` (`php artisan queue:failed`, `queue:retry`). The queued job holds the reset
link, so `php artisan queue:flush` clears failed ones. Lumen does not bind the queue or the mail factory by itself:
`bootstrap/app.php` registers `QueueServiceProvider` and aliases `mail.manager` to `Illuminate\Contracts\Mail\Factory`.
A queued Mailable cannot keep closures, so `ResetPasswordMail` adds its plain-text part in `build()`, which runs in the
worker. With `QUEUE_CONNECTION=sync` (the tests) the email is sent at once.
The tests use the real `identity-db` (CHECK constraint, unique email), so run `docker compose up -d` and
`composer run dev` once first (it applies the migrations). They use `DatabaseTransactions`, so they leave no rows behind.

## Models

`User` (UUID, `HasUuids`) with `UserFactory` (`->admin()`, `->blocked()`). `password` is hashed by its cast, so assign
the plain value; it is `null` for social-login accounts and hidden from `toArray()`. `role` is cast to the
`MoviePlatform\Common\Auth\Role` enum (`Role::User`, `Role::Admin`). `role` and `is_blocked` are not fillable: a
request can never set them, so admin actions set them explicitly (`$user->role = Role::Admin`).

`SocialAccount` is a row of `social_accounts` (UUID, `provider` cast to `App\Enums\SocialProvider`, UNIQUE
`provider` + `provider_id`, deleted with the user), read through `$user->socialAccounts`.

`UserGenre` is a row of `user_genres` (primary key `user_id` + `genre_id`, only `created_at`), read through
`$user->genres` (sorted by `genre_id`). `UserResource` adds `genre_ids` only when `genres` is loaded
(`GET /api/me`, `PUT /api/me/genres`).
