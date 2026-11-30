# Event contracts

How services tell each other that something happened, through RabbitMQ. Publishers and consumers live in different
Laravel projects with no shared classes, so **this document is the contract**: publish exactly these fields, and read
exactly these fields.

## 1. RabbitMQ setup

- One **topic exchange**: `movieplatform.events` (durable).
- **Routing key** = the event name in dot form: `ReviewCreated` → `review.created`.
- Each **consuming** service has one durable queue, `<service>.events`, and a dead-letter queue,
  `<service>.events.dlq`. The service declares the exchange, both queues and its bindings **in code when its
  `events:consume` worker starts**, from its `config/events.php`. Declaring something that already exists does nothing.
- Only **engagement, social, intelligence and notification** consume events. Identity and Catalog only publish.
  Every publisher writes its events to its `outbox` table first; its `events:relay` worker sends them (section 3).

| Queue | Bound routing keys |
|---|---|
| `engagement.events` | `user.blocked`, `user.unblocked`, `user.deleted`, `movie.deleted`, `review.analyzed` |
| `social.events` | `user.blocked`, `user.unblocked`, `user.deleted`, `movie.deleted`, `rating.added`, `review.created`, `review.updated`, `movie.watched`, `list.created` |
| `intelligence.events` | `user.genres_updated`, `user.deleted`, `movie.deleted`, `rating.added`, `review.created`, `review.updated`, `movie.watched` |
| `notification.events` | `user.registered`, `user.deleted`, `user.followed`, `movie_night.invite_sent`, `movie_night.invite_answered`, `movie_night.finalized` |

Dead letters: each `<service>.events` queue is declared with `x-dead-letter-exchange: ""` and
`x-dead-letter-routing-key: <service>.events.dlq`, so a rejected message moves to that service's DLQ.

## 2. Envelope

Every message has the same envelope. Only `data` changes per event.

```json
{
  "event": "ReviewCreated",
  "id": "0193a7d4-2c1b-7e5f-8a9b-0c1d2e3f4a5b",
  "occurred_at": "2026-11-03T18:20:00Z",
  "data": { }
}
```

