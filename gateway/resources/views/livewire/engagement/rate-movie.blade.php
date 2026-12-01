@php
    $average = $summary['average'] ?? null;
    $count = $summary['count'] ?? 0;
    $myScore = $summary['my_score'] ?? null;
@endphp

<div class="contents">
@if ($card)
<section aria-labelledby="your-rating-title" class="rounded-2xl border border-line bg-surface-1 p-5 sm:p-6">
<div class="space-y-3.5" wire:key="rating-card-{{ $myScore ?? 0 }}"
     x-data="{ hover: 0, score: {{ $myScore ?? 0 }}, words: {{ \Illuminate\Support\Js::from(\App\Livewire\Engagement\RateMovie::WORDS) }} }">
    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        <h2 id="your-rating-title" class="text-xl font-bold text-fg">Your rating</h2>
        @if ($loggedIn && ! $this->isUnavailable('rating'))
            <p class="text-sm text-muted" aria-live="polite"
               x-text="hover ? hover + ' / 5 · ' + words[hover - 1] : (score ? 'You rated it ' + score + ' / 5 · ' + words[score - 1] : 'Not rated yet')">
                {{ $myScore ? 'You rated it '.$myScore.' / 5 · '.\App\Livewire\Engagement\RateMovie::WORDS[$myScore - 1] : 'Not rated yet' }}
            </p>
        @endif
    </div>

    @if ($this->isUnavailable('rating'))
        <x-service-unavailable :service="$unavailable['rating']" :retry="true" compact />
    @elseif ($loggedIn)
        <div class="flex flex-wrap gap-1.5" role="group" aria-label="Rate from 1 to {{ $maxScore }} stars" @mouseleave="hover = 0">
            @for ($i = 1; $i <= $maxScore; $i++)
                <button type="button"
                        wire:click="rate({{ $i }})" @click="score = {{ $i }}" wire:loading.attr="disabled" wire:target="rate"
                        @mouseenter="hover = {{ $i }}" @focus="hover = {{ $i }}" @blur="hover = 0"
                        aria-label="{{ $i }} {{ Str::plural('star', $i) }}, {{ \App\Livewire\Engagement\RateMovie::WORDS[$i - 1] }}"
                        aria-pressed="{{ $myScore === $i ? 'true' : 'false' }}"
                        class="inline-flex h-13 w-13 items-center justify-center rounded-xl bg-surface-2 ring-1 ring-line transition hover:ring-line-strong focus-visible:ring-2 focus-visible:ring-cerulean focus-visible:outline-none disabled:opacity-50"
                        :class="(hover || score) >= {{ $i }} ? 'text-neon-rose' : 'text-line-strong'">
                    <x-icons.star class="h-7 w-7" />
                </button>
            @endfor
        </div>
        <a href="#reviews-section" class="inline-flex min-h-11 items-center text-sm font-semibold text-cerulean-light hover:underline">Write a review</a>
    @else
        <x-button variant="secondary" wire:click="logIn" wire:target="logIn">Log in to rate</x-button>
    @endif

    @if ($error)
        <p role="alert" class="text-sm text-neon-rose">{{ $error }}</p>
    @endif
</div>
</section>
@else

<div class="inline-flex flex-col items-start gap-1" @if ($inBar) x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false" @endif>
    @if ($inBar)
        {{-- Phones (1340): a star button in the bottom bar opens the stars above it. --}}
        <button type="button" x-on:click="open = ! open" :aria-expanded="open.toString()" aria-label="Your rating"
                class="inline-flex h-12 w-12 items-center justify-center rounded-lg bg-surface-2 text-fg ring-1 ring-line sm:hidden focus-visible:ring-2 focus-visible:ring-cerulean focus-visible:outline-none">
            <x-icons.star @class(['h-5 w-5', 'text-neon-rose' => $myScore]) />
        </button>
    @endif

    @if ($this->isUnavailable('rating'))
        <div @if ($inBar) :class="open ? '' : 'max-sm:hidden'" class="max-sm:fixed max-sm:inset-x-4 max-sm:bottom-24 max-sm:z-30" @endif>
            <x-service-unavailable :service="$unavailable['rating']" :retry="true" compact />
        </div>
    @else
        <div @if ($inBar) :class="open ? '' : 'max-sm:hidden'" @endif
             @class(['inline-flex flex-wrap items-center gap-x-5 gap-y-2 rounded-lg bg-surface-1 px-3 py-2 text-sm ring-1 ring-line',
                     'sm:min-h-12 max-sm:fixed max-sm:inset-x-4 max-sm:bottom-24 max-sm:z-30 max-sm:justify-center max-sm:bg-surface-2 max-sm:py-3 max-sm:shadow-2xl' => $inBar])>
            @if ($showAverage)
                {{-- Average of every user --}}
                <span class="inline-flex items-center gap-2">
                    @if ($count > 0)
                        <x-rating-stars :value="$average" :max="$maxScore" size="sm" />
                        <span class="font-semibold text-fg">{{ number_format($average, 1) }}</span>
                        <span class="text-muted">({{ $count }} {{ Str::plural('rating', $count) }})</span>
                    @else
                        <span class="text-muted">No ratings yet</span>
                    @endif
                </span>
            @endif

            @if ($loggedIn)
                {{-- The key changes with the score, so Alpine starts again from the saved score after each rating --}}
                <span wire:key="my-score-{{ $myScore ?? 0 }}" x-data="{ hover: 0, score: {{ $myScore ?? 0 }} }"
                      class="inline-flex items-center gap-2" role="group" aria-label="Your rating">
                    <span class="text-muted">{{ $myScore ? 'Your rating' : 'Rate it' }}</span>
                    <span class="inline-flex" @mouseleave="hover = 0">
                        @for ($i = 1; $i <= $maxScore; $i++)
                            <button type="button"
                                    wire:click="rate({{ $i }})" @click="score = {{ $i }}" wire:loading.attr="disabled"
                                    @mouseenter="hover = {{ $i }}" @focus="hover = {{ $i }}" @blur="hover = 0"
                                    aria-label="Rate {{ $i }} out of {{ $maxScore }}" aria-pressed="{{ $myScore === $i ? 'true' : 'false' }}"
                                    class="rounded p-0.5 transition focus-visible:ring-2 focus-visible:ring-cerulean focus-visible:outline-none disabled:opacity-50"
                                    :class="(hover || score) >= {{ $i }} ? 'text-neon-rose' : 'text-line-strong'">
                                <x-icons.star class="h-5 w-5" />
                            </button>
                        @endfor
                    </span>
                </span>
            @else
                <button type="button" wire:click="logIn" wire:loading.attr="disabled" wire:target="logIn" class="font-semibold text-cerulean-light hover:underline">Log in to rate</button>
            @endif
        </div>
    @endif

    @if ($error)
        <p role="alert" class="text-xs text-neon-rose">{{ $error }}</p>
    @endif
</div>
@endif
</div>
