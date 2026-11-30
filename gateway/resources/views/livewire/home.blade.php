<div>
    @if ($featured)
        @php
            $runtime = $featured['runtime'] ? intdiv($featured['runtime'], 60).'h '.($featured['runtime'] % 60).'m' : null;
            $genres = collect($featured['genres'])->pluck('name')->join(', ');
        @endphp
        <section aria-labelledby="featured-title" data-header-backdrop
                 class="relative flex min-h-[clamp(28rem,calc(52vh+4.25rem),34.25rem)] items-end overflow-hidden max-sm:h-auto max-sm:min-h-[32.5rem]">
            <img src="{{ $featured['backdrop_url'] }}" alt="" fetchpriority="high" class="absolute inset-0 h-full w-full object-cover object-[center_25%]">
            <div class="absolute inset-0 bg-linear-to-r from-jet via-jet/85 via-32% to-jet/0 to-70% max-sm:hidden" aria-hidden="true"></div>
            <div class="absolute inset-0 bg-linear-to-t from-jet to-jet/0 to-45% max-sm:from-8% max-sm:via-jet/70 max-sm:via-45% max-sm:to-jet/10 max-sm:to-100%" aria-hidden="true"></div>

            <div class="page-container relative pt-28 pb-7 sm:pb-14">
                <p class="mb-2.5 text-[15px] font-semibold text-cerulean-light">Most popular this week</p>
                <h1 id="featured-title" class="max-w-[39rem] text-[2.875rem] leading-[0.92] font-bold wrap-anywhere text-fg sm:text-[4rem]">{{ $featured['title'] }}</h1>

                <p class="mt-4.5 flex flex-wrap items-center gap-x-4.5 gap-y-1.5 text-[15px] text-muted">
                    @if ((float) ($featured['vote_average'] ?? 0) > 0)
                        <span class="inline-flex items-center gap-1.5 font-semibold text-fg" aria-label="TMDB rating {{ number_format($featured['vote_average'], 1) }} out of 10">
                            <x-icons.star class="h-4 w-4 text-neon-rose" />
                            <span aria-hidden="true">{{ number_format($featured['vote_average'], 1) }}</span>
                        </span>
                    @else
                        <span class="rounded-md bg-surface-2 px-2 py-0.5 text-xs font-semibold text-cerulean-light" title="No TMDB votes yet">New</span>
                    @endif
                    @if ($featured['year'])
                        <span>{{ $featured['year'] }}</span>
                    @endif
                    @if ($runtime)
                        <span>{{ $runtime }}</span>
                    @endif
                    @if ($genres !== '')
                        <span>{{ $genres }}</span>
                    @endif
                </p>

                @if ($featured['overview'])
                    <p class="mt-3.5 line-clamp-3 max-w-[32.5rem] text-muted">{{ $featured['overview'] }}</p>
                @endif

                @php($hasTrailer = (bool) $featured['trailer_key'])
                <div class="mt-6.5 flex flex-wrap items-center gap-2.5">
                    @if ($hasTrailer)
                        <x-button :href="route('movies.show', $featured['id']).'#trailer'" size="lg" class="max-sm:w-full">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4v16l13-8z"/></svg>
                            Watch trailer
                        </x-button>
                    @endif
                    @if ($loggedIn)
                        <livewire:engagement.watchlist-button :movie-id="$featured['id']" :primary="! $hasTrailer" :secondary="$hasTrailer" :key="'featured-watchlist-'.$featured['id']" />
                    @else
                        <x-button :href="route('register')" size="lg" :variant="$hasTrailer ? 'secondary' : 'primary'" class="max-sm:w-full">
                            <x-icons.bookmark class="h-5 w-5" />
                            Sign up to save it
                        </x-button>
                    @endif
                </div>
            </div>
        </section>
    @else
        <h1 class="sr-only">{{ config('app.name') }}</h1>
    @endif

    <div @class(['space-y-12', 'page-container mt-10' => $featured])>
        @if ($loggedIn)
            <livewire:social.up-next lazy />
            <livewire:intelligence.recommended-row lazy />
        @endif

        @if ($loggedIn && $this->isUnavailable('watchlist'))
            <x-service-unavailable :service="$unavailable['watchlist']" :retry="true" compact />
        @endif

        <livewire:intelligence.weather-row />

        @include('livewire.home.movie-section', [
            'section' => 'popular',
            'title' => 'Popular',
            'subtitle' => 'What everyone is watching right now.',
            'showReleaseDate' => false,
        ])

        @include('livewire.home.movie-section', [
            'section' => 'upcoming',
            'title' => 'Upcoming',
            'subtitle' => 'Coming soon to theaters.',
            'showReleaseDate' => true,
        ])

        <livewire:catalog.genre-browser lazy />
    </div>
</div>
