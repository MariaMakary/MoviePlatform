# Gateway

Laravel 12 web app on port 8000: the whole UI (Blade + Livewire + Tailwind) and the admin dashboard. Owner: Joy, but
everyone builds the pages of their own features. It owns **no business data**: every page gets its data from the
services. Sessions and cache are in Redis (`predis`).

## Structure

```
app/Livewire/<Module>/         Auth, Catalog, Engagement, Social, Intelligence, Notifications, Admin
app/Services/Clients/          BaseClient + one client per service (IdentityClient, CatalogClient, …)
app/Services/Aggregators/      combine several services for one page (e.g. MoviePageAggregator)
resources/views/components/    shared: x-logo, x-nav-link, x-skip-link, x-date, x-date-block, x-flash, x-movie-card, x-movie-row (+ .item), x-rating-stars, x-avatar, x-avatar-stack, x-pill, x-button, x-input, x-modal, x-empty-state, x-service-unavailable, x-error-page, x-search-spinner, x-icons.star / bookmark / plus / weather
resources/views/layouts/       app.blade.php (header, phone tab bar, flash area, footer), admin.blade.php (admin top bar and sidebar) + partials/ (head, navigation, account-menu, footer)
resources/views/livewire/<module>/
resources/js/                  Echo (Reverb), Leaflet, Chart.js (admin-charts.js)
```

## Rules

- A Livewire component **never calls `Http::` directly**: it uses a Client or an Aggregator.
- Clients send the session's JWT (`Authorization: Bearer`), with a 3-second timeout and 2 retries for `GET` only, and throw `ServiceUnavailable` when a service is down (`docs/api/conventions.md`, section 10).
- **Clients** (`app/Services/Clients`): add one public method per endpoint to that service's client, built on the
  protected `get` / `post` / `put` / `patch` / `delete` of `BaseClient`, or `upload($path, $field, $contents, $fileName)`
  for a multipart file (e.g. `IdentityClient::uploadAvatar`). They return the decoded JSON (`null` for 204);
  `postForFile($path, $data)` returns the raw body of a non-JSON answer (e.g. `IntelligenceClient::calendarIcs`).
  Service URLs come from `IDENTITY_URL` … `NOTIFICATION_URL` in `.env`. The JWT is read from `session('jwt')`
  (`BaseClient::SESSION_TOKEN`): login stores it there.

  | Service answers | You get |
  |---|---|
  | 2xx | the JSON as an array |
  | 422 | `ValidationException`: errors show under the form fields (`@error('score')`) |
  | 429 | `ValidationException` on `form` with the service's message (`@error('form')`) |
  | other 4xx | `ServiceRequestException` (status + the service's message; renders the 403/404 page) |
  | no connection or 5xx | `ServiceUnavailable` (logged as a warning) |

  Exception: `health()` returns the body of a `503` too (`status: degraded` and the part that failed), so the admin
  dashboard can show what is wrong; only a connection error throws.

  **A service that is down is skipped for the rest of the request.** Once a call gets no connection or times out
  (`ConnectionException`), `ServiceOutages` (bound with `app()->scoped()`) remembers that service, and every later
  call to it in the same request throws `ServiceUnavailable` at once without sending anything. So a page with 20
  components that all call a hanging service waits for one timeout, not 20. That warning is logged once per service
  per request. A **5xx** means the service answered: only that call throws `ServiceUnavailable` (logged as
  "… service error"), and its other endpoints are still called (1336: Intelligence's weather answering 503 because
  Open-Meteo is down must not hide "Recommended for you"). A 4xx or 422 is not remembered either. The next request
  (every Livewire update too) tries the service again. `health()` always calls the service, so the admin status page
  is never skipped.
- **Logged-in user:** `App\Services\AuthSession` owns the session keys. Login and register (`App\Livewire\Auth`, through
  the `SignsIn` trait) call `start()`: a new session id, then the token (`jwt`), its `jwt_expires_at` and the user
  (`id`, `name`, `role`, `avatar`). Read the user with `app(AuthSession::class)->user()` (null for guests and once the
  token has expired), never with `session('user')` directly. Form errors from a service's 422 appear under `<x-input>`
  fields automatically; other form-level messages use the `form` error key (`@error('form')`).
- **Protected pages:** add `->middleware('auth.jwt')` to the route. A guest is sent to `/login` and comes back to that
  page after logging in. It also protects the page's Livewire actions (persistent middleware).
- **Admin pages:** add the route to the `/admin` group in `routes/web.php` (`auth.jwt` sends guests to `/login`,
  `admin.page` gives others a 403), put `#[Layout('layouts.admin')]` on the component, wrap the view in
  `<x-admin.layout title="…" description="…">` (the page heading) and add the link to `$links` in
  `layouts/admin.blade.php`. The alias is `admin.page` because `admin` is taken by `packages/common` (JWT bearer
  token). This only guards the page: the service still checks the token on every admin endpoint. The admin layout
  (1345) has no member navbar: a slim top bar (logo, "Admin" tag, Back to KAIA, account menu) and a sidebar that
  marks the current page with `routeIs()` (the layout is drawn only on a full page load, never in a Livewire update);
  below `md` the sidebar opens from a menu button in the top bar. The pages so far are listed under "Admin pages" below.
- **Token renewal:** `RefreshJwt` runs on every web request. When a logged-in user's token expires in less than 10
  minutes, it calls Identity's `POST /api/token/refresh` and stores the new token, so an active user stays logged in.
  Identity refusing (401/403: expired, deleted or blocked) logs the user out to `/login` with a message; Identity down
  keeps the current token until it expires. After changing the user's name, call `app(AuthSession::class)->refresh()`;
  after changing only the avatar, `updateUser($user)` with Identity's answer (the token has no avatar). The profile page
  (`/profile`, `App\Livewire\Auth\Profile`) redirects to itself after each save, so the navbar shows the change at once.
- **Social login** (1152): "Continue with Google / GitHub" (`livewire.auth.partials.social-buttons`, on login and
  register, one per `App\Enums\SocialProvider`) links to `/auth/{provider}` (`Auth\SocialLoginController`), which
  moves the browser to `APP_URL`'s host if needed, puts a random nonce in the session and sends it with that nonce to
  Identity's `/api/auth/{provider}/redirect` at `IDENTITY_PUBLIC_URL` (`localhost:8001`, the host Google and GitHub
  call back: `IDENTITY_URL` is for server calls only). Identity binds the one-time code to the nonce and comes back to
  `/auth/callback?code=…`, which exchanges it with `IdentityClient::exchange($code, $nonce)` using the session's nonce
  (pulled, so once) and calls `AuthSession::start()` like a normal login. A code made for another browser session is
  refused by Identity, so a link carrying someone else's code can't log you into their account. The JWT is never
  in a URL. Failures go to `/login?error=blocked|cancelled|no_email|expired`, shown by `Login::mount()` from
  `App\Enums\SocialLoginError`.
