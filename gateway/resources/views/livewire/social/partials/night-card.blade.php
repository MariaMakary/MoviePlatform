@use('MoviePlatform\Common\MovieNights\MovieNightStatus')
@use('MoviePlatform\Common\MovieNights\ParticipantStatus')

@php
    $status = MovieNightStatus::tryFrom($night['status']);
    $detail = $night['detail'];
    $place = $night['location'] ?? ($night['meeting_link'] ? 'Online' : null);
    $host = $people->get($night['host_id']);
    $participants = collect($detail['participants'] ?? []);
    $going = $participants->filter(fn ($p) => ParticipantStatus::tryFrom($p['status']) === ParticipantStatus::Accepted);
    $waiting = $participants->filter(fn ($p) => ParticipantStatus::tryFrom($p['status']) === ParticipantStatus::Pending)->count();
    $noMovies = $detail !== null && $detail['candidates'] === [];
    $winnerTitle = $night['winner']['title'] ?? null;
    $cover = $night['winner']['backdrop_url'] ?? $night['winner']['poster_url'] ?? null;
@endphp

<li wire:key="night-{{ $night['id'] }}" @class(['opacity-60' => $status === MovieNightStatus::Cancelled])>
    <a href="{{ route('movie-nights.show', $night['id']) }}"
       class="flex h-full flex-col overflow-hidden rounded-2xl border border-line bg-surface-1 transition hover:border-line-strong focus-visible:ring-2 focus-visible:ring-cerulean-light focus-visible:outline-none">
        <div class="relative flex h-[9.375rem] bg-surface-2">
            @if ($cover)
                <img src="{{ $cover }}" alt="" loading="lazy" class="h-full w-full object-cover">
            @elseif ($night['covers'] !== [])
                @foreach ($night['covers'] as $poster)
                    <img src="{{ $poster }}" alt="" loading="lazy" class="h-full min-w-0 flex-1 object-cover">
                @endforeach
            @else
                <span class="m-auto text-subtle" aria-hidden="true">
                    <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M5 5h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2ZM3 9h18M8 5v4M16 5v4"/></svg>
                </span>
            @endif
            <span class="absolute inset-0 bg-linear-to-t from-surface-1 from-2% to-surface-1/20 to-70%" aria-hidden="true"></span>

            <span class="absolute top-3 left-3 z-10 rounded-full bg-jet/85">
                @if ($status === MovieNightStatus::Finalized)
                    <x-pill tone="final">{{ $winnerTitle ?? 'Movie chosen' }}</x-pill>
                @elseif ($status === MovieNightStatus::Cancelled)
                    <x-pill>Cancelled</x-pill>
                @elseif ($noMovies)
                    <x-pill tone="wait">No movies yet</x-pill>
                @else
                    <x-pill tone="live">Voting open</x-pill>
                @endif
            </span>
        </div>

        <div class="relative z-10 -mt-[1.875rem] flex flex-1 gap-4 px-4.5 pb-4.5">
            <x-date-block :value="$night['scheduled_at']" />

            <div class="min-w-0 flex-1 pt-[1.875rem]">
                <h3 class="text-[1.375rem] leading-tight font-bold wrap-anywhere text-fg">{{ $night['title'] }}</h3>
                <p class="mt-0.5 mb-2.5 text-sm text-muted">
                    {{ $place ? $place.'.' : '' }}
                    {{ $night['host_id'] === $userId ? "You're hosting." : ($host ? 'Hosted by '.$host['name'].'.' : '') }}
                </p>

                <p class="text-sm text-muted">
                    @if ($status === MovieNightStatus::Finalized)
                        @if ($winnerTitle)
                            Movie chosen: <span class="font-semibold text-fg">{{ $winnerTitle }}</span>
                        @else
                            Movie chosen
                        @endif
                    @elseif ($status === MovieNightStatus::Cancelled)
                        Cancelled by the host
                    @elseif ($noMovies)
                        Add the first movie to the shortlist
                    @elseif ($night['leading'])
                        Leading: <span class="font-semibold text-fg">{{ $night['leading'] }}</span>
                    @elseif ($detail !== null)
                        No votes yet
                    @endif
                </p>

                @if ($going->isNotEmpty())
                    <p class="mt-2.5 flex items-center gap-2.5 text-sm text-muted">
                        <x-avatar-stack :users="$going->map(fn ($p) => $people->get($p['user_id']))" />
                        {{ $going->count() }} going{{ $waiting ? ', '.$waiting.' waiting' : '' }}
                    </p>
                @endif
            </div>
        </div>
    </a>
</li>
