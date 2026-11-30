@php
    use MoviePlatform\Common\MovieNights\MovieNightStatus;

    $place = fn (array $night) => $night['location'] ?? ($night['meeting_link'] ? 'Online' : null);
@endphp

<div>
    @if ($this->isUnavailable('nights') || $next || $invitation || $firstTime)
        <section aria-labelledby="up-next-title" class="space-y-4">
            <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                <h2 id="up-next-title" class="text-2xl font-bold text-fg sm:text-3xl">Up next</h2>
                @unless ($firstTime)
                    <a href="{{ route('movie-nights.index') }}" class="inline-flex min-h-11 items-center text-[15px] font-semibold text-cerulean-light hover:underline">All movie nights</a>
                @endunless
            </div>

            @if ($this->isUnavailable('nights'))
                <x-service-unavailable :service="$unavailable['nights']" :retry="true" compact />
            @elseif ($firstTime)
                <x-empty-state title="No movie nights planned" description="Pick a date, invite friends and vote on what to watch together.">
                    <x-button :href="route('movie-nights.create')" variant="secondary">Plan a movie night</x-button>
                </x-empty-state>
            @else
                @if ($answerError)
                    <p role="alert" class="text-sm text-neon-rose">{{ $answerError }}</p>
                @endif

                <div @class(['grid gap-4', 'lg:grid-cols-[1.35fr_1fr]' => $next && $invitation])>
                    @if ($next)
                        @php
                            $status = MovieNightStatus::tryFrom($next['status']);
                            $candidates = count($next['candidates'] ?? []);
                            $shortlist = match (true) {
                                $status === MovieNightStatus::Finalized => 'movie chosen',
                                ! isset($next['candidates']) => null,
                                $candidates === 0 => 'no movies on the shortlist yet',
                                default => $candidates.' '.Str::plural('movie', $candidates).' on the shortlist, voting is open',
                            };
                        @endphp
                        <article class="flex flex-wrap items-center gap-x-5 gap-y-4 rounded-2xl border border-line bg-surface-1 p-5 sm:flex-nowrap sm:p-6">
                            <x-date-block :value="$next['scheduled_at']" />

                            <div class="min-w-0 flex-1">
                                <h3 class="text-2xl leading-tight font-bold wrap-anywhere text-fg">{{ $next['title'] }}</h3>
                                <p class="mt-1.5 text-[15px] text-muted">{{ Str::ucfirst(collect([$place($next), $shortlist])->filter()->join(', ')) }}</p>

                                @if ($going->isNotEmpty())
                                    <div class="mt-3 flex items-center gap-2.5 text-sm text-muted">
                                        <div class="flex -space-x-2.5">
                                            @foreach ($going->take(4) as $id)
                                                <x-avatar :name="$people[$id]['name'] ?? 'Someone'" :src="$people[$id]['avatar'] ?? null" size="sm" class="ring-surface-1" />
                                            @endforeach
                                        </div>
                                        {{ $going->count() }} going
                                    </div>
                                @endif
                            </div>

                            <x-button :href="route('movie-nights.show', $next['id'])" variant="ghost" class="max-sm:w-full">
                                {{ $status === MovieNightStatus::Open ? 'Vote' : 'Open' }}
                            </x-button>
                        </article>
                    @endif

                    @if ($invitation)
                        @php($host = $people[$invitation['host_id']]['name'] ?? null)
                        <article class="flex flex-col justify-between gap-4 rounded-2xl border border-line bg-surface-1 p-5 sm:p-6">
                            <div>
                                <p class="text-sm font-semibold text-cerulean-light">New invitation</p>
                                <h3 class="mt-1.5 text-[22px] leading-tight font-bold wrap-anywhere text-fg">{{ $invitation['title'] }}</h3>
                                <p class="mt-1 text-[15px] text-muted">
                                    <x-date :value="$invitation['scheduled_at']" format="D j M, H:i" />@if ($place($invitation)) at {{ $place($invitation) }}@endif
                                </p>
                                @if ($host)
                                    <p class="text-sm text-muted">Invited by {{ $host }}</p>
                                @endif
                            </div>
                            <div class="flex gap-2.5">
                                <x-button variant="ghost" class="flex-1" wire:click="answer('{{ $invitation['id'] }}', 'declined')">Decline</x-button>
                                <x-button variant="secondary" class="flex-1" wire:click="answer('{{ $invitation['id'] }}', 'accepted')">Accept</x-button>
                            </div>
                        </article>
                    @endif
                </div>
            @endif
        </section>
    @endif
</div>
