<div>
    @if ($this->isUnavailable('lists'))
        <section class="space-y-3 rounded-2xl border border-line bg-surface-1 p-4" aria-labelledby="in-lists-heading">
            <h2 id="in-lists-heading" class="text-lg font-semibold text-fg">In lists</h2>
            <x-service-unavailable :service="$unavailable['lists']" :retry="true" compact />
        </section>
    @elseif ($lists !== [])
        <section class="rounded-2xl border border-line bg-surface-1 p-4" aria-labelledby="in-lists-heading">
            <h2 id="in-lists-heading" class="text-lg font-semibold text-fg">
                In lists
                @if ($total > count($lists))
                    <span class="text-sm font-normal text-muted">({{ number_format($total) }})</span>
                @endif
            </h2>

            <ul class="mt-2 divide-y divide-line">
                @foreach ($lists as $list)
                    <li wire:key="in-list-{{ $list['id'] }}">
                        <a href="{{ route('lists.show', $list['id']) }}"
                           class="group flex min-h-11 items-center gap-3 rounded-lg py-2 focus-visible:ring-2 focus-visible:ring-cerulean focus-visible:outline-none">
                            {{-- The list's first posters, overlapping; nothing when Catalog is down --}}
                            <span class="flex shrink-0 -space-x-3" aria-hidden="true">
                                @foreach (array_slice($list['first_movie_ids'], 0, $stacked) as $movieId)
                                    @if ($posters[$movieId] ?? null)
                                        <img src="{{ $posters[$movieId] }}" alt="" loading="lazy" class="h-11 w-7.5 rounded object-cover ring-2 ring-surface-1">
                                    @endif
                                @endforeach
                            </span>
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-semibold text-fg wrap-anywhere group-hover:underline">{{ $list['title'] }}</span>
                                <span class="block text-xs text-subtle">{{ $list['movie_count'] }} {{ Str::plural('movie', $list['movie_count']) }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
