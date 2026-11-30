<section id="similar-section" class="space-y-4" aria-labelledby="similar-title">
    <div>
        <h2 id="similar-title" class="text-2xl font-bold text-fg sm:text-3xl">Similar movies</h2>
        <p class="text-sm text-muted">If you liked this one.</p>
    </div>

    @if ($this->isUnavailable('similar'))
        <x-service-unavailable :service="$unavailable['similar']" :retry="true" />
    @elseif ($movies === [])
        <x-empty-state title="No similar movies found" />
    @else
        <x-movie-row label="Similar movies">
            @foreach ($movies as $similar)
                <x-movie-row.item wire:key="similar-{{ $similar['id'] }}">
                    <x-movie-card :movie="$similar" :href="route('movies.show', $similar['id'])" :watchlist="$watchlist" />
                </x-movie-row.item>
            @endforeach
        </x-movie-row>
    @endif
</section>
