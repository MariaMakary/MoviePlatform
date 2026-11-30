<div class="mx-auto max-w-[53.75rem] space-y-6">
    <div>
        <h1 class="text-4xl leading-none font-bold text-fg sm:text-[2.75rem]">People</h1>
        <p class="mt-1.5 text-muted">Follow friends to see what they watch, rate and plan.</p>
    </div>

    <div>
        <label for="people-search" class="sr-only">Search by name</label>
        <div class="relative">
            <svg class="pointer-events-none absolute top-1/2 left-4 h-5 w-5 -translate-y-1/2 text-subtle" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14ZM20 20l-3.5-3.5"/></svg>
            <input id="people-search" type="search" wire:model.live.debounce.300ms="q" placeholder="Search by name" maxlength="100" autocomplete="off"
                   class="block h-13 w-full rounded-xl border border-line-strong bg-surface-1 pr-10 pl-12 text-base text-fg placeholder-subtle focus:ring-[1.5px] focus:ring-neon-rose/75 focus:outline-none">
            <x-search-spinner target="q" />
        </div>
    </div>

    @if ($this->isUnavailable('follow'))
        <x-service-unavailable :service="$unavailable['follow']" :retry="true" compact />
    @endif

    @if ($searching)
        @if ($this->isUnavailable('identity'))
            <x-service-unavailable :service="$unavailable['identity']" :retry="true" />
        @elseif ($users === [])
            <x-empty-state title="Nobody found" description="Try another part of the name." />
        @else
            <ul class="divide-y divide-line" wire:loading.class="opacity-60">
                @foreach ($users as $user)
                    @include('livewire.social.partials.user-row', ['user' => $user, 'following' => $following])
                @endforeach
            </ul>
        @endif
    @elseif ($this->isUnavailable('active') || $this->isUnavailable('identity') || $users !== [])
        <section aria-labelledby="active-title" class="pt-2">
            <h2 id="active-title" class="text-2xl font-bold text-fg">Active this week</h2>
            <p class="mt-0.5 mb-3.5 text-[15px] text-muted">The most active people on {{ config('app.name') }}. Shown until you type a name.</p>

            @if ($this->isUnavailable('active'))
                <x-service-unavailable :service="$unavailable['active']" :retry="true" compact />
            @elseif ($this->isUnavailable('identity'))
                <x-service-unavailable :service="$unavailable['identity']" :retry="true" compact />
            @else
                <ul class="grid gap-3 sm:grid-cols-2">
                    @foreach ($users as $user)
                        <li wire:key="active-{{ $user['id'] }}" class="flex items-center gap-3.5 rounded-2xl border border-line bg-surface-1 px-4 py-3.5">
                            <x-avatar :name="$user['name']" :src="$user['avatar']" size="ml" />
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('users.show', $user['id']) }}" class="block truncate font-semibold text-fg hover:underline">{{ $user['name'] }}</a>
                                <p class="text-sm text-muted">{{ $user['activities'] }} {{ Str::plural('activity', $user['activities']) }} this week</p>
                            </div>
                            @if ($following !== null)
                                <livewire:social.follow-button :user-id="$user['id']" :following="$following[$user['id']] ?? null" compact :key="'follow-active-'.$user['id']" />
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @else
        <p class="text-sm text-muted">Type at least {{ \App\Livewire\Social\FindPeople::MIN_SEARCH_LENGTH }} letters of a name.</p>
    @endif
</div>
