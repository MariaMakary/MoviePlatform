<div class="space-y-9">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-[2.125rem] leading-none font-bold text-fg sm:text-[2.75rem]">Movie nights</h1>
            <p class="mt-1.5 text-muted">Plan a night, invite friends and vote on what to watch.</p>
        </div>
        <x-button :href="route('movie-nights.create')" size="lg">
            <x-icons.plus class="h-5 w-5" />
            Plan a movie night
        </x-button>
    </div>

    @if ($this->isUnavailable('nights'))
        <x-service-unavailable :service="$unavailable['nights']" :retry="true" />
    @elseif ($invitations->isEmpty() && $upcoming->isEmpty() && $past->isEmpty())
        <x-empty-state title="No movie nights yet" description="Plan one with the button above and invite your friends, or wait for an invitation." />
    @else
        @if ($answerError)
            <p role="alert" class="rounded-lg border border-neon-rose/40 bg-neon-rose/10 px-3 py-2 text-sm text-fg">{{ $answerError }}</p>
        @endif

        @foreach (['details', 'movies', 'people'] as $section)
            @if ($this->isUnavailable($section))
                <x-service-unavailable :service="$unavailable[$section]" :retry="true" compact />
                @break
            @endif
        @endforeach

        @if ($invitations->isNotEmpty())
            <section aria-labelledby="invitations-title" class="space-y-3.5">
                <h2 id="invitations-title" class="flex items-center gap-2.5 text-2xl font-bold text-fg">
                    Invitations
                    <span class="rounded-full bg-neon-rose px-2 font-sans text-[13px] font-semibold text-jet">{{ $invitations->count() }}</span>
                </h2>
                @foreach ($invitations as $night)
                    @include('livewire.social.partials.invitation-row', ['night' => $night, 'detail' => $details->get($night['id']), 'host' => $people->get($night['host_id'])])
                @endforeach
            </section>
        @endif

        <section aria-labelledby="upcoming-title" class="space-y-3.5">
            <h2 id="upcoming-title" class="text-2xl font-bold text-fg">Upcoming</h2>
            @if ($upcoming->isEmpty())
                <x-empty-state title="Nothing planned yet" description="Pick a date, invite friends and vote on what to watch.">
                    <x-button :href="route('movie-nights.create')" variant="secondary">Plan a movie night</x-button>
                </x-empty-state>
            @else
                <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($upcoming as $night)
                        @include('livewire.social.partials.night-card', ['night' => $night])
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($past->isNotEmpty())
            <section aria-labelledby="past-title" class="space-y-3.5">
                <h2 id="past-title" class="text-2xl font-bold text-fg">Past</h2>
                <ul class="divide-y divide-line rounded-2xl border border-line bg-surface-1">
                    @foreach ($past as $night)
                        @include('livewire.social.partials.past-row', ['night' => $night, 'detail' => $details->get($night['id'])])
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($lastPage > 1)
            <nav class="flex items-center justify-between text-sm text-muted" aria-label="Pagination">
                <x-button variant="ghost" size="sm" wire:click="goToPage({{ $page - 1 }})" :disabled="$page <= 1">Previous</x-button>
                <span>Page {{ $page }} of {{ $lastPage }}</span>
                <x-button variant="ghost" size="sm" wire:click="goToPage({{ $page + 1 }})" :disabled="$page >= $lastPage">Next</x-button>
            </nav>
        @endif
    @endif
</div>