- **Logout:** `POST /logout` (route `logout`) clears the session. The token is not revoked: it expires on its own.
- **Graceful fallback:** a section whose service is down shows `<x-service-unavailable/>`; the page never crashes.
  In a Livewire component, `use WithServiceFallback` and load data **in `render()`** (so "Try again" reloads it):

  ```php
  $movies = $this->fromService('trending', fn () => $catalog->trending(), []);
  ```
  ```blade
  @if ($this->isUnavailable('trending'))
      <x-service-unavailable :service="$unavailable['trending']" :retry="true" />
  @else …
  ```
  An uncaught `ServiceUnavailable` shows the 503 page in the layout. `/dev/services` (local only) shows every
  service's health this way; admins see it on `/admin/status`. Both loop over `App\Services\Clients\ServiceClients::ALL`
  (every service and its client).
- Always reuse the shared layout and Blade components. Escape output with `{{ }}`, never `{!! !!}` with user input.
  Every component, with its props and example data, is shown at **http://localhost:8000/dev/components** (only when
  `APP_ENV=local`). Check it before building UI; add a section there when you add a shared component.
- **Header and tab bar** (1337, "Cinema overlay"): from `md` the header shows Home, Movie nights, Lists and People
  (guests: Home, Lists, Movie nights, Cinemas), then search, the bell and the avatar, whose menu
  (`partials/account-menu`) holds every other page. Below `md` a bottom tab bar (Home, Nights, Lists, People, You)
  takes over; "You" opens the same menu as a sheet. Round 44 px icon buttons in the header use the `header-icon`
  class. The header is solid by default. A page that opens with a backdrop passes
  `->layoutData(['overlayHeader' => true])` from `render()`, puts `data-header-backdrop` on that backdrop and draws
  its own containers with `page-container` (the layout's `<main>` has none then): the header sits transparent on the
  image and turns solid once you scroll past it. `'hideTabBar' => true` removes the tab bar on a page that has its own
  bottom bar (the movie page). Home and the movie page do both.
- **Responsive** (375, 768 and 1280 px, no horizontal page scroll): `page-container` is the page width and side
  padding (`max-w-7xl`, 16/24/32 px). Wrap a table in
  `relative overflow-x-auto` and give it a `min-w-[…]`, so it scrolls instead of squeezing (`relative` keeps an
  `sr-only` header such as "Actions" inside the scroll box; without it, that header widens the page). Text a user typed (titles, bios,
  descriptions, reviews, messages) gets `wrap-anywhere`, so a long word or link breaks instead of widening the page.
  A dropdown wider than about 250 px is `fixed inset-x-4` on phones and `sm:absolute` from 640 px. A row with a title
  and a button gets `flex-wrap`.
- **Touch targets** (1360): on touch screens and below `sm`, `app.css` makes every `<button>` at least 44 × 44 px and
  every input, select and textarea 44 px tall with 16 px text (no iOS zoom); desktop sizes don't change. A link that
  looks like a button or tab needs `touch:min-h-11` itself (`x-button` and `x-nav-link` have it). Grow a small hit
  area with padding, not a bigger icon.
- **Accessibility** (1361): every layout starts with `<x-skip-link />` and has `<main id="main" tabindex="-1">`. The
  page is `color-scheme: dark` (1329), so native scrollbars, date pickers and selects are dark. With reduced motion,
  transitions and animations are off (spinners and the toast timer keep running); scroll from JavaScript with
  `behavior: window.scrollBehavior()` (or `scrollBehavior()` from `resources/js/motion.js`), never `'smooth'`.
- **Errors and loading:** `resources/views/errors/` has the custom 403, 404, 419, 429, 500 and 503 pages, built with
  `<x-error-page>`. A 403/404 from a service (`ServiceRequestException`) shows the service's message. 500 uses no
  navbar or Livewire, so it renders even when the layout fails. You only see them with `APP_DEBUG=false`; with `true`
  Laravel shows its debug page. `<x-button>` with `wire:click` (or `wire:target`) shows a spinner and is disabled while
  that action runs, so give a submit button `wire:target="<form method>"`; a plain `<button wire:click>` needs
  `wire:loading.attr="disabled" wire:target="…"`. A live search input gets `<x-search-spinner target="q" />` in a
  `relative` wrapper.
- **Section states** (`docs/design/mockups/README.md`): a section with nothing to show depends on what the user can do
  about it.
  - **Hide** an empty section the user can't act on: trailer, cast, in lists, similar movies, and "Recommended for
    you" on Home (no picks yet = no section; Intelligence or Catalog down still shows the notice).
  - **Show a short empty state with an action** (`<x-empty-state>` with a button) for main features the user can start:
    watchlist, feed, first movie night (the "Upcoming" list on `/movie-nights`).
  - **Always show the one-line notice** (`<x-service-unavailable>`) when the section's service is down, in that
    section only.
  - **While loading**, a placeholder the same size as the content (no shimmer with reduced motion).
- Blade directives such as `@js()` are not compiled inside a component tag's attributes (`<x-button wire:click="…">`):
  the browser gets the raw text. Pass a string to JavaScript there with `{{ \Illuminate\Support\Js::from($value) }}`.
- A Livewire component's view has **one root element**, never a root-level `@if`/`@else` with two roots: Livewire wraps
  the `@if` in comment markers and its morph then nests a second copy after an update. Wrap the branches in one
  `<div>` (`class="contents"` keeps the layout).
- **Colors** (Cinema dark, task 1342): only the theme tokens in `resources/css/app.css`, never raw greys
  (`text-gray-400`), `white/5`, `white/10` or new hex values. Swatches are on `/dev/components`.

  | Token | Use |
  |---|---|
  | `jet` | page background |
  | `surface-1` / `surface-2` | cards and inputs / menus, modals and hover |
  | `line` / `line-strong` | dividers and card borders / input borders (3:1 on the background) |
  | `fg` / `muted` / `subtle` | main text / secondary text / meta and large text only |
  | `cerulean` | blue fills (selected chip, active tab, checkbox) with `text-white`; never small text on the background |
  | `cerulean-light` | links, focus and small blue text (`text-cerulean-light`) |
  | `neon-rose` | the **one** main button per screen (`<x-button>`, the default `primary`) with `text-jet`, errors |
  | `success` | success toast edge and icon, "Voting open" and "Going" |
  | `warn` | "No movies yet" and "Not answered" |

  Every other button on the screen is `variant="secondary"` (blue) or `ghost`. Titles (`h1`–`h3`) use the display
  font Bricolage Grotesque automatically (`font-display`); everything else is Figtree (both from Bunny Fonts in `partials/head`).
- Full-page Livewire components use `layouts/app.blade.php` automatically (`config/livewire.php`); set the tab title
  with `#[Title('…')]`. Flash messages: `session()->flash('success' | 'error' | 'info', '…')`, shown by `x-flash` in the
  layout as a toast at the top right (1363). Success and info close by themselves after 4 seconds, with a thin bar
  showing the time left (hover or focus pauses it); an error stays until closed. They show on the next page load, so
  flash before a redirect. `/dev/components?toast=success|info|error` shows each one.
- **Dates:** services send UTC. Show them with `<x-date :value="$movieNight['scheduled_at']" />` (optional `format`),
  which uses `APP_DISPLAY_TIMEZONE` (Asia/Beirut). Convert a date typed in a form back with
  `App\Services\DisplayTime::toService($input)` before sending it to a service. Never format service dates by hand.
- **Picking people** (invites): `use PicksUsers` (`App\Livewire\Concerns`, with `WithServiceFallback`) and
  `@include('livewire.social.partials.user-picker')` with `$maxInvitees`. It searches Identity (`GET /api/users/search`,
  from 2 letters, debounced) and keeps the chosen users in `$invitees`; read their ids with `inviteeIds()`. Override
  `excludedUserIds()` to hide people already in (default: the logged-in user). Identity down shows a one-line notice in
  the picker and the rest of the form keeps working.
- **Movie night statuses** are the shared enums `MoviePlatform\Common\MovieNights\MovieNightStatus` and
  `ParticipantStatus` (`tryFrom()` on Social's strings). Show them with `<x-pill tone="live|final|wait|neutral">`:
  Voting open (`live`, green dot), Movie chosen (`final`), No movies yet (`wait`), anything else `neutral`. The pill
  also has `down` (rose) and `:dot="true"` for a dot in any tone (System status: Up / Degraded / Down).
- **Answering an invitation:** `use AnswersInvitations` and call `answer(nightId, 'accepted' | 'declined')` from the
  view. It calls Social's RSVP, puts Social's message in `$answerError` when it refuses (night no longer open…) or is
  down, and on success flashes a toast and redirects to `afterAnswerUrl()`, which the component defines. Used by "My
  movie nights" (pending invitations), the night page (change of mind while the night is open) and "Up next".
- **Splitting movie nights:** `App\Services\MovieNightSchedule::split($nights, $userId)` sorts Social's list into
  `invitations` (open, pending, not yours), `upcoming` and `past` (newest first); `going($upcoming, $userId)` keeps the
  nights you host or accepted and that aren't cancelled. Show a night's date with `<x-date-block :value="…" />` and
  the people going with `<x-avatar-stack :users="…" />` (Identity users, at most 4 shown).
- **Movie nights pages** (1364): the list (`App\Livewire\Social\MovieNights`) shows invitations, upcoming nights as
  cards and the last 10 past nights as rows. Social's list has no shortlist or participants, so it loads the detail
  of each invitation, upcoming night and finalized past night (one Social call each), then the movies in one Catalog
  bulk call, a Catalog detail call per chosen movie (its backdrop) and the people in one Identity bulk call; each part
  falls back on its own, so a missing service only drops covers, names or counts. The night page has the shortlist
  (`Shortlist`, live through `VotesUpdated`) and the side panel (Ready to finalize for the host, Who's coming, Invite
  more); a finalized night shows "We're watching" with the pink Add to calendar
  (`<livewire:intelligence.add-to-calendar :primary="true">`) and the final votes. Social gives vote counts only, so
  the shortlist does not show who voted.
- **People** (`/people`, `App\Livewire\Social\FindPeople`, 1343): before a 2-letter search it shows "Active this
  week" from Social's `GET /api/users/active` with names from Identity, each with a blue Follow button
  (`livewire:social.follow-button`: Follow is `secondary`, Following `ghost`).
- **Home** (1338, `App\Livewire\Home`): the featured movie is the first Popular movie with a backdrop (up to 3
  Catalog detail calls, once per visit); "Up next" (`App\Livewire\Social\UpNext`, members only, lazy) shows the next
  night you're going to and the latest invitation, an empty state only to members who were never in a movie night,
  and nothing to members with past nights but none planned.
- **Add to calendar:** `<livewire:intelligence.add-to-calendar>` takes the event's fields: `title`, `start` (a
  service's UTC date-time, or a `Y-m-d` date with `:all-day="true"`), and optional `description`, `location` and `url`
  (`docs/api/intelligence.md`, "Calendar"). It offers an `.ics` download and a Google Calendar link through
  Intelligence; Google opens with a redirect, not `window.open`, because a popup opened after the request is blocked.
  Used for a movie's release (movie page) and a finalized movie night.
- **Changing a movie night** (finalize, cancel): the page flashes the result and redirects to itself, also on an
  error, so the next request tries Social again even when it just answered `503` (Catalog down during finalize).
- **Movie cards** (1339): always `<x-movie-card>`, never a card of your own. Its bookmark needs the page's watchlist
  state: `use LoadsWatchlistState` (with `WithServiceFallback`) and pass `'watchlist' => $this->watchlistFor($movies)`
  to the view, then `:watchlist="$watchlist"` to every card: one Engagement call for the whole page. Add
  `:bookmark-key="'…-'"` when one component can show the same movie twice, `:eager="true"` on the first ~6 visible
  posters of a page (1344), and `:bookmark="false"` only where the page already has its own watchlist action.
- **Form errors** (1362): after a failed submit, `resources/js/focus-first-error.js` moves keyboard focus to the
  form's first `[aria-invalid="true"]` field, on every Livewire form, with nothing to add. So every field with an
  error needs `aria-invalid="true"` and `aria-describedby="<field>-error"` on the control, and that `id` on its
  message: `<x-input>` does both; a textarea, select or checkbox you write yourself must do it too (for a group of
  checkboxes, put them on the first box). Errors shown while typing (`wire:model.live`) never move focus.
- **TMDB images:** build poster, backdrop and profile URLs with `App\Services\TmdbImage::url($path, 'w342')` (size
  from TMDB: `w185`, `w342`, `w780`, `original`…). Never build `image.tmdb.org` URLs by hand.

## Admin pages

All in `App\Livewire\Admin`, inside `<x-admin.layout>` (how to add one: "Admin pages" in Rules).

- **Dashboard** (`/admin`, 1269): the `GET /api/stats` of Identity, Engagement and Social, plus Catalog's
  `genre-counts` with Engagement's `movie_counts`. Each block has its own `fromService` section, so a stopped service
  only empties its own cards, charts and tables. Charts: `@include('livewire.admin.partials.chart', [...])` with `id`,
  `title`, optional `subtitle`, `empty`, `unavailable` and `chart` = `{type: line|bar|doughnut, labels, values}`; the
  view calls `window.mountAdminChart($el)` from `x-init`, which loads Chart.js only on that page (1347):
  - **line** (daily counts): straight segments (`tension: 0`, never smoothed: a curve shows values that aren't in the
    data) with a point per day, and the period's total next to the title;
  - **doughnut**: also `colors` (theme token names, one per slice, each slice its own colour) and `unit`; the total sits
    in the middle and every slice's count and percentage are written next to it, never colour alone;
  - every chart shows a placeholder of its size until it is drawn, and has no entrance animation with reduced motion
    (`prefersReducedMotion()` from `resources/js/motion.js`). Colours come from the theme tokens (`--color-*`).
- **Movies** (`/admin/movies`): Catalog's admin endpoints; edit and delete in `x-modal`s; every change flashes and
  redirects to the same search and page.
- **Reviews** (`/admin/reviews`): Engagement's admin endpoints; hide, unhide and delete through one `x-modal`
  confirmation (`confirm($action, $id)` then `apply`).
- **Users** (`/admin/users`): block, unblock and delete through Identity only, whose events do the rest in the other
  services; one `x-modal` confirmation (`confirm($action, $id, $name)` then `apply`); the admin's own row has no buttons.
- **System status** (`/admin/status`, `SystemStatus`, 1346): every service's `health()`, timed, as a card: Up
  (`status: ok`), Degraded (it answers `503` with `database` or `rabbitmq` as `fail`) or Down (no connection, or an
  error instead of its health), with a hint for the last two, plus a summary ("5 of 6 services healthy" and what is
  wrong). "Check again" is `wire:click="$refresh"`, which runs every check again.

Reviews and Users go back to the last page that still has rows when an action empties the current one.

Lists on phones (1348): Users, Reviews and Movies build their rows once in the view (`$rows`, with each row's
`actions` as `[label, variant, wire:click]`), then show them as a table from `sm` (`hidden sm:block`) and as one card
per row below it (`sm:hidden`). Both use `livewire.admin.partials.row-actions` (small buttons in the table,
full-width 44 px buttons side by side on a card) and the same status partials (`user-status`, `review-status`,
`movie-tags`, all `<x-pill>`), so a change is made once. A destructive action in a row is `variant="danger-ghost"`
(rose text and border); the solid `danger` stays for the confirmation in the modal.

## Rate limits

- Every web request (pages and Livewire updates) goes through `throttle:web`: `config('throttle.web')` per logged-in
  user, else per IP (`AppServiceProvider`). Over it: Laravel's 429 page.
- Public forms that call Identity (login, register, forgot and reset password) also use the
  `App\Livewire\Concerns\ThrottlesByIp` trait: `if ($this->tooManyAttempts('login')) return;` first thing in the
  action, with the limits in `config/throttle.php`. Over it, the form shows "Too many attempts. Try again in N
  seconds." and Identity is not called. A successful login calls `clearAttempts('login')`, so only failed logins
  count (a class shares one Wi-Fi IP). Identity limits the same forms per email (`docs/api/identity.md`), and every
  service limits each user to 60 requests per minute; all limits are listed in `docs/security.md`.

## Real time

- The **Reverb** server runs from this project: `php artisan reverb:start` (port 8080), started by `composer run dev`.
  Gateway, Social and Notification share `REVERB_APP_ID` / `REVERB_APP_KEY` (`.env`) and the secret in
  `secrets/reverb_app_secret`, read with `secret('reverb_app_secret')`. Social and Notification (Lumen 10) broadcast
  with the `pusher` driver pointed at Reverb (their `config/broadcasting.php`).
- Laravel Echo (`resources/js/echo.js`, `window.Echo`) listens to `room.{id}` (MessageSent), `movie-night.{id}`
  (VotesUpdated) and `user.{id}` (NotificationCreated). Private channels are authorized by this app's
  `/broadcasting/auth` in `routes/channels.php`, with the `broadcast` guard: the session user from `AuthSession` as a
  `GenericUser` (`$user->id`, `name`, `role`). Add `['guards' => ['broadcast']]` to every channel.
- Who may listen: guests never (no session user → `403` on every channel). `room.{id}`: any logged-in user (rooms
  are public). `movie-night.{id}`: only participants, checked with Social's `GET /api/movie-nights/{id}` and the
  user's token (`SocialClient::movieNight`); Social's `404` (not a participant) or Social down refuses. `user.{id}`:
  only that user.

- A Livewire component listens with Livewire's Echo listeners in `getListeners()`, e.g.
  `"echo-private:movie-night.{$this->nightId},.VotesUpdated" => '$refresh'` (the dot: the services send the name of
  `broadcastAs()` as it is). `$refresh` re-renders the component, which loads its data again in `render()`, so the
  page stays right even if an event is missed. `App\Livewire\Social\Shortlist` (the voting section of the movie night
  page) does this; the page itself also listens, for the host only, so the Finalize box shows the current leader.
- The notification bell (`App\Livewire\Notifications\Bell`) listens to `user.{id}` `.NotificationCreated` the same
  way. Its view polls every 30 seconds only while `window.Echo` is not connected (Reverb down), as a fallback.
- Livewire sends a component's listeners only when the page loads, so a channel whose id comes from a service must be
  known in `mount()`. **Discussion room** (`/movies/{id}/discussion`, `App\Livewire\Social\RoomPage`; list of rooms at
  `/discussions`): it loads the room and its latest messages in `mount()`; if Social was down and "Try again" works,
  it redirects to itself so the listener is registered. Messages pile up (older ones from "Load older", new ones from
  `.MessageSent` through `receive()`, which appends without duplicates), so it keeps them in properties instead of
  reloading them in `render()`; only the authors' names and avatars are loaded there (Identity bulk lookup, missing
  ones only). It dispatches `room-message-added` and `room-older-loaded` for the Alpine auto-scroll.

## Running

`composer run dev` runs `composer install` and `npm install --no-save` (exactly the versions in the lock files; nobody runs them by
hand after a pull), then starts `php artisan serve --port=8000`, `npm run dev` and `php artisan reverb:start` with `concurrently@9`; a process
that crashes restarts after 5 seconds and the others keep running (1349). `.\dev.ps1` at the root starts it with the
services. Never add `php artisan pail`: it needs `pcntl`, which does not exist on Windows.

No automated tests in the Gateway: each task's "Done when" in Azure Boards is checked by hand in the browser.
