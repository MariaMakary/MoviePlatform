@use('MoviePlatform\Common\MovieNights\MovieNightStatus')
@use('MoviePlatform\Common\MovieNights\ParticipantStatus')

@php
    $status = MovieNightStatus::tryFrom($night['status']);
    $winner = $night['winner_movie_id'] ? $movies->get($night['winner_movie_id']) : null;
    $going = collect($detail['participants'] ?? [])->filter(fn ($p) => ParticipantStatus::tryFrom($p['status']) === ParticipantStatus::Accepted)->count();
@endphp

<li wire:key="past-{{ $night['id'] }}" @class(['opacity-60' => $status === MovieNightStatus::Cancelled])>
    <a href="{{ route('movie-nights.show', $night['id']) }}"
       class="flex items-center gap-4 px-5 py-3.5 transition hover:bg-surface-2 focus-visible:ring-2 focus-visible:ring-cerulean-light focus-visible:outline-none focus-visible:ring-inset">
        @if ($winner['poster_url'] ?? null)
            <img src="{{ $winner['poster_url'] }}" alt="" loading="lazy" class="h-15 w-10 shrink-0 rounded-md object-cover">
        @else
            <span class="flex h-15 w-10 shrink-0 flex-col items-center justify-center rounded-md bg-surface-2" aria-hidden="true">
                <x-date :value="$night['scheduled_at']" format="M" class="text-[11px] font-semibold text-neon-rose uppercase" />
                <x-date :value="$night['scheduled_at']" format="j" class="font-display text-lg leading-none font-bold text-fg" />
            </span>
        @endif

        <span class="min-w-0 flex-1">
            <span class="block font-semibold wrap-anywhere text-fg">{{ $night['title'] }}</span>
            <span class="block text-sm text-muted">
                @if ($status === MovieNightStatus::Cancelled)
                    Cancelled by the host
                @elseif ($status === MovieNightStatus::Finalized)
                    Watched {{ $winner['title'] ?? 'the chosen movie' }}@if ($going > 1) with {{ $going }} people @endif
                @else
                    Never finalized
                @endif
            </span>
        </span>

        <x-date :value="$night['scheduled_at']" format="j M" class="shrink-0 text-sm text-subtle" />
    </a>
</li>
