{{-- The movie card used everywhere (task 1339, mockup: docs/design/mockups/components-desktop.jpg).
     - rating top-left; "New" when TMDB has no votes yet (vote_average 0 or null, task 1327)
     - bookmark top-right, from the page's watchlist state (LoadsWatchlistState): a guest's goes to /login and back;
       a logged-in user's shows once its state is known. :bookmark="false" hides it (e.g. the watchlist page).
       Give :bookmark-key a prefix when the same movie can appear twice in one component.
     - the poster box keeps its size and shows a quiet film icon until the image arrives; :eager="true" for the first
       visible posters of a page (task 1344). No poster: the title on the card. --}}
@props([
    'movie',
    'href' => null,
    'posterSize' => 'w342',
    'showReleaseDate' => false,
    'watchlist' => [],
    'bookmark' => true,
    'bookmarkKey' => '',
    'eager' => false,
])

@php
    $poster = $movie['poster_url'] ?? \App\Services\TmdbImage::url($movie['poster_path'] ?? null, $posterSize);
    $year = $movie['year'] ?? (isset($movie['release_date']) ? substr($movie['release_date'], 0, 4) : null);
    $releaseDate = $showReleaseDate ? ($movie['release_date'] ?? null) : null;
    $rating = (float) ($movie['vote_average'] ?? 0);
    $tag = $href ? 'a' : 'div';
    $loggedIn = app(\App\Services\AuthSession::class)->check();
    $showBookmark = $bookmark && (! $loggedIn || array_key_exists($movie['id'], $watchlist));
@endphp

<div {{ $attributes->class('group relative') }}>
    <{{ $tag }} @if ($href) href="{{ $href }}" @endif class="block rounded-xl focus-visible:ring-2 focus-visible:ring-cerulean focus-visible:outline-none">
        <div class="relative aspect-2/3 overflow-hidden rounded-xl bg-surface-2 ring-1 ring-line">
            @if ($poster)
                {{-- Under the image (1344): shows until it arrives, then the image covers it. No shimmer. --}}
                <div class="absolute inset-0 flex items-center justify-center text-line" aria-hidden="true">
                    <svg class="h-9 w-9" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><rect x="3" y="5" width="18" height="14" rx="2"/><path stroke-linecap="round" d="M3 9h18M8 5v4M16 5v4"/></svg>
                </div>
                <img src="{{ $poster }}" alt="" @if ($eager) loading="eager" fetchpriority="high" @else loading="lazy" @endif decoding="async"
                     class="relative h-full w-full object-cover transition duration-300 group-hover:scale-105 motion-reduce:transition-none motion-reduce:group-hover:scale-100">
            @else
                <div class="flex h-full w-full flex-col justify-end bg-linear-160 from-surface-2 to-surface-1 p-3">
                    <span class="line-clamp-4 font-display text-lg leading-tight font-bold text-fg">{{ $movie['title'] }}</span>
                </div>
            @endif

            @if ($rating > 0)
                <span class="absolute top-[9px] left-2 inline-flex h-6.5 items-center gap-1 rounded-lg bg-jet/85 px-2 text-[13px] font-semibold text-fg"
                      aria-label="TMDB rating {{ number_format($rating, 1) }} out of 10">
                    <x-icons.star class="h-3.5 w-3.5 text-neon-rose" />
                    <span aria-hidden="true">{{ number_format($rating, 1) }}</span>
                </span>
            @else
                {{-- No TMDB votes yet (1327): TMDB sends 0, which would read as a terrible score. --}}
                <span class="absolute top-[9px] left-2 inline-flex h-6.5 items-center rounded-lg bg-jet/85 px-2 text-xs font-semibold text-cerulean-light"
                      title="No TMDB votes yet">New</span>
            @endif
        </div>

        <div class="mt-2 px-0.5">
            <h3 class="line-clamp-2 font-sans text-sm font-semibold tracking-normal text-fg">{{ $movie['title'] }}</h3>
            @if ($releaseDate)
                <p class="text-xs font-medium text-cerulean-light"><x-date :value="$releaseDate" format="j M Y" /></p>
            @elseif ($year)
                <p class="text-xs text-subtle">{{ $year }}</p>
            @endif
        </div>
    </{{ $tag }}>

    {{-- Outside the link: a button can't sit inside an <a>. --}}
    @if ($showBookmark)
        <div class="absolute top-0 right-0.5">
            <livewire:engagement.watchlist-button :movie-id="$movie['id']" :in-watchlist="$watchlist[$movie['id']] ?? null" :compact="true"
                                                  :key="'bookmark-'.$bookmarkKey.$movie['id']" />
        </div>
    @endif
</div>
