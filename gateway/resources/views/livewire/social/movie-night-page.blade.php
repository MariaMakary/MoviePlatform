@use('MoviePlatform\Common\MovieNights\ParticipantStatus')

<div class="space-y-8">
    <a href="{{ route('movie-nights.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-[15px] text-muted hover:text-fg">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/></svg>
        Movie nights
    </a>

    @if ($this->isUnavailable('night'))
        <x-service-unavailable :service="$unavailable['night']" :retry="true" />
    @elseif ($night)
        @php
            $link = $night['meeting_link'] && Str::startsWith($night['meeting_link'], ['https://', 'http://']) ? $night['meeting_link'] : null;
            $hosting = $night['host_id'] === $userId;
            $place = collect([$night['location'] ? 'at '.$night['location'] : null, $link ? 'online' : null])->filter()->join(' and ');
            $waiting = $counts->get(ParticipantStatus::Pending->value, 0);
        @endphp

        <div class="flex flex-wrap items-center gap-5">
            <x-date-block :value="$night['scheduled_at']" />

            <div class="min-w-0 flex-1">
                <h1 class="text-[2.125rem] leading-none font-bold wrap-anywhere text-fg sm:text-[2.875rem]">{{ $night['title'] }}</h1>

                <div class="mt-2 flex flex-wrap gap-x-4.5 gap-y-1.5 text-[15px] text-muted">
                    @if ($night['location'])
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21ZM12 12a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/></svg>
                            <span class="wrap-anywhere">{{ $night['location'] }}</span>
                        </span>
                    @endif
                    @if ($link)
                        <span class="inline-flex min-w-0 items-center gap-1.5">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.5-2.5v9L15 14M4 7h11v10H4z"/></svg>
                            <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" class="font-semibold break-all text-cerulean-light hover:underline">{{ Str::after($link, '://') }}</a>
                        </span>
                    @endif
                    @if (! $hosting && $host)
                        <span class="inline-flex items-center gap-1.5">
                            <x-avatar :name="$host['name']" :src="$host['avatar']" size="xs" />
                            Hosted by {{ $host['name'] }}
                        </span>
                    @endif
                </div>

                @if ($night['description'])
                    <p class="mt-2 max-w-2xl text-[15px] whitespace-pre-line wrap-anywhere text-muted">{{ $night['description'] }}</p>
                @endif

                <div class="mt-2.5 flex flex-wrap gap-2">
                    @if ($open)
                        <x-pill tone="live">Voting open</x-pill>
                    @elseif ($finalized)
                        <x-pill tone="final">Movie chosen</x-pill>
                    @elseif ($cancelled)
                        <x-pill>Cancelled</x-pill>
                    @endif

                    @if ($hosting)
                        <x-pill>You're hosting</x-pill>
                    @elseif ($myStatus === ParticipantStatus::Accepted)
                        <x-pill>You're going</x-pill>
                    @elseif ($myStatus === ParticipantStatus::Pending)
                        <x-pill>Invited</x-pill>
                    @elseif ($myStatus === ParticipantStatus::Declined)
                        <x-pill>You declined</x-pill>
                    @endif
                </div>
            </div>

            @if ($canManage)
                <div class="flex w-full gap-2.5 sm:ml-auto sm:w-auto">
                    <x-button variant="ghost" size="lg" class="flex-1 sm:flex-none" x-data x-on:click="$dispatch('open-modal', 'cancel-night')">Cancel night</x-button>
                    <x-button size="lg" class="flex-1 sm:flex-none" x-data x-on:click="$dispatch('open-modal', 'finalize-night')" :disabled="$leaders === []">Finalize</x-button>
                </div>
            @endif
        </div>

        @if ($canAnswer)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line bg-surface-1 px-5 py-4">
                <p class="text-fg">
                    @if ($myStatus === ParticipantStatus::Accepted)
                        You're going. Changed your mind?
                    @elseif ($myStatus === ParticipantStatus::Declined)
                        You declined. You can still join while the night is open.
                    @else
                        Are you coming?
                    @endif
                </p>
                <div class="flex w-full gap-2.5 sm:w-auto">
                    @unless ($myStatus === ParticipantStatus::Declined)
                        <x-button variant="ghost" class="flex-1 sm:flex-none" wire:click="answer('{{ $night['id'] }}', '{{ ParticipantStatus::Declined->value }}')">Decline</x-button>
                    @endunless
                    @unless ($myStatus === ParticipantStatus::Accepted)
                        <x-button variant="secondary" class="flex-1 sm:flex-none" wire:click="answer('{{ $night['id'] }}', '{{ ParticipantStatus::Accepted->value }}')">Accept</x-button>
                    @endunless
                </div>
            </div>
        @endif

        @if ($answerError)
            <p role="alert" class="rounded-lg border border-neon-rose/40 bg-neon-rose/10 px-3 py-2 text-sm text-fg">{{ $answerError }}</p>
        @endif

        @if ($cancelled)
            <div role="status" class="rounded-2xl border border-line bg-surface-1 px-6 py-5 text-center">
                <p class="font-semibold text-fg">This movie night was cancelled.</p>
                <p class="mt-1 text-sm text-muted">The host called it off, so there's no voting and nothing to join.</p>
            </div>
        @endif

        @if ($finalized)
            <section aria-labelledby="final-title" class="relative overflow-hidden rounded-[1.125rem] border border-line bg-surface-1">
                @if ($winner['backdrop_url'] ?? null)
                    <img src="{{ $winner['backdrop_url'] }}" alt="" class="absolute inset-0 h-full w-full object-cover">
                    <div class="absolute inset-0 bg-linear-to-t from-jet from-10% via-jet/75 via-45% to-jet/10 sm:bg-linear-to-r" aria-hidden="true"></div>
                @endif

                <div class="relative flex flex-col items-start gap-5 px-5 py-7 sm:flex-row sm:items-end sm:gap-7 sm:px-10 sm:py-11">
                    @if ($this->isUnavailable('winner'))
                        <x-service-unavailable compact :service="$unavailable['winner']" :retry="true" />
                    @else
                        @if ($winner['poster_url'] ?? null)
                            <img src="{{ $winner['poster_url'] }}" alt="Poster of {{ $winner['title'] }}" class="w-25 shrink-0 rounded-xl border border-line sm:w-[9.375rem]">
                        @endif
                        <div class="min-w-0">
                            <p class="text-[15px] font-semibold text-cerulean-light">We're watching</p>
                            <h2 id="final-title" class="mt-1.5 mb-2.5 max-w-[35rem] text-[2.375rem] leading-[0.95] font-bold wrap-anywhere text-fg sm:text-[3.375rem]">
                                {{ $winner['title'] ?? 'A movie no longer in the catalog' }}
                            </h2>
                            <p class="text-[15px] text-muted">
                                <x-date :value="$night['scheduled_at']" format="D j M \a\t H:i" />{{ $place !== '' ? ', '.$place : '' }}.
                                Won with {{ $winnerVotes }} of {{ $votesCast }} {{ Str::plural('vote', $votesCast) }}.
                            </p>
                            <div class="mt-5 flex flex-wrap gap-2.5">
                                <livewire:intelligence.add-to-calendar :primary="true"
                                    :title="$night['title'].($winner ? ': '.$winner['title'] : '')"
                                    :start="$night['scheduled_at']"
                                    :description="$night['description']"
                                    :location="$night['location'] ?? $night['meeting_link']"
                                    :url="route('movie-nights.show', $night['id'])"
                                    :key="'calendar-night-'.$night['id']" />
                                @if ($link)
                                    <x-button :href="$link" variant="ghost" size="lg" target="_blank" rel="noopener noreferrer">Join the call</x-button>
                                @endif
                                @if ($winner)
                                    <x-button :href="route('movies.show', $winner['id'])" variant="ghost" size="lg">Open movie page</x-button>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_21.25rem]">
            <div class="min-w-0">
                @if ($open)
                    <livewire:social.shortlist :night-id="$night['id']" :key="'shortlist-'.$night['id']" />
                @elseif ($finalized && $results !== [])
                    <section aria-labelledby="results-title">
                        <h2 id="results-title" class="mb-3.5 text-[1.625rem] font-bold text-fg">Final votes</h2>
                        @if ($this->isUnavailable('results'))
                            <x-service-unavailable compact :service="$unavailable['results']" :retry="true" />
                        @endif
                        <ol class="divide-y divide-line rounded-2xl border border-line bg-surface-1 px-5">
                            @foreach ($results as $result)
                                <li wire:key="result-{{ $result['movie_id'] }}" class="flex items-center gap-3 py-3 text-[15px]">
                                    @if ($result['poster_url'])
                                        <img src="{{ $result['poster_url'] }}" alt="" loading="lazy" class="h-12 w-8 shrink-0 rounded object-cover">
                                    @else
                                        <span class="h-12 w-8 shrink-0 rounded bg-surface-2" aria-hidden="true"></span>
                                    @endif
                                    <a href="{{ route('movies.show', $result['movie_id']) }}" @class(['min-w-0 flex-1 wrap-anywhere hover:underline', 'font-semibold text-fg' => $result['movie_id'] === $night['winner_movie_id'], 'text-fg' => $result['movie_id'] !== $night['winner_movie_id']])>{{ $result['title'] }}</a>
                                    <span class="shrink-0 text-muted">{{ $result['votes'] }} {{ Str::plural('vote', $result['votes']) }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif
            </div>

            <aside class="space-y-4" aria-label="About this movie night">
                @if ($canManage)
                    <section aria-labelledby="ready-title" class="rounded-2xl border border-line bg-surface-1 p-5">
                        <h2 id="ready-title" class="mb-3 text-xl font-bold text-fg">Ready to finalize?</h2>
                        @if ($this->isUnavailable('leaders'))
                            <x-service-unavailable compact :service="$unavailable['leaders']" />
                        @elseif ($leaders === [])
                            <p class="text-sm text-muted">Add a movie to the shortlist first.</p>
                        @else
                            @foreach ($leaders as $leader)
                                <div wire:key="leader-card-{{ $leader['id'] }}" class="mb-3.5 flex items-center gap-3">
                                    @if ($leader['poster_url'])
                                        <img src="{{ $leader['poster_url'] }}" alt="" class="h-16.5 w-11 shrink-0 rounded-md object-cover">
                                    @endif
                                    <div class="min-w-0">
                                        <p class="leading-snug font-semibold wrap-anywhere text-fg">{{ $leader['title'] }}</p>
                                        <p class="text-sm text-muted">{{ count($leaders) > 1 ? 'Tied' : 'Leading' }} with {{ $leader['votes'] }} of {{ $votesCast }} {{ Str::plural('vote', $votesCast) }}</p>
                                    </div>
                                </div>
                            @endforeach
                        @endif
                        <p class="text-sm text-muted">
                            @if ($waiting > 0)
                                {{ $waiting }} {{ $waiting === 1 ? "person hasn't" : "people haven't" }} answered yet.
                            @endif
                            Finalizing closes voting and tells everyone.
                        </p>
                    </section>
                @endif

                @include('livewire.social.partials.participants')

                @if ($canInvite)
                    <form wire:submit="invite" class="space-y-3 rounded-2xl border border-line bg-surface-1 p-5">
                        <h2 class="text-xl font-bold text-fg">Invite more people</h2>

                        @if ($this->isUnavailable('invite'))
                            <p role="alert" class="rounded-lg border border-neon-rose/40 bg-neon-rose/10 px-3 py-2 text-sm text-fg">
                                {{ $unavailable['invite'] }} isn't responding, so nobody was invited. Try again in a moment.
                            </p>
                        @endif

                        @include('livewire.social.partials.user-picker')

                        @error('form') <p role="alert" class="text-sm text-neon-rose">{{ $message }}</p> @enderror

                        <x-button type="submit" variant="ghost" class="w-full" wire:target="invite" :disabled="$invitees === []">Send invitations</x-button>
                    </form>
                @endif
            </aside>
        </div>

        @if ($canManage)
            <x-modal name="finalize-night" title="Finalize the movie night?">
                <div x-data="{ choice: $wire.entangle('winnerChoice') }" class="space-y-3">
                    @if ($this->isUnavailable('leaders'))
                        <x-service-unavailable compact :service="$unavailable['leaders']" />
                    @elseif (count($leaders) === 1)
                        <p><span class="font-semibold text-fg">{{ $leaders[0]['title'] }}</span> wins with {{ $leaders[0]['votes'] }} {{ Str::plural('vote', $leaders[0]['votes']) }}.</p>
                    @else
                        <p>It's a tie. Pick the movie for the night:</p>
                        <fieldset class="space-y-2">
                            <legend class="sr-only">Tied movies</legend>
                            @foreach ($leaders as $leader)
                                <label wire:key="leader-{{ $leader['id'] }}" class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg bg-surface-1 px-3 py-2 ring-1 ring-line has-[:checked]:ring-cerulean">
                                    <input type="radio" name="winner" value="{{ $leader['id'] }}" x-model="choice" class="accent-cerulean">
                                    <span class="flex-1 text-fg">{{ $leader['title'] }}</span>
                                    <span class="text-xs text-muted">{{ $leader['votes'] }} {{ Str::plural('vote', $leader['votes']) }}</span>
                                </label>
                            @endforeach
                        </fieldset>
                    @endif
                    <p class="text-muted">Voting closes and everyone going is told which movie won. This can't be undone.</p>

                    <div class="flex justify-end gap-2 pt-2">
                        <x-button variant="ghost" x-on:click="$dispatch('close-modal', 'finalize-night')">Not yet</x-button>
                        <x-button wire:click="finalize"
                                  x-bind:disabled="{{ $this->isUnavailable('leaders') ? 'true' : (count($leaders) > 1 ? '! choice' : 'false') }}">Finalize</x-button>
                    </div>
                </div>
            </x-modal>

            <x-modal name="cancel-night" title="Cancel this movie night?">
                Everyone invited will see it as cancelled, and nobody can vote or join any more. This can't be undone.

                <x-slot:footer>
                    <x-button variant="ghost" x-on:click="$dispatch('close-modal', 'cancel-night')">Keep it</x-button>
                    <x-button variant="danger" wire:click="cancel">Cancel movie night</x-button>
                </x-slot:footer>
            </x-modal>
        @endif
    @endif
</div>
