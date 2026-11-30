# Identity API

Port **8001**. Users, authentication, roles and JWT issuing. Follows `docs/api/conventions.md`.

## Authentication

Tokens are RS256 JWTs valid for **30 minutes** (`config('jwt.ttl')`, `JWT_TTL`, default 1800 seconds), with the claims
of `docs/api/conventions.md` section 7. Identity keeps no session: logging out only tells the Gateway to forget the
token, which then expires on its own.

**Rate limits.** Register, login, forgot and reset are limited **per email address** (lowercase), in
`config/throttle.php`. Over the limit they answer `429` `"Too many attempts. Try again in N seconds."` with a
`Retry-After` header, before checking anything else (even a correct password is refused until then).

| Endpoint | Attempts | Window | Counter cleared on success |
|---|---|---|---|
| `POST /api/login` | 5 | 1 minute | yes, so only failed logins add up |
| `POST /api/register` | 5 | 10 minutes | no |
| `POST /api/password/forgot` | 3 | 10 minutes | no |
| `POST /api/password/reset` | 5 | 10 minutes | yes |

Identity only sees the Gateway's IP, so the per-IP limit is in the Gateway (`gateway/config/throttle.php`). The
limiter is the `throttle` middleware of `packages/common`; every other Identity route also has the common limit of 60
requests per minute per user (`docs/api/conventions.md`, section 6).

A user, as returned by every endpoint below:

| Field | Type | Content |
|---|---|---|
| `id` | uuid | |
| `name` | string | |
| `email` | string | always lowercase |
| `avatar` | string \| null | |
| `bio` | string \| null | |
| `role` | string | `user` or `admin` |

### POST /api/register

Creates an account with email and password and logs it in. The email is saved in lowercase, and the role is always
`user` (`role` and `is_blocked` in the request are ignored).

**Who:** guest

**Request**

| Field | Type | Rules |
|---|---|---|
| `name` | string | required, max 100 |
| `email` | string | required, valid email, max 255, not already used (in any letter case) |
| `password` | string | required, min 8, max 72 (bcrypt reads only the first 72 bytes) |
| `password_confirmation` | string | required, equal to `password` |

**Response** `201`, same body as login

```json
{"data": {"token": "eyJhbGciOiJSUzI1NiIs…", "expires_at": "2026-11-03T18:50:00Z", "user": {"id": "0193a7c0-1111-7aaa-8bbb-000000000001", "name": "Maria Makary", "email": "maria@example.com", "avatar": null, "bio": null, "role": "user"}}}
```

**Errors:** `422` invalid fields, or `email` already taken (`"The email has already been taken."`) · `429` too many attempts

**Events:** publishes `UserRegistered` after the user is saved

### POST /api/login

Logs in with email and password. The email is compared in lowercase.

**Who:** guest

**Request**

| Field | Type | Rules |
|---|---|---|
| `email` | string | required, valid email, max 255 |
| `password` | string | required, max 255 |

**Response** `200`

```json
{"data": {"token": "eyJhbGciOiJSUzI1NiIs…", "expires_at": "2026-11-03T18:50:00Z", "user": {"id": "0193a7c0-1111-7aaa-8bbb-000000000001", "name": "Maria Makary", "email": "maria@example.com", "avatar": null, "bio": null, "role": "user"}}}
```

**Errors:** `401` `"Invalid credentials."` (wrong password, unknown email, or an account created through social login
that has no password: the same answer, so nobody can tell which emails exist) · `403` `"Account blocked."` (only after
a correct password) · `422` invalid `email` or `password` · `429` too many attempts

### POST /api/logout

Accepted so the Gateway has one call for logging out. Nothing is revoked: the Gateway deletes the token from its
session and the token expires within 30 minutes.

**Who:** user

**Response** `204`, no body

**Errors:** `401` no or invalid token

### POST /api/token/refresh

Exchanges a still valid token for a new one. The user is reloaded, so the new token carries the current `name` and
`role`. The Gateway calls it when its token expires in less than 10 minutes, and right after the user changes their
name.

**Who:** user

**Response** `200`, same body as login

