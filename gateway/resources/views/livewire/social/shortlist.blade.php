<section id="shortlist-section" aria-labelledby="shortlist-title">
    <div class="mb-1.5 flex flex-wrap items-center gap-3">
        <h2 id="shortlist-title" class="text-[1.625rem] font-bold text-fg">Shortlist</h2>
        <x-pill tone="live" class="ml-auto">Updates live</x-pill>
    </div>
    <p class="mb-4 text-[15px] text-muted">
        @if ($canVote)
            One vote each. You can change it until the host finalizes.
        @elseif ($open)
            Accept the invitation to propose movies and vote.
        @endif
    </p>

    @if ($actionError)
        <p role="alert" class="mb-3 rounded-lg border border-neon-rose/40 bg-neon-rose/10 px-3 py-2 text-sm text-fg">{{ $actionError }}</p>
    @endif

    @if ($this->isUnavailable('shortlist'))
        <x-service-unavailable :service="$unavailable['shortlist']" :retry="true" compact />
    @elseif ($night)
        @foreach (['cards', 'people'] as $section)
            @if ($this->isUnavailable($section))
                <x-service-unavailable compact :service="$unavailable[$section]" class="mb-3" />
            @endif
        @endforeach

        @if ($candidates === [])
            <x-empty-state title="Add the first movie" :description="$canVote ? 'Search below for a movie to watch together.' : 'Movies proposed for the night show up here with their votes.'" />
        @else
            <ul class="space-y-3">
                @foreach ($candidates as $candidate)
                    @php
                        $mine = $candidate['id'] === $myVote;
                        $share = $votesCast > 0 ? (int) round($candidate['votes'] / $votesCast * 100) : 0;
                        $title = $candidate['card']['title'] ?? 'Unknown movie';
                        $by = collect([$candidate['card']['year'] ?? null, $candidate['added_by_name'] ? 'Added by '.$candidate['added_by_name'] : null])->filter()->join('. ');
                    @endphp
                    <li wire:key="candidate-{{ $candidate['id'] }}"
                        @class(['flex flex-wrap items-center gap-4 rounded-2xl border bg-surface-1 p-3.5 sm:flex-nowrap', 'border-cerulean-light ring-1 ring-cerulean-light ring-inset' => $mine, 'border-line' => ! $mine])>
                        <a href="{{ route('movies.show', $candidate['movie_id']) }}" class="shrink-0 overflow-hidden rounded-lg bg-surface-2">
                            @if ($candidate['card']['poster_url'] ?? null)
                                <img src="{{ $candidate['card']['poster_url'] }}" alt="" loading="lazy" class="h-[5.25rem] w-14 object-cover sm:h-[6.375rem] sm:w-[4.25rem]">
                            @else
                                <span class="block h-[5.25rem] w-14 sm:h-[6.375rem] sm:w-[4.25rem]" aria-hidden="true"></span>
                            @endif
                        </a>

                        <div class="min-w-0 flex-1">
                            <h3 class="text-[1.3125rem] leading-tight font-bold wrap-anywhere">
                                <a href="{{ route('movies.show', $candidate['movie_id']) }}" class="text-fg hover:underline">{{ $title }}</a>
                                @if ($candidate['leading'])
                                    <span class="ml-2 align-middle font-sans text-xs font-semibold tracking-normal text-neon-rose">Leading</span>
                                @endif
                            </h3>
                            @if ($by !== '')
                                <p class="mt-0.5 text-sm text-subtle">{{ $by }}</p>
                            @endif
                            <div class="mt-2.5 h-2 overflow-hidden rounded-full bg-surface-2" role="progressbar" aria-label="Votes for {{ $title }}"
                                 aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $share }}">
                                <div @class(['h-full rounded-full transition-all duration-500', 'bg-neon-rose' => $candidate['leading'], 'bg-cerulean-light' => ! $candidate['leading']]) style="width: {{ $share }}%"></div>
                            </div>
                            <p class="mt-2 flex items-center gap-2.5 text-sm text-muted">
                                @if ($candidate['votes'] > 0)
                                    <span class="font-semibold text-fg">{{ $candidate['votes'] }} {{ Str::plural('vote', $candidate['votes']) }}</span>
                                    {{ $share }}%
                                @else
                                    <span class="font-semibold text-fg">No votes yet</span>
                                @endif
                            </p>
                        </div>

                        @if ($canVote || $candidate['can_remove'])
                            <div class="flex w-full items-center justify-between gap-2 sm:w-auto sm:flex-col sm:items-end">
                                @if ($canVote)
                                    @if ($mine)
                                        <span class="inline-flex h-11 items-center gap-1.5 font-semibold text-cerulean-light">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12.5 4.5 4.5L19 7"/></svg>
                                            Your vote
                                        </span>
                                    @else
                                        <x-button variant="secondary" class="flex-1 sm:w-30 sm:flex-none" wire:click="vote('{{ $candidate['id'] }}')" wire:target="vote, remove"
                                                  aria-label="Vote for {{ $title }}">Vote</x-button>
                                    @endif
                                @endif
                                @if ($candidate['can_remove'])
                                    <button type="button" wire:click="remove('{{ $candidate['id'] }}')" wire:loading.attr="disabled" wire:target="vote, remove"
                                            wire:confirm="Remove {{ $title }} from the shortlist? Its votes are removed too." aria-label="Remove {{ $title }} from the shortlist"
                                            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-subtle transition hover:bg-surface-2 hover:text-fg focus-visible:ring-2 focus-visible:ring-cerulean-light focus-visible:outline-none disabled:opacity-50">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                                    </button>
                                @endif
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($canVote)
            <div class="mt-4 space-y-3 rounded-xl border border-dashed border-line-strong p-3">
                <label for="shortlist-search" class="block text-sm font-medium text-fg">Add a movie to the shortlist</label>
                <div class="relative">
                    <svg class="pointer-events-none absolute top-1/2 left-3 h-5 w-5 -translate-y-1/2 text-subtle" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14ZM20 20l-3.5-3.5"/></svg>
                    <input id="shortlist-search" type="search" wire:model.live.debounce.300ms="search" x-on:keydown.enter.prevent autocomplete="off" maxlength="100"
                           placeholder="Search by title"
                           class="block h-11 w-full rounded-lg border border-line-strong bg-surface-1 pr-10 pl-10 text-sm text-fg placeholder-subtle transition focus:ring-[1.5px] focus:ring-neon-rose/75 focus:outline-none">
                    <x-search-spinner target="search" />
                </div>

                @if ($this->isUnavailable('search'))
                    <x-service-unavailable compact :service="$unavailable['search']" />
                @elseif (mb_strlen(trim($search)) >= \App\Livewire\Social\Shortlist::MIN_SEARCH_LENGTH)
                    <ul class="divide-y divide-line rounded-lg border border-line bg-surface-1" wire:loading.class="opacity-60" wire:target="search">
                        @forelse ($results as $movie)
                            <li wire:key="result-{{ $movie['id'] }}">
                                <button type="button" wire:click="add('{{ $movie['id'] }}')" wire:loading.attr="disabled" wire:target="add"
                                        class="flex min-h-11 w-full items-center gap-3 px-3 py-2 text-left text-sm text-fg hover:bg-surface-2 focus-visible:bg-surface-2 focus-visible:outline-none disabled:opacity-50">
                                    <span class="h-12 w-8 shrink-0 overflow-hidden rounded bg-surface-2">
                                        @if ($movie['poster_url'] ?? null)
                                            <img src="{{ $movie['poster_url'] }}" alt="" loading="lazy" class="h-full w-full object-cover">
                                        @endif
                                    </span>
                                    <span class="min-w-0 flex-1 truncate">
                                        {{ $movie['title'] }}
                                        @if ($movie['year'] ?? null)
                                            <span class="text-muted">({{ $movie['year'] }})</span>
                                        @endif
                                    </span>
                                    <x-icons.plus class="h-4 w-4 text-cerulean-light" />
                                </button>
                            </li>
                        @empty
                            <li class="px-3 py-2 text-sm text-muted">No movie found, or it is already on the shortlist.</li>
                        @endforelse
                    </ul>
                @else
                    <p class="text-xs text-subtle">Type at least {{ \App\Livewire\Social\Shortlist::MIN_SEARCH_LENGTH }} letters of the title.</p>
                @endif
            </div>
        @endif
    @endif
</section>
