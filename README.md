# MoviePlatform

Movie discovery and social platform: a Laravel 12 Gateway (web UI) and 6 Lumen 10 microservices.
Architecture, conventions and rules: see [`CLAUDE.md`](CLAUDE.md).

**How it runs:** Docker runs only the infrastructure (one PostgreSQL per service, Redis, RabbitMQ).
The apps run on your PC: the services with `php -S`, the Gateway with `php artisan serve`.

| App | Folder | URL | Database (host port) |
|---|---|---|---|
| Gateway | `gateway/` | http://localhost:8000 | – |
| Identity | `services/identity/` | http://localhost:8001 | `identity-db` (5433) |
| Catalog | `services/catalog/` | http://localhost:8002 | `catalog-db` (5434) |
| Engagement | `services/engagement/` | http://localhost:8003 | `engagement-db` (5435) |
| Social | `services/social/` | http://localhost:8004 | `social-db` (5436) |
| Intelligence | `services/intelligence/` | http://localhost:8005 | `intelligence-db` (5437) |
| Notification | `services/notification/` | http://localhost:8006 | `notification-db` (5438) |

Redis: `localhost:6379` · RabbitMQ: `localhost:5672`, management UI http://localhost:15672

## Requirements

- Docker Desktop
- PHP 8.2+ with `extension=pdo_pgsql` and `extension=sockets` enabled in `php.ini` (XAMPP: remove the `;` in front of both)
- Composer
- Node.js (for the Gateway's CSS/JS)

## First-time setup

Run everything from the repo root in PowerShell.

**1. Secrets.** Real values live in `secrets/`, which is git-ignored. `secrets.example/` lists the files you need.
Get the values from the team privately (never in the repo, never in chat channels that are saved), or, for a purely
local setup, generate your own:

```powershell
New-Item -ItemType Directory -Force secrets | Out-Null; Get-ChildItem secrets.example -File | Where-Object { $_.Name -ne 'jwt_private_key' -and (-not (Test-Path "secrets/$($_.Name)") -or (Get-Item "secrets/$($_.Name)").Length -eq 0) } | ForEach-Object { [IO.File]::WriteAllText("$PWD\secrets\$($_.Name)", -join ((48..57)+(65..90)+(97..122) | Get-Random -Count 24 | ForEach-Object {[char]$_})) }
```

It fills every missing or empty file (except `jwt_private_key`) and never overwrites a value. Don't edit these files
in an editor: a trailing line break becomes part of the database password. Each file holds one value on one line. Choose them before the first `docker compose up`: the databases and RabbitMQ
read them only on their very first start.

**JWT private key.** `secrets/jwt_private_key` is not generated: it must match the public key committed in
`keys/jwt_public.pem`, which every service uses to verify tokens. Get the file from the team privately and save it as
`secrets/jwt_private_key`. Never generate your own: tokens signed with another key are rejected everywhere.

Only if the private key ever leaks, one person creates a new pair, commits the new `keys/jwt_public.pem` and shares the
new private key with the team (`openssl` comes with Git for Windows):

```powershell
& "C:\Program Files\Git\usr\bin\openssl.exe" genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 -out secrets/jwt_private_key
& "C:\Program Files\Git\usr\bin\openssl.exe" pkey -in secrets/jwt_private_key -pubout -out keys/jwt_public.pem
```

**2. PHP and JS dependencies.**

```powershell
composer install          # installs packages/common, the Gateway and every service
cd gateway; npm install; cd ..
```

Only needed once. After that, `composer run dev` installs whatever a pull changed (see "Every day").

**3. `.env` for each app.**

```powershell
Copy-Item gateway/.env.example gateway/.env; php gateway/artisan key:generate
foreach ($s in "identity","catalog","engagement","social","intelligence","notification") { (Get-Content "services/$s/.env.example") -replace '^APP_KEY=$', ('APP_KEY=' + -join ((48..57)+(65..90)+(97..122) | Get-Random -Count 32 | ForEach-Object {[char]$_})) | Set-Content "services/$s/.env" }
```

Lumen has no `key:generate`, so the second line writes a random 32-character `APP_KEY` into each service's `.env`.

No passwords go in `.env`: the apps read them from `secrets/` (`SECRETS_DIR` in `.env` points there), the same
files the database and RabbitMQ containers use.

**Emails** ("Forgot password") are sent to real inboxes through the team's Brevo account (free, 300 emails a day for
the whole team), from `kaiateam.noreply@gmail.com`. Ask Maria privately for your own SMTP key and the SMTP login: put
the key in `secrets/mail_password` and the login in `MAIL_USERNAME` in `services/identity/.env`. The other mail
settings are already in `.env.example`:

