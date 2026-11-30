@inject('authSession', 'App\Services\AuthSession')
@php
    $user = $authSession->user();
    $overlay = $overlayHeader ?? false;
    $icons = [
        'home' => 'M3 11 12 4l9 7v9h-6v-6H9v6H3z',
        'nights' => 'M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2ZM3 10h18M8 3v4M16 3v4',
        'lists' => 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01',
        'people' => 'M9 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM2 21a7 7 0 0 1 14 0M16 4a4 4 0 0 1 0 8M22 21a7 7 0 0 0-5-6.7',
        'cinemas' => 'M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21ZM12 12a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z',
        'you' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4 21a8 8 0 0 1 16 0',
    ];
    $home = ['label' => 'Home', 'tab' => 'Home', 'href' => route('home'), 'active' => request()->routeIs('home'), 'icon' => $icons['home']];
    $nights = ['label' => 'Movie nights', 'tab' => 'Nights', 'href' => route('movie-nights.index'), 'active' => request()->routeIs('movie-nights.*'), 'icon' => $icons['nights']];
    $lists = ['label' => 'Lists', 'tab' => 'Lists', 'href' => $user ? route('lists.index') : route('lists.browse'), 'active' => request()->routeIs('lists.*'), 'icon' => $icons['lists']];
    $links = $user
        ? [$home, $nights, $lists, ['label' => 'People', 'tab' => 'People', 'href' => route('people'), 'active' => request()->routeIs('people', 'people.*', 'users.*'), 'icon' => $icons['people']]]
        : [$home, $lists, $nights, ['label' => 'Cinemas', 'tab' => 'Cinemas', 'href' => route('cinemas'), 'active' => request()->routeIs('cinemas'), 'icon' => $icons['cinemas']]];
    $tabs = $user ? $links : [$home, $nights, $lists, $links[3]];
    $accountActive = $user && request()->routeIs('feed', 'watchlist', 'history', 'rooms.*', 'movies.discussion', 'profile', 'profile.*', 'settings.*', 'admin.*', 'cinemas');
@endphp

