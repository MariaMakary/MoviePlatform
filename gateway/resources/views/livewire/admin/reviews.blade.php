@php
    use App\Livewire\Admin\Reviews;

    $selectClasses = 'block w-full rounded-lg border border-line bg-jet px-3 py-2 text-sm text-fg focus:ring-[1.5px] focus:ring-neon-rose/75 focus:outline-none';
    $filteredMovie = $movie !== '' ? ($movies[$movie]['title'] ?? 'this movie') : null;
    $confirmations = [
        'hide' => ['Hide this review?', 'It disappears from the movie page and the author\'s profile. You can unhide it later.', 'Hide', 'danger'],
        'unhide' => ['Unhide this review?', 'It shows again on the movie page and the author\'s profile, unless the author is blocked.', 'Unhide', 'primary'],
        'delete' => ['Delete this review?', 'This deletes it for good. The author can write a new one.', 'Delete', 'danger'],
    ];
    $confirmation = $confirmations[$pendingAction ?? ''] ?? null;
@endphp

<x-admin.layout title="Reviews" description="Hide, show again or delete reviews. Filter them by sentiment, movie or status.">
    <div class="flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-44">
            <label for="filter-sentiment" class="mb-1 block text-xs font-medium text-muted">Sentiment</label>
            <select id="filter-sentiment" wire:model.live="sentiment" class="{{ $selectClasses }}">
                <option value="">All</option>
                @foreach (Reviews::SENTIMENTS as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="w-full sm:w-52">
            <label for="filter-status" class="mb-1 block text-xs font-medium text-muted">Status</label>
            <select id="filter-status" wire:model.live="status" class="{{ $selectClasses }}">
                <option value="">All</option>
                @foreach (Reviews::STATUSES as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        @if ($filteredMovie)
            <span class="inline-flex items-center gap-2 rounded-full bg-cerulean/15 py-1 pr-1 pl-3 text-sm text-cerulean-light ring-1 ring-cerulean/30">
                Movie: <span class="max-w-48 truncate font-medium">{{ $filteredMovie }}</span>
                <button type="button" wire:click="clearMovie" wire:loading.attr="disabled" wire:target="clearMovie" class="rounded-full p-1 hover:bg-surface-2" aria-label="Show every movie">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </span>
        @else
            <p class="pb-2 text-xs text-subtle">Click a movie title to see only its reviews.</p>
        @endif
    </div>

    @if ($notice)
        <p role="status" class="rounded-lg bg-cerulean/10 px-4 py-2 text-sm text-cerulean-light ring-1 ring-cerulean/30">{{ $notice }}</p>
    @endif
    @if ($error)
        <p role="alert" class="rounded-lg bg-neon-rose/10 px-4 py-2 text-sm text-pink-200 ring-1 ring-neon-rose/30">{{ $error }}</p>
    @endif

    <div wire:loading.class="opacity-50" class="space-y-4 transition">
        @if ($this->isUnavailable('reviews'))
            <x-service-unavailable :service="$unavailable['reviews']" :retry="true" />
        @elseif ($reviews === [])
            <x-empty-state :title="$filtered ? 'No reviews match these filters' : 'No reviews yet'"
                           :description="$filtered ? 'Try other filters.' : 'Reviews will show up here once members write them.'" />
        @else
            <p class="text-sm text-muted">{{ number_format($total) }} {{ Str::plural('review', $total) }}</p>

            @php
                // Each review once, for the table (from sm) and the cards (phones).
                $rows = array_map(fn (array $review) => $review + [
                    'author' => $authors[$review['user_id']] ?? null,
                    'movieTitle' => $movies[$review['movie_id']]['title'] ?? null,
                    'actions' => [
                        $review['is_hidden'] ? ['Unhide', 'ghost', "confirm('unhide', '{$review['id']}')"] : ['Hide', 'ghost', "confirm('hide', '{$review['id']}')"],
                        ['Delete', 'danger-ghost', "confirm('delete', '{$review['id']}')"],
                    ],
                ], $reviews);
            @endphp

            <div class="relative hidden overflow-x-auto rounded-[14px] border border-line sm:block">
                <table class="w-full min-w-[56rem] text-left text-sm">
                    <thead class="border-b border-line bg-surface-1 text-xs tracking-wider text-muted uppercase">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Review</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Author</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Movie</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Sentiment</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Date</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($rows as $review)
                            @php([$author, $movieTitle] = [$review['author'], $review['movieTitle']])
                            <tr wire:key="admin-review-{{ $review['id'] }}" class="align-top">
                                <td class="max-w-xs px-4 py-3 text-fg">
                                    <p class="line-clamp-3 wrap-anywhere">{{ Str::limit($review['body'], 160) }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($author)
                                        <a href="{{ route('users.show', $review['user_id']) }}" class="flex items-center gap-2 text-fg hover:text-fg hover:underline">
                                            <x-avatar :name="$author['name']" :src="$author['avatar'] ?? null" size="xs" />
                                            <span class="truncate">{{ $author['name'] }}</span>
                                        </a>
                                    @else
                                        <span class="text-subtle">Unknown member</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <button type="button" wire:click="filterMovie('{{ $review['movie_id'] }}')" wire:loading.attr="disabled" wire:target="filterMovie('{{ $review['movie_id'] }}')" class="text-left text-fg hover:text-fg hover:underline"
                                            title="Show only this movie's reviews">
                                        {{ $movieTitle ?? 'Unknown movie' }}
                                    </button>
                                    <a href="{{ route('movies.show', $review['movie_id']) }}" class="block text-xs text-cerulean-light hover:text-fg">Open movie page</a>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($review['sentiment_label'])
                                        @include('livewire.engagement.reviews.sentiment-badge', ['label' => $review['sentiment_label']])
                                    @else
                                        <span class="text-xs text-subtle">Not analyzed</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-muted">
                                    <x-date :value="$review['created_at']" format="j M Y" />
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-col items-start gap-1">
                                        @include('livewire.admin.partials.review-status', ['review' => $review])
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    @include('livewire.admin.partials.row-actions', ['actions' => $review['actions'], 'card' => false])
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Phones: one card per review, its actions as full-width buttons (1348). --}}
            <ul class="space-y-3 sm:hidden">
                @foreach ($rows as $review)
                    <li wire:key="admin-review-card-{{ $review['id'] }}" class="space-y-3 rounded-[14px] border border-line bg-surface-1 p-4">
                        <div class="flex items-center gap-3">
                            @if ($review['author'])
                                <x-avatar :name="$review['author']['name']" :src="$review['author']['avatar'] ?? null" size="md" />
                            @endif
                            <div class="min-w-0">
                                @if ($review['author'])
                                    <a href="{{ route('users.show', $review['user_id']) }}" class="block truncate font-semibold text-fg hover:underline">{{ $review['author']['name'] }}</a>
                                @else
                                    <span class="block font-semibold text-subtle">Unknown member</span>
                                @endif
                                <button type="button" wire:click="filterMovie('{{ $review['movie_id'] }}')" wire:loading.attr="disabled" wire:target="filterMovie('{{ $review['movie_id'] }}')"
                                        class="block max-w-full truncate text-left text-sm text-muted hover:text-fg hover:underline" title="Show only this movie's reviews">
                                    on {{ $review['movieTitle'] ?? 'Unknown movie' }}
                                </button>
                            </div>
                        </div>
                        <p class="line-clamp-4 text-fg wrap-anywhere">{{ Str::limit($review['body'], 240) }}</p>
                        <div class="flex flex-wrap items-center gap-2 text-sm text-muted">
                            @include('livewire.admin.partials.review-status', ['review' => $review])
                            @if ($review['sentiment_label'])
                                @include('livewire.engagement.reviews.sentiment-badge', ['label' => $review['sentiment_label']])
                            @endif
                            <x-date :value="$review['created_at']" format="j M Y" />
                        </div>
                        @include('livewire.admin.partials.row-actions', ['actions' => $review['actions'], 'card' => true])
                    </li>
                @endforeach
            </ul>

            @if ($lastPage > 1)
                <nav class="flex items-center justify-between text-sm text-muted" aria-label="Pagination">
                    <x-button variant="ghost" size="sm" wire:click="goToPage({{ $page - 1 }})" :disabled="$page <= 1">Previous</x-button>
                    <span>Page {{ $page }} of {{ $lastPage }}</span>
                    <x-button variant="ghost" size="sm" wire:click="goToPage({{ $page + 1 }})" :disabled="$page >= $lastPage">Next</x-button>
                </nav>
            @endif
        @endif
    </div>

    <x-modal name="moderate-review" :title="$confirmation[0] ?? 'Confirm'">
        {{ $confirmation[1] ?? '' }}

        <x-slot:footer>
            <x-button variant="ghost" x-on:click="$dispatch('close-modal', 'moderate-review')">Cancel</x-button>
            <x-button :variant="$confirmation[3] ?? 'primary'" wire:click="apply" wire:loading.attr="disabled" wire:target="apply">{{ $confirmation[2] ?? 'Confirm' }}</x-button>
        </x-slot:footer>
    </x-modal>
</x-admin.layout>
