{{--
    Admin layout (1345, docs/design/mockups/admin-dashboard-mockup.html): a slim top bar (logo, "Admin" tag, Back to
    KAIA, account menu) and a sidebar; below md the sidebar opens from a menu button in the top bar.
    An admin page uses it with #[Layout('layouts.admin')] and wraps its view in <x-admin.layout title="…">.
    The layout only renders on a full page load (never in a Livewire update), so routeIs() finds the current page.
--}}
@inject('authSession', 'App\Services\AuthSession')
@php
    $user = $authSession->user();
    $links = [
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>'],
        ['label' => 'Movies', 'route' => 'admin.movies', 'icon' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 4v16M17 4v16M3 9h4M3 15h4M17 9h4M17 15h4"/>'],
        ['label' => 'Reviews', 'route' => 'admin.reviews', 'icon' => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z"/>'],
        ['label' => 'Users', 'route' => 'admin.users', 'icon' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 4a4 4 0 0 1 0 8M22 21a7 7 0 0 0-5-6.7"/>'],
        'divider',
        // Its page comes with task 1346: until the route exists the item is shown, but not as a link.
        ['label' => 'System status', 'route' => 'admin.status', 'icon' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>'],
    ];
    $item = 'relative flex h-11 items-center gap-3 rounded-[10px] px-3 text-[15px] font-medium transition focus-visible:ring-2 focus-visible:ring-cerulean-light focus-visible:outline-none';
    $current = 'bg-surface-2 text-fg before:absolute before:inset-y-2.5 before:-left-3 before:w-[3px] before:rounded-r-[3px] before:bg-cerulean-light';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
@include('layouts.partials.head')
<body class="min-h-full bg-jet font-sans text-fg antialiased"
      x-data="{ nav: false, menu: false }" x-on:keydown.escape.window="nav = false; menu = false">
    <x-skip-link />

    <header class="sticky top-0 z-40 flex h-[60px] items-center gap-3.5 border-b border-line bg-jet px-4 md:px-6">
        <button type="button" class="header-icon border border-line md:hidden" x-on:click="nav = ! nav"
                aria-label="Admin menu" aria-controls="admin-nav" :aria-expanded="nav.toString()">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>

        <x-logo class="[&_img]:h-[30px]" />
        <span class="rounded-full border border-cerulean-light/40 px-2.5 py-0.5 text-[13px] font-semibold text-cerulean-light max-md:hidden">Admin</span>

        <div class="ml-auto flex items-center gap-3.5">
            <a href="{{ route('home') }}" class="inline-flex h-11 items-center gap-2 rounded-[10px] px-3 text-[15px] font-medium text-muted transition hover:text-fg focus-visible:ring-2 focus-visible:ring-cerulean-light focus-visible:outline-none"
               aria-label="Back to KAIA">
                <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
                <span class="max-md:hidden">Back to KAIA</span>
            </a>

            @if ($user)
                <div class="relative" x-on:click.outside="menu = false">
                    <button type="button" x-on:click="menu = ! menu" class="header-icon" aria-label="Account menu"
                            aria-haspopup="true" aria-controls="account-menu" :aria-expanded="menu.toString()">
                        <x-avatar :name="$user['name']" :src="$user['avatar']" size="sm" brand />
                    </button>

                    <div id="account-menu" x-show="menu" x-cloak x-transition.opacity
                         class="fixed inset-x-4 top-[4rem] z-50 max-h-[calc(100dvh-6rem)] overflow-y-auto rounded-2xl border border-line bg-surface-2 p-1.5 shadow-xl shadow-black/40 sm:absolute sm:inset-x-auto sm:top-full sm:right-0 sm:mt-2 sm:w-72">
                        @include('layouts.partials.account-menu')
                    </div>
                </div>
            @endif
        </div>
    </header>

    <div class="md:grid md:min-h-[calc(100dvh-60px)] md:grid-cols-[232px_1fr]">
        {{-- Desktop: a fixed column. Phones: a panel under the top bar, opened by the menu button. --}}
        {{-- hidden until Alpine opens it on phones (flex!), so it never flashes open while the page loads --}}
        <nav id="admin-nav" aria-label="Admin"
             class="fixed inset-x-0 top-[60px] z-30 hidden flex-col gap-0.5 border-b border-line bg-jet px-3 py-5 shadow-xl shadow-black/40 max-md:max-h-[calc(100dvh-60px)] max-md:overflow-y-auto md:sticky md:flex md:h-[calc(100dvh-60px)] md:border-r md:border-b-0 md:shadow-none"
             :class="{ 'flex!': nav }" x-on:click.outside="if (window.innerWidth < 768 && ! $event.target.closest('[aria-controls=admin-nav]')) nav = false">
            @foreach ($links as $link)
                @if ($link === 'divider')
                    <div class="mx-2 my-3 h-px bg-line" role="presentation"></div>
                    @continue
                @endif

                @php($icon = '<svg class="h-[19px] w-[19px] shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$link['icon'].'</svg>')

                @if (\Illuminate\Support\Facades\Route::has($link['route']))
                    @php($active = request()->routeIs($link['route']))
                    <a href="{{ route($link['route']) }}" @if ($active) aria-current="page" @endif
                       @class([$item, $current => $active, 'text-muted hover:bg-surface-1 hover:text-fg' => ! $active])>
                        {!! $icon !!}
                        {{ $link['label'] }}
                    </a>
                @else
                    <span class="{{ $item }} cursor-not-allowed text-subtle" aria-disabled="true" title="Coming soon">
                        {!! $icon !!}
                        {{ $link['label'] }}
                    </span>
                @endif
            @endforeach
        </nav>

        <main id="main" tabindex="-1" class="min-w-0 px-4 pt-5 pb-10 focus:outline-none md:px-8 md:pt-7 md:pb-12">
            <x-flash />

            {{ $slot ?? '' }}
        </main>
    </div>

    @livewireScripts
</body>
</html>