```
MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=<the SMTP login>
MAIL_FROM_ADDRESS=kaiateam.noreply@gmail.com
```

Restart Identity after changing it. The first emails may land in spam. Without a valid key, "Forgot password" still
answers normally, but the email fails in the `mail` worker and ends up in `failed_jobs` (`php artisan queue:failed`).

**Google and GitHub login** need the team's OAuth apps. Ask Maria privately for the client ids and secrets: put the
ids in `GOOGLE_CLIENT_ID` and `GITHUB_CLIENT_ID` in `services/identity/.env`, and the secrets in
`secrets/google_client_secret` and `secrets/github_client_secret` (the secrets command above fills them with random
values, which the providers reject). The apps are registered with these callback URLs, so Identity must run on
`localhost:8001`:

- Google (Google Cloud console, OAuth client "Web application"): `http://localhost:8001/api/auth/google/callback`
- GitHub (Settings, Developer settings, OAuth Apps): `http://localhost:8001/api/auth/github/callback`

Without them the buttons still show, and the provider answers with an error page.

**4. Start the infrastructure.**

```powershell
docker compose up -d
docker compose ps            # wait until everything shows "healthy"
```

The migrations run the first time you start each service (next section).

**5. Admin account** (after Identity has run once, so its tables exist):

```powershell
cd services/identity; php artisan db:seed --class=AdminSeeder; cd ../..
```

It creates `admin@kaia.com` with role `admin`, with the password in `secrets/admin_password` (filled by the secrets
script in step 1, or set your own: at least 8 characters, one line). Running it again changes nothing. Log in with it
on the Gateway to reach the admin pages.

**6. Demo data** (optional, to see every page filled). Start Catalog first (`cd services/catalog; composer run dev` in
its own terminal), then from the repository root:

```powershell
.\docker\seed-demo.ps1           # add -Fresh to wipe all six databases first
```

It runs `php artisan migrate` and `php artisan db:seed --class=DemoSeeder` in each service (a plain `db:seed` seeds
nothing, and the admin of step 5 is separate), in this order: Identity, Catalog, Engagement,
Social, Notification, Intelligence. Every service seeds its own database from the same file, `seeds/demo.json`, with
fixed ids, so the six databases agree without any service reading another's database. You get:

- 5 users: `lina@`, `omar@`, `sara@`, `karim@` and `nour@example.com`, all with the password `password`, plus the admin
  of step 5. Each has favourite genres.
- 10 movies and 12 genres with their real TMDB ids. Opening a movie page fills in the poster, cast and trailer from
  TMDB (needs `secrets/tmdb_api_key`).
- Ratings, reviews with their sentiment, watch history, watchlists, and public and private lists.
- Follows, a movie night with invitations, candidates and votes, a chat room, and the activity feed (Karim hides his
  ratings, to show privacy at work).
- Welcome, new-follower and invitation notifications, taste profiles and recommendations.

Social, Notification and Intelligence build their rows by replaying the demo events through their real services (the
same code the RabbitMQ consumer runs), so the feed, the notification texts and the taste profiles are exactly what real
use would make. Intelligence needs Catalog running for that; the sentiment comes from the file, so Azure is not called.

Running it again replaces only the demo users' data. A seeder stops with a message when it cannot keep the databases
in step: a demo email already used by another account, or a demo movie or genre already saved by a TMDB sync under
another id (`catalog:sync-popular`, `catalog:sync-genres`). Then run it with `-Fresh`. The seeders refuse to run when
`APP_ENV=production`. To change the demo data, edit `seeds/demo.json` only.

## Every day

```powershell
.\dev.ps1                                  # the containers, then all 7 apps in this terminal
.\dev.ps1 -Only gateway,identity,catalog   # only these apps and the containers they need
```

`dev.ps1` (task 1349) runs `docker compose up -d --wait` for the containers the chosen apps need (each service: its
database, Redis and RabbitMQ; the Gateway: Redis) and waits until they are healthy. Then it runs `composer run dev` of
every chosen app in this one terminal, each line prefixed with the app's name in its own colour. **One `Ctrl+C` stops
every app**; the containers keep running (`docker compose stop` stops them). If Docker can't start a container, the
script stops there: usually Docker Desktop is not running, or another project uses the same ports. An app that fails
(say, its migration) shows its error while the others keep running.

