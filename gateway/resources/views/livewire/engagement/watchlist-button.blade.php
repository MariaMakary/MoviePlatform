@php
    $label = ! $loggedIn ? 'Log in to add' : ($inWatchlist ? 'In watchlist' : 'Add to watchlist');
    $filled = $loggedIn && $inWatchlist;
    $classes = $compact
        ? 'group/bm inline-flex h-11 w-11 items-center justify-center rounded-full text-fg'
        : 'inline-flex items-center gap-2 rounded-lg bg-surface-1 px-3 py-2 text-sm font-semibold text-fg ring-1 ring-line transition hover:bg-surface-2';
    if ($primary) {
        // The movie page's one pink button (1340): 48 px, full width in the phone action bar.
        $classes = 'inline-flex h-12 w-full items-center justify-center gap-2 rounded-lg bg-neon-rose px-5 text-sm font-semibold text-jet transition hover:bg-neon-rose/90 sm:w-auto';
    } elseif ($secondary) {
        $classes = 'inline-flex h-12 w-full items-center justify-center gap-2 rounded-lg bg-cerulean px-5 text-sm font-semibold text-white transition hover:bg-cerulean/85 sm:w-auto';
    }
    $large = $primary || $secondary;
@endphp

<div @class(['flex-col items-start gap-1', 'flex w-full sm:inline-flex sm:w-auto' => $large, 'inline-flex' => ! $large])>
    @if ($loggedIn && $this->isUnavailable('watchlist'))
        <x-service-unavailable :service="$unavailable['watchlist']" :retry="true" compact />
    @elseif ($loggedIn && $inWatchlist === null)
        {{-- State not loaded yet: nothing to toggle --}}
    @else
        <button type="button"
                wire:click="{{ $loggedIn ? 'toggle' : 'logIn' }}"
                wire:loading.attr="disabled"
                @if ($loggedIn) aria-pressed="{{ $inWatchlist ? 'true' : 'false' }}" @endif
                title="{{ $label }}"
                @class([$classes, 'focus-visible:ring-2 focus-visible:ring-cerulean focus-visible:outline-none disabled:opacity-50'])>
            @if ($compact)
                {{-- Card bookmark (1339): 44 px to tap, a 34 px circle to see; blue when in the watchlist. --}}
                <span class="inline-flex h-8.5 w-8.5 items-center justify-center rounded-full bg-jet/85 transition group-hover/bm:bg-jet">
                    <x-icons.bookmark :filled="$filled" @class(['h-4.5 w-4.5', 'text-cerulean-light' => $filled]) />
                </span>
            @else
                <x-icons.bookmark :filled="$filled" @class(['h-5 w-5', 'text-neon-rose' => $filled && ! $large]) />
            @endif
            <span @class(['sr-only' => $compact])>{{ $label }}</span>
        </button>
    @endif

    @if ($error)
        <p role="alert" @class(['text-xs text-neon-rose', 'rounded bg-jet/80 px-1.5 py-0.5' => $compact])>{{ $error }}</p>
    @endif
</div>
