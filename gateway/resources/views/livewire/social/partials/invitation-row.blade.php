@use('MoviePlatform\Common\MovieNights\ParticipantStatus')

@php
    $place = $night['location'] ?? ($night['meeting_link'] ? 'Online' : null);
    $shortlist = $detail === null ? null : count($detail['candidates']);
@endphp

<article wire:key="invitation-{{ $night['id'] }}"
         class="flex flex-wrap items-center gap-x-5 gap-y-4 rounded-2xl border border-l-[3px] border-line border-l-neon-rose bg-surface-1 px-5 py-4.5">
    <x-date-block :value="$night['scheduled_at']" />

    <div class="min-w-0 flex-1">
        <h3 class="text-[1.375rem] leading-tight font-bold wrap-anywhere">
            <a href="{{ route('movie-nights.show', $night['id']) }}" class="text-fg hover:underline">{{ $night['title'] }}</a>
        </h3>
        <p class="text-[15px] text-muted">
            {{ $place ? $place.'.' : '' }}
            @if ($shortlist !== null)
                {{ $shortlist === 0 ? 'No movies on the shortlist yet.' : $shortlist.' '.Str::plural('movie', $shortlist).' on the shortlist so far.' }}
            @endif
        </p>
        <p class="mt-1.5 flex items-center gap-2 text-sm text-muted">
            @if ($host)
                <x-avatar :name="$host['name']" :src="$host['avatar']" size="xs" />
                {{ $host['name'] }} invited you
            @else
                You're invited
            @endif
        </p>
    </div>

    <div class="flex w-full gap-2.5 sm:ml-auto sm:w-auto">
        <x-button variant="ghost" class="flex-1 sm:flex-none" wire:click="answer('{{ $night['id'] }}', '{{ ParticipantStatus::Declined->value }}')">Decline</x-button>
        <x-button variant="secondary" class="flex-1 sm:flex-none" wire:click="answer('{{ $night['id'] }}', '{{ ParticipantStatus::Accepted->value }}')">Accept</x-button>
    </div>
</article>