**Errors:** `401` no, invalid or expired token, or the user was deleted · `403` `"Account blocked."`

### GET /api/me

The current user, read from the database with the token's `sub`. Only this endpoint and `PUT /api/me/genres` add
`genre_ids` (uuid[], the user's favorite Catalog `genres.id`, sorted by id, `[]` when none); login, register and refresh
do not.

**Who:** user

**Response** `200`

```json
{"data": {"id": "0193a7c0-1111-7aaa-8bbb-000000000001", "name": "Maria Makary", "email": "maria@example.com", "avatar": null, "bio": null, "role": "user", "genre_ids": ["0193a7b0-2222-7aaa-8bbb-000000000010"]}}
```

**Errors:** `401` no, invalid or expired token, or the user was deleted · `403` `"Account blocked."`

## Social login

Google and GitHub, through Laravel Socialite in stateless mode (`config/services.php`). The browser goes to Identity
directly, never through the Gateway's HTTP client. The JWT never appears in a URL: the callback hands the Gateway a
one-time code, and the Gateway exchanges it server-side.

```
Gateway button → Gateway /auth/{provider} → GET /api/auth/{provider}/redirect → Google/GitHub
  → GET /api/auth/{provider}/callback → GATEWAY_URL/auth/callback?code=… → Gateway calls POST /api/auth/exchange → session
```

The browser must reach Identity on the host of its `APP_URL` (`localhost:8001`, the callback registered with Google
and GitHub), or the `oauth_state` cookie is lost: the Gateway links there through `IDENTITY_PUBLIC_URL`.

`{provider}` is `google` or `github` (anything else is `404`).

### GET /api/auth/{provider}/redirect

Redirects the browser (`302`) to the provider's consent page. Google asks for `openid profile email`, GitHub for
`user:email`. A random `state` (40 characters) goes to the provider and into an `oauth_state` cookie (HttpOnly,
SameSite=Lax, path `/api/auth`, 10 minutes), so a callback only works in the browser that started the login.
The Gateway's `nonce` is kept in Redis with that `state` and the one-time code is bound to it, so only the Gateway
session that started the login can redeem the code (`POST /api/auth/exchange`).

**Who:** guest (a browser link, not an API call)

**Query**

| Field | Type | Rules |
|---|---|---|
| `nonce` | string | required, 32–100 letters and digits, random per login, kept in the Gateway session |

**Errors:** `422` missing or invalid `nonce` · `404` unknown provider

### GET /api/auth/{provider}/callback

The provider sends the browser back here. Identity reads the provider's user, then, in one transaction:

1. a `social_accounts` row with this `provider` + `provider_id` exists → that user;
2. else a user with the same email exists → a `social_accounts` row is linked to it (no new account);
3. else a new user is created (`password` `NULL`, `avatar` from the provider, name from the provider or the GitHub
   username) and `UserRegistered` is written to the outbox.

Only a verified email is used: Google's `email_verified`, GitHub's primary verified email (from `user:email`).

**Response** `302` to the Gateway (`GATEWAY_URL`):

| Case | Location |
|---|---|
| Logged in | `/auth/callback?code=<64 characters>` (valid 60 seconds, once) |
| The user is blocked (nothing is linked) | `/login?error=blocked` |
| The user cancelled, the provider rejected the code, or `state` does not match the `oauth_state` cookie | `/login?error=cancelled` |
| No verified email from the provider | `/login?error=no_email` |

### POST /api/auth/exchange

Exchanges the one-time code from the callback for a token. The code is deleted on the first try (`Cache::pull`, in
Redis), so it works only once, and expires after **60 seconds**.

**Who:** guest

**Request**

| Field | Type | Rules |
|---|---|---|
| `code` | string | required, max 100 |
| `nonce` | string | required, the same `nonce` the Gateway sent to `/redirect` (32–100 letters and digits) |

**Response** `200`, same body as login

**Errors:** `401` `"Invalid or expired code."` (unknown, already used, older than 60 seconds, or made for another
`nonce`: the code is deleted anyway) · `403` `"Account blocked."` · `422` no `code`, or a missing or invalid `nonce`

## Profile

The logged-in user changes their own account. Every endpoint here answers `401` with no or an invalid token, or when
the user was deleted, and `403` `"Account blocked."` for a blocked user. `email`, `role` and `is_blocked` cannot be
changed here.

### PUT /api/me

Sets the name and the bio. Both are trimmed. A missing, empty or blank `bio` clears it. The token keeps the old name
until it is refreshed, so the Gateway calls `POST /api/token/refresh` right after a rename.

**Who:** user

**Request**

| Field | Type | Rules |
|---|---|---|
| `name` | string | required, max 100 |
| `bio` | string \| null | optional, max 500 |

**Response** `200`, the user as in `GET /api/me`

```json
{"data": {"id": "0193a7c0-1111-7aaa-8bbb-000000000001", "name": "Maria Makary", "email": "maria@example.com", "avatar": null, "bio": null, "role": "user", "genre_ids": []}}
```

**Errors:** `422` invalid `name` or `bio`

### POST /api/me/avatar

Uploads a new avatar as `multipart/form-data` (POST, because PHP does not read files sent with PUT). The file is checked
by its content, not its name, saved as `public/avatars/<uuid>.<jpg|png>` and served by Identity itself; `avatar` becomes
its full URL. The previous avatar file is deleted (an avatar from Google or GitHub is only replaced, never deleted).

**Who:** user

**Request**

| Field | Type | Rules |
|---|---|---|
| `avatar` | file | required, jpg or png, max 2 MB |

**Response** `200`, the user as in `GET /api/me`

```json
{"data": {"id": "0193a7c0-1111-7aaa-8bbb-000000000001", "name": "Maria Makary", "email": "maria@example.com", "avatar": "http://localhost:8001/avatars/0193a7c5-3333-7aaa-8bbb-000000000020.png", "bio": null, "role": "user", "genre_ids": []}}
```

**Errors:** `422` on `avatar`: missing, not a jpg or png (a gif, also one renamed to `.png`), or over 2 MB

### PUT /api/me/password

Changes the password. Tokens already issued stay valid until they expire.

**Who:** user

**Request**

| Field | Type | Rules |
|---|---|---|
| `current_password` | string | the password used today, max 255 |
| `password` | string | required, min 8, max 72 (bcrypt reads only the first 72 bytes) |
| `password_confirmation` | string | required, equal to `password` |

**Response** `204`, no body

**Errors:** `422` on `current_password`: `"The current password is incorrect."` (wrong or missing), or
`"This account has no password yet. Use 'Forgot password' to set one."` (an account created through social login) ·
`422` invalid `password`

### PUT /api/me/genres

Replaces the user's favorite genres with this list. An empty list clears them. The ids are Catalog `genres.id`; Identity
does not check them with Catalog.

**Who:** user

**Request**

| Field | Type | Rules |
|---|---|---|
| `genre_ids` | uuid[] | required (can be empty), at most 20, each a UUID, no id twice (in any letter case) |

**Response** `200`, the user as in `GET /api/me`, with the new `genre_ids`

```json
{"data": {"id": "0193a7c0-1111-7aaa-8bbb-000000000001", "name": "Maria Makary", "email": "maria@example.com", "avatar": null, "bio": null, "role": "user", "genre_ids": ["0193a7b0-2222-7aaa-8bbb-000000000010", "0193a7b0-2222-7aaa-8bbb-000000000011"]}}
```

**Errors:** `401` no or invalid token, or the user was deleted · `403` `"Account blocked."` · `422` `genre_ids` missing,
not a list or more than 20 ids (`errors.genre_ids`), or an id that is not a UUID or is repeated
(`errors.genre_ids.<position>`)

**Events:** publishes `UserGenresUpdated` with the full new list, after the change is saved

## Password reset

Every email field of this API (register, login, forgot, reset) refuses control characters such as line breaks, with
`422` on `email`.

### POST /api/password/forgot

Emails a reset link to the account, if it exists. The answer is always the same, so nobody can tell which emails
exist. The link goes to the Gateway page `<GATEWAY_URL>/reset-password?token=…&email=…` and works once, for
**60 minutes**. Asking again replaces the older link. Accounts created through social login get a link too.

**Who:** guest

**Request**

| Field | Type | Rules |
|---|---|---|
| `email` | string | required, valid email, max 255 |

**Response** `200`, also for an unknown email

```json
{"data": {"message": "If this email exists, we sent you a link."}}
```

**Errors:** `422` invalid `email` · `429` too many attempts

### POST /api/password/reset

Sets a new password with the token from the link, then deletes the token. Works for social-login accounts too: it sets
their first password. Tokens already issued stay valid until they expire.

**Who:** guest

**Request**

| Field | Type | Rules |
|---|---|---|
| `email` | string | required, valid email, max 255 |
| `token` | string | required, from the link |
| `password` | string | required, min 8, max 72 (bcrypt reads only the first 72 bytes) |
| `password_confirmation` | string | required, equal to `password` |

**Response** `204`, no body

**Errors:** `422` on `token`: `"This password reset link is invalid or has expired."` (wrong, used or expired token, or
an unknown email) · `422` other invalid fields · `429` too many attempts

## Users

What other services and pages may know about a user: built by `PublicUserResource`, **never** with the email or the
role. Blocked users are still returned by id, so their old content keeps a name.

A public user:

| Field | Type | Content |
|---|---|---|
| `id` | uuid | Identity `users.id` |
| `name` | string | |
| `avatar` | string \| null | |
| `bio` | string \| null | |
| `created_at` | date | when the account was created |

### GET /api/users/{id}

One user.

**Who:** guest

**Response** `200`

```json
{"data": {"id": "0193a7c0-1111-7aaa-8bbb-000000000001", "name": "Maria Makary", "avatar": null, "bio": "Sci-fi first.", "created_at": "2026-10-30T18:20:00Z"}}
```

**Errors:** `404` `"User not found."` (unknown id) · `404` `"Not found."` (`id` is not a UUID)

### GET /api/users

Public users for a list of ids, in one call, for every page that shows authors (reviews, lists, the feed, followers).
Guests can call it, so authors show for guests too.

Results come **in the order of the ids**. Unknown ids are skipped (a user may have been deleted), so the result can be
shorter than the request. A repeated id is returned once. Not paginated.

**Who:** guest

**Request**

| Field | Type | Rules |
|---|---|---|
| `ids` | string | query, required, comma-separated Identity user ids, each a UUID, at most 100 |

`GET /api/users?ids=0193a7c0-2222-7aaa-8bbb-000000000002,0193a7c0-1111-7aaa-8bbb-000000000001`

**Response** `200`

```json
{
  "data": [
    {"id": "0193a7c0-2222-7aaa-8bbb-000000000002", "name": "Tonio Jreige", "avatar": null, "bio": null, "created_at": "2026-10-31T09:00:00Z"},
    {"id": "0193a7c0-1111-7aaa-8bbb-000000000001", "name": "Maria Makary", "avatar": null, "bio": "Sci-fi first.", "created_at": "2026-10-30T18:20:00Z"}
  ]
}
```

**Errors:** `422` `ids` missing or empty, more than 100 ids, or an id that is not a UUID (`errors.ids` or
`errors.ids.<position>`)

### GET /api/users/search

Finds people by name, to invite them or follow them. Matches any part of the name in any letter case; `%` and `_` are
plain characters. Blocked users are left out. At most **10** users, sorted by name. Not paginated.

**Who:** user

**Request**

| Field | Type | Rules |
|---|---|---|
| `q` | string | query, required, 2 to 100 characters |

**Response** `200`, same items as `GET /api/users`

```json
{"data": [{"id": "0193a7c0-1111-7aaa-8bbb-000000000001", "name": "Maria Makary", "avatar": null, "bio": "Sci-fi first.", "created_at": "2026-10-30T18:20:00Z"}]}
```

**Errors:** `401` no or invalid token · `422` `q` missing, shorter than 2 or longer than 100 characters

## Admin: user management

Used by the Gateway's `/admin/users` page (1273). Every route needs an **admin** token (`jwt` + `admin` middleware):
a normal user gets `403` `"This action is unauthorized."`. The events go out after the database transaction commits,
with the payloads of `docs/events.md`, and only when something changed: blocking a blocked user answers `200` and
publishes nothing.

An admin user:

| Field | Type | Content |
|---|---|---|
| `id` | uuid | |
| `name` | string | |
| `email` | string | always lowercase |
| `avatar` | string \| null | |
| `role` | string | `user` or `admin` |
| `is_blocked` | boolean | a blocked user cannot log in or refresh a token (`403` `"Account blocked."`) |
| `created_at` | date | when the account was created |

### GET /api/admin/users

Every user, blocked users and admins included, newest first.

**Who:** admin

**Request**

| Field | Type | Rules |
|---|---|---|
| `q` | string | query, optional, max 100: matches any part of the name **or** the email, in any letter case; `%` and `_` are plain characters. Empty lists everyone |
| `page` | integer | query, default 1 |
| `per_page` | integer | query, default 20, max 100 |

**Response** `200`

```json
{
  "data": [
    {"id": "0193a7c0-1111-7aaa-8bbb-000000000001", "name": "Maria Makary", "email": "maria@example.com", "avatar": null, "role": "user", "is_blocked": false, "created_at": "2026-10-30T18:20:00Z"}
  ],
  "meta": {"current_page": 1, "last_page": 1, "total": 1}
}
```

**Errors:** `401` no or invalid token · `403` not an admin · `422` `q` longer than 100 characters

### PATCH /api/admin/users/{id}/block

Sets `is_blocked` to `true`. Engagement and Social hide the user's reviews, lists and activity when they receive the
event. Another admin can be blocked. Like a deleted user, a token the user already holds is refused by Identity at once
but accepted by the other services until it expires; the Gateway logs them out at its next refresh.

**Who:** admin

**Response** `200`, the admin user

**Errors:** `401` no or invalid token · `403` not an admin · `404` `"User not found."` (`"Not found."` when `id` is not
a UUID) · `422` `"You cannot block your own account."`

**Events:** publishes `UserBlocked`, only when the user was not blocked

### PATCH /api/admin/users/{id}/unblock

Sets `is_blocked` back to `false`: the user can log in again and their content shows again (reviews an admin hid stay
hidden).

**Who:** admin

**Response** `200`, the admin user

**Errors:** `401` no or invalid token · `403` not an admin · `404` `"User not found."`

**Events:** publishes `UserUnblocked`, only when the user was blocked

### DELETE /api/admin/users/{id}

Deletes the account with its favorite genres, a pending password reset and its uploaded avatar file (an avatar from
Google or GitHub is only a URL, nothing to delete). The other services delete their data when they receive the event.
Identity refuses a token the user still holds at once (`GET /api/me` and refresh answer `401`); the other
services only check the signature, so it works there until it expires (at most 30 minutes).

**Who:** admin

**Response** `204`

**Errors:** `401` no or invalid token · `403` not an admin · `404` `"User not found."` · `422`
`"You cannot delete your own account."`

**Events:** publishes `UserDeleted`
## Admin

### GET /api/stats

User numbers for the admin dashboard ("Users" card and signups chart). Counts every account in the database.

**Who:** admin (`jwt` + `admin`)

**Response** `200`

| Field | Type | Content |
|---|---|---|
| `total_users` | integer | every account, blocked and admins included |
| `blocked_users` | integer | accounts with `is_blocked` |
| `admins` | integer | accounts with role `admin` |
| `signups` | `[{date, count}]` | new accounts per day for the **last 30 days** (today included, UTC days), oldest first; always 30 entries, `count: 0` for a day without signups |

```json
{
  "data": {
    "total_users": 42,
    "blocked_users": 2,
    "admins": 1,
    "signups": [
      {"date": "2026-10-20", "count": 0},
      {"date": "2026-10-21", "count": 3},
      {"date": "2026-11-18", "count": 1}
    ]
  }
}
```

(Shortened: `signups` always has 30 entries.)

**Errors:** `401` no or invalid token · `403` `"This action is unauthorized."` (not an admin)