<div x-data="{
        overlay: @js($overlay),
        solid: @js(! $overlay),
        menu: false,
        sheet: false,
        update() {
            if (! this.overlay) return;
            const backdrop = document.querySelector('[data-header-backdrop]');
            this.solid = ! backdrop || backdrop.getBoundingClientRect().bottom <= this.$refs.header.offsetHeight;
        },
     }"
     x-init="update()" x-on:scroll.window.throttle.50ms="update()" x-on:resize.window.debounce.100ms="update()"
     x-on:keydown.escape.window="menu = false; sheet = false">
    <header x-ref="header" :data-solid="solid.toString()" data-solid="{{ $overlay ? 'false' : 'true' }}"
            @class(['group/header inset-x-0 top-0 z-40 border-b transition-colors duration-200', 'fixed' => $overlay, 'sticky border-line bg-jet' => ! $overlay])
            @if ($overlay) :class="solid ? 'border-line bg-jet' : 'border-transparent bg-linear-to-b from-jet/90 to-jet/0'" @endif>
        <nav class="page-container flex h-[4.25rem] items-center gap-6 md:gap-9" aria-label="Main">
            <x-logo />

            <div class="hidden items-center gap-6 md:flex lg:gap-7">
                @foreach ($links as $link)
                    <a href="{{ $link['href'] }}" @if ($link['active']) aria-current="page" @endif
                       @class([
                           'inline-flex min-h-11 items-center gap-2 font-display text-[17px] font-semibold tracking-[0.02em] whitespace-nowrap transition hover:text-fg focus-visible:rounded-md focus-visible:ring-2 focus-visible:ring-cerulean-light focus-visible:outline-none',
                           'text-fg' => $link['active'],
                           'text-fg/70' => ! $link['active'],
                       ])>
                        @if ($link['active'])
                            <span class="h-1.5 w-1.5 rounded-full bg-neon-rose" aria-hidden="true"></span>
                        @endif
                        {{ $link['label'] }}
                    </a>
                @endforeach
            </div>

            <div class="ml-auto flex shrink-0 items-center gap-1.5">
                <a href="{{ route('search') }}" class="header-icon" aria-label="Search movies">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14ZM20 20l-3.5-3.5"/></svg>
                </a>

                @if ($user)
                    <livewire:notifications.bell />

                    <div class="relative" x-on:click.outside="menu = false">
                        <button type="button" x-on:click="menu = ! menu" class="header-icon" aria-label="Account menu"
                                aria-haspopup="true" aria-controls="account-menu" :aria-expanded="menu.toString()">
                            <x-avatar :name="$user['name']" :src="$user['avatar']" size="sm" brand />
                        </button>

                        <div id="account-menu" x-show="menu" x-cloak x-transition.opacity
                             class="fixed inset-x-4 top-[4.5rem] z-50 max-h-[calc(100dvh-10rem)] overflow-y-auto rounded-2xl border border-line bg-surface-2 p-1.5 shadow-xl shadow-black/40 sm:absolute sm:inset-x-auto sm:top-full sm:right-0 sm:mt-2 sm:max-h-[calc(100dvh-6rem)] sm:w-72">
                            @include('layouts.partials.account-menu')
                        </div>
                    </div>
                @else
                    <x-button :href="route('login')" variant="ghost" size="sm" class="max-md:hidden">Log in</x-button>
                    <x-button :href="route('register')" variant="secondary" size="sm">Sign up</x-button>
                @endif
            </div>
        </nav>
    </header>

    @unless ($hideTabBar ?? false)
    <nav class="fixed inset-x-0 bottom-0 z-40 flex border-t border-line bg-jet pb-[env(safe-area-inset-bottom)] md:hidden" aria-label="Tabs">
        @foreach ($tabs as $tab)
            <a href="{{ $tab['href'] }}" @if ($tab['active']) aria-current="page" @endif
               @class(['flex h-[4.25rem] flex-1 flex-col items-center justify-center gap-1 text-xs font-medium', 'text-fg' => $tab['active'], 'text-subtle' => ! $tab['active']])>
                <svg @class(['h-5 w-5', 'text-neon-rose' => $tab['active']]) fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $tab['icon'] }}"/></svg>
                {{ $tab['tab'] }}
            </a>
        @endforeach

        @if ($user)
            <button type="button" x-on:click="sheet = ! sheet" aria-controls="you-sheet" :aria-expanded="sheet.toString()"
                    class="flex h-[4.25rem] flex-1 flex-col items-center justify-center gap-1 text-xs font-medium"
                    :class="sheet || @js($accountActive) ? 'text-fg' : 'text-subtle'">
                <svg class="h-5 w-5" :class="sheet || @js($accountActive) ? 'text-neon-rose' : ''" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['you'] }}"/></svg>
                You
            </button>
        @else
            <a href="{{ route('login') }}" @class(['flex h-[4.25rem] flex-1 flex-col items-center justify-center gap-1 text-xs font-medium', 'text-fg' => request()->routeIs('login', 'register'), 'text-subtle' => ! request()->routeIs('login', 'register')])>
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['you'] }}"/></svg>
                Log in
            </a>
        @endif
    </nav>
    @endunless

    @if ($user && ! ($hideTabBar ?? false))
        <div x-show="sheet" x-cloak class="fixed inset-0 z-30 md:hidden">
            <div class="absolute inset-0 bg-black/60" x-on:click="sheet = false" aria-hidden="true"></div>
            <div id="you-sheet" x-trap="sheet" role="dialog" aria-modal="true" aria-label="Your account"
                 class="absolute inset-x-0 bottom-[calc(4.25rem+env(safe-area-inset-bottom))] max-h-[75dvh] overflow-y-auto rounded-t-2xl border-t border-line bg-surface-2 p-1.5">
                @include('layouts.partials.account-menu')
            </div>
        </div>
    @endif
</div>
