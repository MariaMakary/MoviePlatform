@use('MoviePlatform\Common\MovieNights\ParticipantStatus')

@php
    $groups = [
        ['label' => 'Going', 'status' => ParticipantStatus::Accepted, 'note' => 'Going', 'tone' => 'text-success'],
        ['label' => 'Waiting', 'status' => ParticipantStatus::Pending, 'note' => 'Not answered', 'tone' => 'text-warn'],
        ['label' => 'Not going', 'status' => ParticipantStatus::Declined, 'note' => 'Declined', 'tone' => 'text-subtle'],
    ];
@endphp

<section id="participants-section" aria-labelledby="participants-title" class="rounded-2xl border border-line bg-surface-1 p-5">
    <h2 id="participants-title" class="mb-1 text-xl font-bold text-fg">Who's coming</h2>

    @if ($this->isUnavailable('people'))
        <x-service-unavailable compact :service="$unavailable['people']" />
    @endif

    @foreach ($groups as $group)
        @php($members = $participants->filter(fn ($p) => ParticipantStatus::tryFrom($p['status']) === $group['status']))
        @if ($members->isNotEmpty())
            <h3 class="mt-2.5 mb-0.5 font-sans text-[13px] font-semibold tracking-normal text-subtle">{{ $group['label'] }} ({{ $members->count() }})</h3>
            <ul>
                @foreach ($members as $participant)
                    @php($person = $people->get($participant['user_id']))
                    <li wire:key="participant-{{ $participant['user_id'] }}" class="flex items-center gap-2.5 py-1.5 text-[15px] text-fg">
                        <x-avatar :name="$person['name'] ?? '?'" :src="$person['avatar'] ?? null" size="sm" />
                        <span class="min-w-0 flex-1 truncate">{{ $participant['user_id'] === $userId ? 'You' : ($person['name'] ?? 'Someone') }}</span>
                        <span @class(['shrink-0 text-[13px]', 'text-subtle' => $participant['is_host'], $group['tone'] => ! $participant['is_host']])>
                            {{ $participant['is_host'] ? 'Host' : $group['note'] }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    @endforeach
</section>