You can still start one app by hand: `docker compose up -d`, then `composer run dev` in its folder.

`composer run dev` does everything a pull may need, then starts the app (like `dotnet run`):

1. `composer install`: installs exactly the versions in `composer.lock` (about 2 seconds and "Nothing to install" when
   nothing changed). In the Gateway, `npm install --no-save` follows (installs `package-lock.json` without rewriting it).
2. `php artisan migrate --force` (services only): applies any new migration. If the service's database is not running,
   this step fails and the server does not start: run `docker compose up -d` and try again.
3. Starts the app with `npx concurrently` (Node.js is needed): the service's `php -S` on its port from the table above.
   Engagement, social, intelligence and notification also start their `events:consume` worker; if RabbitMQ is down,
   the worker restarts every 5 seconds until it is back, and the server keeps running. Identity starts its `mail`
   worker (`queue:work`), which sends the emails in the background (add `QUEUE_CONNECTION=database` to an older
   `services/identity/.env`). The Gateway starts
   `php artisan serve --port=8000`, `npm run dev` (CSS/JS with hot reload) and `php artisan reverb:start`; like the
   services' workers, a process that crashes (Reverb, say) restarts after 5 seconds and the others keep running.

Stop with `Ctrl+C`. Check a service with `http://localhost:8001/api/health`: `200` when its database and RabbitMQ are
reachable, `503` with the failing part set to `"fail"` otherwise.

**Adding or upgrading a package stays manual:** `composer require …` (or `npm install <package>` in the Gateway) in
that app's folder, and commit the changed `composer.lock` / `package-lock.json` with your change. Everyone else gets it
with their next `composer run dev`.

You don't need every database: `.\dev.ps1 -Only identity` (or `docker compose up -d identity-db redis rabbitmq`)
starts only what Identity needs.

## Useful commands

```powershell
docker compose ps                          # status of the containers
docker compose logs -f identity-db         # logs of one container
docker compose stop                        # stop the infrastructure (data is kept)
docker compose down                        # remove the containers (data is kept in volumes)
docker compose down -v                     # remove the containers AND all data (fresh start)
```

Inside a service folder: `vendor/bin/phpunit` (tests; run `composer run dev` once after a pull so new migrations are
applied). The Gateway has no automated tests: its pages are checked by hand.

## Tests on GitHub

`.github/workflows/tests.yml` runs on every pull request to `develop` and every push to `develop`. Each project is its
own check, so one failing project does not hide the others:

| Check | What it runs |
|---|---|
| `common` | `composer update` and `vendor/bin/phpunit` in `packages/common` |
| `identity` … `notification` | `composer install`, `php artisan migrate --force` and `vendor/bin/phpunit`, against a fresh PostgreSQL 16 container (the same engine as Docker) |
| `gateway (install only)` | `composer install`, to check it still installs (no automated tests) |
| `secrets` | `bash docker/check-secrets.sh` (below) |

No real secret is used. Each job writes throwaway values into a temporary secrets folder and points `SECRETS_DIR` at
it: random values for every name in `secrets.example/`, a fresh RSA key pair (`jwt_private_key`, and the runner's copy
of `keys/jwt_public.pem`), and a random database password that is set on the job's PostgreSQL user and masked in the
logs. The tests sign their own tokens with the keys in `tests/Fixtures/jwt`. RabbitMQ and Redis are not needed: tests
mock RabbitMQ and use the `array` cache.

`docker/check-secrets.sh` fails the `secrets` check when a secret could leak: a file under `secrets/` is committed, a
file in `secrets.example/` is not empty, the code reads a `secret('name')` that `secrets.example/` does not list, a
`.env.example` has a value for `APP_KEY` or a `…PASSWORD`, `…SECRET`, `…TOKEN`, `…API_KEY` or `…PRIVATE_KEY` key, or
a private key is committed outside `tests/Fixtures`. It prints names only, never a value. Run it before a PR with
`bash docker/check-secrets.sh`.

The same job runs gitleaks on the whole git history (secrets committed and deleted later). Results and the local
command: `docs/security.md`.

A PR can only be merged when every check is green (branch protection on `develop`). If a check fails, open it on the PR
and read the `Test` step: it is the same output as `vendor/bin/phpunit` on your laptop.
