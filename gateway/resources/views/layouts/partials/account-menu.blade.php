@php
    $groups = [
        [
            ['label' => 'Feed', 'route' => 'feed', 'active' => ['feed'], 'icon' => 'M4 6h16M4 12h16M4 18h10'],
            ['label' => 'Watchlist', 'route' => 'watchlist', 'active' => ['watchlist'], 'icon' => 'M6 3h12v18l-6-4-6 4z'],
            ['label' => 'History', 'route' => 'history', 'active' => ['history'], 'icon' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM12 7v5l3 2'],
            ['label' => 'Discussions', 'route' => 'rooms.index', 'active' => ['rooms.*', 'movies.discussion'], 'icon' => 'M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z'],
            ['label' => 'Cinemas near me', 'route' => 'cinemas', 'active' => ['cinemas'], 'icon' => 'M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21ZM12 12a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z'],
        ],
        array_values(array_filter([
            ['label' => 'Profile and settings', 'route' => 'profile', 'active' => ['profile', 'profile.*'], 'icon' => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.8 1.2V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3.1 14H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.2-2.9l-.1-.1A2 2 0 1 1 7 4.2l.1.1A1.7 1.7 0 0 0 10 3.1V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 2.9 1.2l.1-.1A2 2 0 1 1 19.8 7l-.1.1A1.7 1.7 0 0 0 20.9 10h.1a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z'],
            ['label' => 'Privacy', 'route' => 'settings.privacy', 'active' => ['settings.privacy'], 'icon' => 'M7 11V7a5 5 0 0 1 10 0v4M5 11h14v10H5z'],
            app(\App\Services\AuthSession::class)->isAdmin() ? ['label' => 'Admin', 'route' => 'admin.dashboard', 'active' => ['admin.*'], 'icon' => 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z'] : null,
        ])),
    ];
    $ownProfile = request()->routeIs('users.show') && request()->route('id') === $user['id'];
    $item = 'flex min-h-11 items-center gap-3 rounded-xl px-3 text-[15px] transition hover:bg-surface-1 focus-visible:ring-2 focus-visible:ring-cerulean-light focus-visible:outline-none';
@endphp

<div class="flex items-center gap-3 border-b border-line px-3 pt-2.5 pb-3">
    <x-avatar :name="$user['name']" :src="$user['avatar']" size="md" brand />
    <p class="min-w-0 truncate font-semibold text-fg">{{ $user['name'] }}</p>
</div>

<div class="py-1.5">
    <a href="{{ route('users.show', $user['id']) }}" @class([$item, 'text-cerulean-light', 'bg-surface-1' => $ownProfile]) @if ($ownProfile) aria-current="page" @endif>
        <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4 21a8 8 0 0 1 16 0"/></svg>
        View public profile
    </a>
</div>

@foreach ($groups as $links)
    <div class="border-t border-line py-1.5">
        @foreach ($links as $link)
            @php($current = request()->routeIs(...$link['active']))
            <a href="{{ route($link['route']) }}" @class([$item, 'text-fg', 'bg-surface-1' => $current]) @if ($current) aria-current="page" @endif>
                <svg class="h-[18px] w-[18px] shrink-0 text-muted" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $link['icon'] }}"/></svg>
                {{ $link['label'] }}
            </a>
        @endforeach
    </div>
@endforeach

<form method="POST" action="{{ route('logout') }}" class="border-t border-line pt-1.5">
    @csrf
    <button type="submit" class="{{ $item }} w-full text-left text-fg">
        <svg class="h-[18px] w-[18px] shrink-0 text-muted" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
        Log out
    </button>
</form>
