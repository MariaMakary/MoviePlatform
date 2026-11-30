{{-- Movie page (1340, mockups movie-desktop.jpg and movie-phone.jpg). Every block that has nothing to show is hidden
     (no trailer, no cast, in no list); a service that is down shows its notice in its own block only. --}}
<div class="space-y-12 max-sm:pb-24">
    @if ($this->isUnavailable('movie'))
        <x-service-unavailable :service="$unavailable['movie']" :retry="true" />
    @else
        @php
            $backdrop = $movie['backdrop_url'];
            $poster = $movie['poster_url'];
            $runtime = $movie['runtime'] ? intdiv($movie['runtime'], 60).'h '.($movie['runtime'] % 60).'m' : null;
            $rated = (float) ($movie['vote_average'] ?? 0) > 0;
        @endphp

        {{-- Header: backdrop, poster, title, both ratings, year, runtime, genres and the actions --}}
        <section class="relative -mx-4 -mt-6 overflow-hidden sm:-mx-6 sm:rounded-b-2xl lg:mx-0 lg:rounded-2xl">
            @if ($backdrop)
                <img src="{{ $backdrop }}" alt="" class="absolute inset-0 h-full w-full object-cover object-[center_20%]">
            @endif
            <div class="absolute inset-0 bg-linear-to-r from-jet via-jet/90 to-jet/35" aria-hidden="true"></div>
            <div class="absolute inset-0 bg-linear-to-t from-jet to-transparent to-55%" aria-hidden="true"></div>

            <div class="relative flex flex-col gap-5 px-4 pt-24 pb-8 sm:flex-row sm:items-end sm:gap-9 sm:px-8 sm:pt-32 sm:pb-10">
                <div class="aspect-2/3 w-30 shrink-0 overflow-hidden rounded-xl bg-surface-2 shadow-2xl ring-1 ring-line sm:w-44 lg:w-55">
                    @if ($poster)
                        <img src="{{ $poster }}" alt="Poster of {{ $movie['title'] }}" class="h-full w-full object-cover">
                    @endif
                </div>

                <div class="min-w-0 flex-1">
                    <h1 class="font-display text-4xl leading-[0.95] font-bold wrap-anywhere text-fg sm:text-5xl lg:text-6xl">{{ $movie['title'] }}</h1>

                    {{-- TMDB's rating and the KAIA members' rating, shown separately --}}
                    <p class="mt-3.5 flex flex-wrap items-center gap-x-4.5 gap-y-1.5 text-[15px] text-muted">
                        @if ($rated)
                            <span class="inline-flex items-center gap-1.5 font-semibold text-fg">
                                <x-icons.star class="h-4 w-4 text-neon-rose" />
                                {{ number_format($movie['vote_average'], 1) }} on TMDB
                            </span>
                        @else
                            <span class="rounded-md bg-surface-2 px-2 py-0.5 text-xs font-semibold text-cerulean-light" title="No TMDB votes yet">New</span>
                        @endif
                        <livewire:engagement.rating-summary :movie-id="$movie['id']" :key="'summary-'.$movie['id']" />
                        @if ($movie['release_date'])
                            @if ($upcoming)
                                <span class="font-medium text-cerulean-light">Out <x-date :value="$movie['release_date']" format="j M Y" /></span>
                            @else
                                <span>{{ $movie['year'] }}</span>
                <div class="min-w-0 flex-1 space-y-4">
                    <div>
                        <h1 class="text-3xl font-bold tracking-tight wrap-anywhere text-fg sm:text-5xl">{{ $movie['title'] }}</h1>
                        <p class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
                            @if ($movie['release_date'])
                                <span>
                                    @if ($upcoming)
                                        <span class="font-medium text-cerulean-light">Out <x-date :value="$movie['release_date']" format="j M Y" /></span>
                                    @else
                                        {{ $movie['year'] }}
                                    @endif
                                </span>
                            @endif
                            @if ($runtime)
                                <span aria-hidden="true">·</span><span>{{ $runtime }}</span>
                            @endif
                            @if ((float) ($movie['vote_average'] ?? 0) > 0)
                                <span aria-hidden="true">·</span>
                                <span class="inline-flex items-center gap-1 font-semibold text-fg" aria-label="TMDB rating {{ number_format($movie['vote_average'], 1) }} out of 10">
                                    <x-icons.star class="h-4 w-4 text-neon-rose" />
                                    <span aria-hidden="true">{{ number_format($movie['vote_average'], 1) }}<span class="font-normal text-muted">/10</span></span>
                                </span>
                            @else
                                {{-- No TMDB votes yet (1327): never ★ 0.0. --}}
                                <span aria-hidden="true">·</span>
                                <span class="rounded-md bg-surface-2 px-2 py-0.5 text-xs font-semibold text-cerulean-light" title="No TMDB votes yet">New</span>
                            @endif
                        @endif
                        @if ($runtime)
                            <span>{{ $runtime }}</span>
                        @endif
                    </p>

                    @if ($movie['genres'] !== [])
                        <ul class="mt-4 flex flex-wrap gap-2" aria-label="Genres">
                            @foreach ($movie['genres'] as $genre)
                                <li>
                                    <a href="{{ route('search', ['genre' => $genre['id']]) }}"
                                       class="inline-flex h-11 items-center rounded-full border border-line bg-surface-1 px-4 text-sm text-fg transition hover:border-cerulean/60 focus-visible:ring-2 focus-visible:ring-cerulean focus-visible:outline-none">{{ $genre['name'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    {{-- One set of actions. From sm: a row with "Add to watchlist" as the only pink button. Below sm: a bar
                         fixed at the bottom of the screen (watchlist, rate, watched, more). --}}
                    <div class="flex items-center gap-2.5 sm:mt-6 sm:flex-wrap
                                max-sm:fixed max-sm:inset-x-0 max-sm:bottom-0 max-sm:z-20 max-sm:gap-2 max-sm:border-t max-sm:border-line max-sm:bg-jet max-sm:px-4 max-sm:pt-3 max-sm:pb-[calc(0.75rem+env(safe-area-inset-bottom))]">
                        <div class="max-sm:flex-1">
                            <livewire:engagement.watchlist-button :movie-id="$movie['id']" :primary="true" :key="'watchlist-'.$movie['id']" />
                        </div>
                        <livewire:engagement.rate-movie :movie-id="$movie['id']" :show-average="false" :in-bar="true" :key="'rating-'.$movie['id']" />
                        <livewire:engagement.mark-watched-button :movie-id="$movie['id']" :in-bar="true" :key="'watched-'.$movie['id']" />

                        {{-- From sm these sit in the row (display: contents); below sm they open from the "More" button. --}}
                        <div class="relative sm:contents" x-data="{ more: false }" x-on:click.outside="more = false" x-on:keydown.escape.window="more = false">
                            <button type="button" x-on:click="more = ! more" :aria-expanded="more.toString()" aria-label="More actions"
                                    class="inline-flex h-12 w-12 items-center justify-center rounded-lg bg-surface-2 text-fg ring-1 ring-line sm:hidden focus-visible:ring-2 focus-visible:ring-cerulean focus-visible:outline-none">
                                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.75"/><circle cx="12" cy="12" r="1.75"/><circle cx="19" cy="12" r="1.75"/></svg>
                            </button>

                            <div :class="more ? 'max-sm:flex' : 'max-sm:hidden'"
                                 class="sm:contents max-sm:absolute max-sm:right-0 max-sm:bottom-full max-sm:mb-3 max-sm:flex-col max-sm:items-end max-sm:gap-2">
                                <livewire:engagement.add-to-list-button :movie-id="$movie['id']" :icon-only="true" :key="'lists-'.$movie['id']" />
                                <a href="{{ route('movies.discussion', $movie['id']) }}" title="Discussion"
                                   class="inline-flex h-12 w-12 items-center justify-center rounded-lg bg-surface-2 text-fg ring-1 ring-line transition hover:bg-surface-1 focus-visible:ring-2 focus-visible:ring-cerulean focus-visible:outline-none">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg>
                                    <span class="sr-only">Discussion</span>
                                </a>
                                @if ($upcoming)
                                    <livewire:intelligence.add-to-calendar :title="'Release: '.$movie['title']" :start="$movie['release_date']" :all-day="true"
                                        :description="$movie['overview']" :url="route('movies.show', $movie['id'])" :key="'calendar-'.$movie['id']" />
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Two columns: Overview and trailer; side panel with Director, Details and In lists --}}
        <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-12">
            <div class="space-y-9">
                <section aria-labelledby="overview-title">
                    <h2 id="overview-title" class="text-2xl font-bold text-fg sm:text-3xl">Overview</h2>
                    <p class="mt-3.5 max-w-[68ch] text-[17px] leading-relaxed wrap-anywhere text-muted">{{ $movie['overview'] ?? 'No overview yet.' }}</p>
                </section>

                {{-- Click to play: YouTube loads only when the play button is pressed. No trailer: hidden. --}}
                @if ($movie['trailer_key'])
                    <section aria-label="Trailer" x-data="{ playing: false }" wire:ignore
                             class="relative aspect-video overflow-hidden rounded-2xl bg-black ring-1 ring-line">
                        <template x-if="playing">
                            <iframe src="https://www.youtube-nocookie.com/embed/{{ rawurlencode($movie['trailer_key']) }}?autoplay=1"
                                    title="Trailer of {{ $movie['title'] }}" class="absolute inset-0 h-full w-full"
                                    allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                                    referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                        </template>
                        <button type="button" x-show="! playing" x-on:click="playing = true"
                                class="group absolute inset-0 flex h-full w-full flex-col items-center justify-center gap-3 font-semibold text-fg focus-visible:ring-2 focus-visible:ring-cerulean focus-visible:outline-none focus-visible:ring-inset">
                            @if ($backdrop)
                                <img src="{{ $backdrop }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover brightness-60">
                            @endif
                            <span class="relative flex h-19 w-19 items-center justify-center rounded-full bg-fg text-jet transition group-hover:scale-105 motion-reduce:transition-none">
                                <svg class="ml-1 h-7 w-7" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4v16l13-8z"/></svg>
                            </span>
                            <span class="relative">Play trailer</span>
                            <span class="relative text-sm font-normal text-muted">Loads YouTube when you press play</span>
                        </button>
                    </section>
                @endif
            </div>

            <aside class="space-y-4" aria-label="About this movie">
                @if ($movie['directors'] !== [])
                    <section class="rounded-2xl border border-line bg-surface-1 p-5" aria-labelledby="director-title">
                        <h2 id="director-title" class="text-xl font-bold text-fg">{{ count($movie['directors']) > 1 ? 'Directors' : 'Director' }}</h2>
                        <ul class="mt-3.5 space-y-3">
                            @foreach ($movie['directors'] as $director)
                                <li>
                                    <a href="{{ route('people.show', $director['id']) }}" class="group flex items-center gap-3 rounded-lg focus-visible:ring-2 focus-visible:ring-cerulean focus-visible:outline-none">
                                        <x-avatar :name="$director['name']" :src="$director['photo_url']" size="md" />
                                        <span>
                                            <span class="block font-semibold text-fg group-hover:underline">{{ $director['name'] }}</span>
                                            <span class="block text-sm text-muted">Director</span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section class="rounded-2xl border border-line bg-surface-1 p-5" aria-labelledby="details-title">
                    <h2 id="details-title" class="text-xl font-bold text-fg">Details</h2>
                    <dl class="mt-3.5 grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-[15px]">
                        @if ($movie['release_date'])
                            <dt class="text-muted">{{ $upcoming ? 'Release' : 'Released' }}</dt>
                            <dd class="text-fg"><x-date :value="$movie['release_date']" format="j M Y" /></dd>
                        @endif
                        @if ($runtime)
                            <dt class="text-muted">Runtime</dt>
                            <dd class="text-fg">{{ $runtime }}</dd>
                        @endif
                        <dt class="text-muted">Discussion</dt>
                        <dd><a href="{{ route('movies.discussion', $movie['id']) }}" class="font-semibold text-cerulean-light hover:underline">Join the discussion</a></dd>
                    </dl>
                </section>

                {{-- 1328: hidden when the movie is in no public list --}}
                <livewire:engagement.movie-lists :movie-id="$movie['id']" :key="'in-lists-'.$movie['id']" />
            </aside>
        </div>

        {{-- Cast: hidden when there is none --}}
        @if ($movie['cast'] !== [])
            <section aria-labelledby="cast-title" class="space-y-4">
                <h2 id="cast-title" class="text-2xl font-bold text-fg sm:text-3xl">Cast</h2>
                <x-movie-row label="Cast">
                    @foreach ($movie['cast'] as $person)
                        <x-movie-row.item wire:key="cast-{{ $person['id'] }}" width="w-24 sm:w-28" class="text-center">
                            <a href="{{ route('people.show', $person['id']) }}" class="group block rounded-xl focus-visible:ring-2 focus-visible:ring-cerulean focus-visible:outline-none">
                                <x-avatar :name="$person['name']" :src="$person['photo_url']" size="xl" class="mx-auto transition group-hover:opacity-85" />
                                <p class="mt-2 line-clamp-2 text-sm font-semibold text-fg group-hover:underline">{{ $person['name'] }}</p>
                                @if ($person['character'])
                                    <p class="line-clamp-2 text-xs text-muted">{{ $person['character'] }}</p>
                                @endif
                            </a>
                        </x-movie-row.item>
                    @endforeach
                </x-movie-row>
            </section>
        @endif

        {{-- Each section loads and falls back on its own --}}
        {{-- Trailer --}}
        @if ($movie['trailer_key'])
            <section aria-labelledby="trailer-title" class="space-y-4">
                <h2 id="trailer-title" class="text-xl font-bold text-fg">Trailer</h2>
                <div class="aspect-video w-full max-w-4xl overflow-hidden rounded-2xl bg-black ring-1 ring-line" wire:ignore>
                    <iframe src="https://www.youtube-nocookie.com/embed/{{ rawurlencode($movie['trailer_key']) }}"
                            title="Trailer of {{ $movie['title'] }}" class="h-full w-full" loading="lazy"
                            allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                            referrerpolicy="strict-origin-when-cross-origin"></iframe>
                </div>
            </section>
        @endif

        {{-- Each section loads and falls back on its own; In lists is hidden when the movie is in no public list. --}}
        <livewire:engagement.movie-reviews :movie-id="$movie['id']" :key="'reviews-'.$movie['id']" />
        <livewire:catalog.similar-movies :movie-id="$movie['id']" :key="'similar-'.$movie['id']" lazy />
    @endif
</div>