| Field | Type | Content |
|---|---|---|
| `event` | string | The event name in PascalCase |
| `id` | uuid | Unique per event: the id of its `outbox` row, so a row sent twice has the same id and consumers skip the copy |
| `occurred_at` | ISO-8601 UTC | When it happened (the outbox row's `created_at`, not when the relay sent it) |
| `data` | object | The event's fields below |

Message properties: persistent (`delivery_mode` 2), `content_type: application/json`, `message_id` = the envelope `id`.

## 3. Rules

**Publishing: the outbox (task 1319)**

- A service never calls RabbitMQ in a request. It writes the event into its own `outbox` table **in the same
  database transaction as its data**, with `Outbox::add($routingKey, $data)` (`packages/common`): both are saved or
  neither is, so an event never describes data that was rolled back, and RabbitMQ being down never fails a request or
  loses an event. `Outbox::add()` outside a transaction throws.
- The `events:relay` worker (from the service's `composer run dev`, next to `events:consume`; never a Docker
  container) sends the waiting rows **in the order they were written**, waits for RabbitMQ to confirm each one, then
  sets its `published_at`. When RabbitMQ is down it keeps the rows, notes `attempts` and `last_error`, and tries again
  every 5 seconds; the events go out as soon as RabbitMQ is back. Published rows are deleted after **7 days**.
- A crash between sending and saving `published_at` sends the row again: same envelope `id`, so consumers skip it
  (`processed_events`). Delivery is at least once, never zero.
- `outbox` (one per publishing service: identity, catalog, engagement, social, intelligence): `id` uuid (the event id),
  `position` bigint identity (the order), `routing_key` varchar(100), `payload` json (the event's `data`, kept as
  written: `json`, not `jsonb`, which would reorder the keys), `created_at`, `published_at` null until sent,
  `attempts`, `last_error`. The migration comes from `packages/common` for every service with `'outbox' => true` in
  its `config/events.php`.
- Send the ids consumers need plus the few values they would otherwise have to ask for (e.g. a name for a
  notification text). Not whole records.
- All ids are **UUID strings**. `user_id` = Identity `users.id`, `movie_id` = Catalog `movies.id` (never `tmdb_id`).

**Consuming**

- Handlers are **idempotent**: an envelope `id` already in `processed_events` is acknowledged and skipped.
- On success: ack. On failure: retry up to 3 times, then reject without requeue, so the message goes to the DLQ.
  `php artisan events:replay-dlq` moves dead letters back after a fix.
- An event with no handler in `config/events.php` is acknowledged and skipped. A message that is not valid JSON or has
  no uuid `id` goes straight to the DLQ, without retries.
- How to write a handler: `packages/common/README.md`, "Consuming an event".
- **Ignore fields you don't know.** That is what makes adding a field safe.
- The `events:consume` worker starts from the service's `composer run dev` script, next to its `php -S` server.
  Never as a Docker container.

**Changing a contract**

- **Adding** a field: allowed. Update this document in the same PR.
- **Renaming or removing** a field, or changing its type or meaning: tell every consumer listed for that event
  **first**, and change publisher and consumers together.
- New event: add it here first (name, routing key, fields, publisher, consumers), then code it.
- Each publisher reviews their own events in the PR that changes this file.

## 4. Events

| Event | Routing key | Publisher | Consumers |
|---|---|---|---|
| [UserRegistered](#userregistered) | `user.registered` | Identity | Notification |
| [UserGenresUpdated](#usergenresupdated) | `user.genres_updated` | Identity | Intelligence |
| [UserBlocked](#userblocked) | `user.blocked` | Identity | Engagement, Social |
| [UserUnblocked](#userunblocked) | `user.unblocked` | Identity | Engagement, Social |
| [UserDeleted](#userdeleted) | `user.deleted` | Identity | Engagement, Social, Intelligence, Notification |
| [MovieDeleted](#moviedeleted) | `movie.deleted` | Catalog | Engagement, Social, Intelligence |
| [RatingAdded](#ratingadded) | `rating.added` | Engagement | Intelligence, Social |
| [ReviewCreated](#reviewcreated) | `review.created` | Engagement | Intelligence, Social |
| [ReviewUpdated](#reviewupdated) | `review.updated` | Engagement | Intelligence, Social |
| [MovieWatched](#moviewatched) | `movie.watched` | Engagement | Intelligence, Social |
| [ListCreated](#listcreated) | `list.created` | Engagement | Social |
| [ReviewAnalyzed](#reviewanalyzed) | `review.analyzed` | Intelligence | Engagement |
| [UserFollowed](#userfollowed) | `user.followed` | Social | Notification |
| [MovieNightInviteSent](#movienightinvitesent) | `movie_night.invite_sent` | Social | Notification |
| [MovieNightInviteAnswered](#movienightinviteanswered) | `movie_night.invite_answered` | Social | Notification |
| [MovieNightFinalized](#movienightfinalized) | `movie_night.finalized` | Social | Notification |

### Identity

#### UserRegistered

`user.registered` · a new account was created (email or social login) · → Notification (welcome notification)

| Field | Type | Notes |
|---|---|---|
| `user_id` | uuid | |
| `name` | string | |
| `email` | string | |

```json
{"user_id": "0193a7c0-1111-7aaa-8bbb-000000000001", "name": "Maria Makary", "email": "maria@example.com"}
```

#### UserGenresUpdated

`user.genres_updated` · the user changed their favourite genres · → Intelligence (taste profile)

| Field | Type | Notes |
|---|---|---|
| `user_id` | uuid | |
| `genre_ids` | uuid[] | The **full** new list (Catalog `genres.id`), not a diff. Can be empty. |

```json
{"user_id": "0193a7c0-1111-7aaa-8bbb-000000000001", "genre_ids": ["0193a7b0-2222-7aaa-8bbb-000000000010", "0193a7b0-2222-7aaa-8bbb-000000000011"]}
```

#### UserBlocked

`user.blocked` · an admin blocked the user · → Engagement (set `author_blocked` on their reviews and lists), Social (hide their
activity). Notification does not consume it: a blocked user cannot log in, and their notifications are still there
after an unblock.

| Field | Type | Notes |
|---|---|---|
| `user_id` | uuid | |

```json
{"user_id": "0193a7c0-1111-7aaa-8bbb-000000000001"}
```

#### UserUnblocked

`user.unblocked` · an admin unblocked the user · → Engagement (clear `author_blocked` on their reviews and lists; reviews an admin
hid with `is_hidden` stay hidden), Social (show their activity again)

| Field | Type | Notes |
|---|---|---|
| `user_id` | uuid | |

```json
{"user_id": "0193a7c0-1111-7aaa-8bbb-000000000001"}
```

#### UserDeleted

`user.deleted` · the account was deleted · → Engagement, Social, Intelligence (taste profile and recommendations),
Notification (delete or anonymise that user's data)

| Field | Type | Notes |
|---|---|---|
| `user_id` | uuid | |

```json
{"user_id": "0193a7c0-1111-7aaa-8bbb-000000000001"}
```

### Catalog

#### MovieDeleted

`movie.deleted` · an admin deleted a movie from the local database · → Engagement (remove its ratings, reviews,
watchlist and history entries and list items), Social (remove its chat room and messages, open shortlist candidates
and feed entries), Intelligence (remove it from recommendations and taste profiles)

| Field | Type | Notes |
|---|---|---|
| `movie_id` | uuid | Catalog `movies.id` of the deleted movie |

```json
{"movie_id": "0193a7c1-3333-7aaa-8bbb-000000000100"}
```

### Engagement

#### RatingAdded

`rating.added` · a user rated a movie, **or changed their rating** (one rating per user and movie) · → Intelligence,
Social

| Field | Type | Notes |
|---|---|---|
| `rating_id` | uuid | |
| `user_id` | uuid | |
| `movie_id` | uuid | |
| `score` | integer 1–5 | The current score |

```json
{"rating_id": "0193a7d0-5555-7aaa-8bbb-000000000300", "user_id": "0193a7c0-1111-7aaa-8bbb-000000000001", "movie_id": "0193a7c1-3333-7aaa-8bbb-000000000100", "score": 4}
```

#### ReviewCreated

`review.created` · a user wrote a review · → Intelligence (sentiment analysis), Social (activity feed)

| Field | Type | Notes |
|---|---|---|
| `review_id` | uuid | |
| `user_id` | uuid | |
| `movie_id` | uuid | |
| `body` | string | The review text, needed for sentiment analysis |

```json
{"review_id": "0193a7d1-6666-7aaa-8bbb-000000000400", "user_id": "0193a7c0-1111-7aaa-8bbb-000000000001", "movie_id": "0193a7c1-3333-7aaa-8bbb-000000000100", "body": "Loved the ending, the soundtrack is amazing."}
```

#### ReviewUpdated

`review.updated` · the author edited the review text · → Intelligence (analyse again), Social

Same fields as [ReviewCreated](#reviewcreated), with the new `body`.

#### MovieWatched

`movie.watched` · a movie was added to the user's watch history · → Intelligence, Social

| Field | Type | Notes |
|---|---|---|
| `user_id` | uuid | |
| `movie_id` | uuid | |
| `watched_at` | ISO-8601 UTC | When the user watched it (may be earlier than `occurred_at`) |

```json
{"user_id": "0193a7c0-1111-7aaa-8bbb-000000000001", "movie_id": "0193a7c1-3333-7aaa-8bbb-000000000100", "watched_at": "2026-11-02T21:00:00Z"}
```

#### ListCreated

`list.created` · a user created a custom list · → Social (activity feed, only if public)

| Field | Type | Notes |
|---|---|---|
| `list_id` | uuid | |
| `user_id` | uuid | |
| `title` | string | |
| `is_public` | boolean | Social ignores private lists |

```json
{"list_id": "0193a7d2-7777-7aaa-8bbb-000000000500", "user_id": "0193a7c0-1111-7aaa-8bbb-000000000001", "title": "Best of Nolan", "is_public": true}
```

### Intelligence

#### ReviewAnalyzed

`review.analyzed` · sentiment analysis of a review finished · → Engagement (stores it on the review)

| Field | Type | Notes |
|---|---|---|
| `review_id` | uuid | |
| `label` | `positive` \| `neutral` \| `negative` | Stored as `reviews.sentiment_label` |
| `score` | number 0–1 | Model confidence, stored as `reviews.sentiment_score` |

```json
{"review_id": "0193a7d1-6666-7aaa-8bbb-000000000400", "label": "positive", "score": 0.94}
```

### Social

#### UserFollowed

`user.followed` · a user started following another user · → Notification (tell the followed user)

| Field | Type | Notes |
|---|---|---|
| `follower_id` | uuid | Who follows |
| `follower_name` | string | For the notification text |
| `following_id` | uuid | Who is followed (receives the notification) |

```json
{"follower_id": "0193a7c0-1111-7aaa-8bbb-000000000002", "follower_name": "Joy Alahel", "following_id": "0193a7c0-1111-7aaa-8bbb-000000000001"}
```

#### MovieNightInviteSent

`movie_night.invite_sent` · the host invited a user to a movie night · → Notification (tell the invited user)

| Field | Type | Notes |
|---|---|---|
| `movie_night_id` | uuid | |
| `host_id` | uuid | |
| `host_name` | string | For the notification text |
| `user_id` | uuid | The invited user |
| `scheduled_at` | ISO-8601 UTC | |

```json
{"movie_night_id": "0193a7d3-8888-7aaa-8bbb-000000000600", "host_id": "0193a7c0-1111-7aaa-8bbb-000000000001", "host_name": "Maria Makary", "user_id": "0193a7c0-1111-7aaa-8bbb-000000000003", "scheduled_at": "2026-11-07T19:00:00Z"}
```

#### MovieNightInviteAnswered

`movie_night.invite_answered` · an invited user accepted or declined · → Notification (tell the host)

| Field | Type | Notes |
|---|---|---|
| `movie_night_id` | uuid | |
| `host_id` | uuid | Receives the notification |
| `user_id` | uuid | Who answered |
| `user_name` | string | For the notification text |
| `status` | `accepted` \| `declined` | |

```json
{"movie_night_id": "0193a7d3-8888-7aaa-8bbb-000000000600", "host_id": "0193a7c0-1111-7aaa-8bbb-000000000001", "user_id": "0193a7c0-1111-7aaa-8bbb-000000000003", "user_name": "Tonio Jreige", "status": "accepted"}
```

#### MovieNightFinalized

`movie_night.finalized` · voting closed and the movie is chosen · → Notification (tell every accepted participant)

| Field | Type | Notes |
|---|---|---|
| `movie_night_id` | uuid | |
| `host_id` | uuid | |
| `participant_ids` | uuid[] | Users who accepted, without the host |
| `winner_movie_id` | uuid | Catalog `movies.id` |
| `winner_movie_title` | string | For the notification text |
| `scheduled_at` | ISO-8601 UTC | |
| `location` | string or null | |
| `meeting_link` | string or null | |

```json
{"movie_night_id": "0193a7d3-8888-7aaa-8bbb-000000000600", "host_id": "0193a7c0-1111-7aaa-8bbb-000000000001", "participant_ids": ["0193a7c0-1111-7aaa-8bbb-000000000003"], "winner_movie_id": "0193a7c1-3333-7aaa-8bbb-000000000100", "winner_movie_title": "Inception", "scheduled_at": "2026-11-07T19:00:00Z", "location": null, "meeting_link": "https://meet.example.com/abc"}
```
