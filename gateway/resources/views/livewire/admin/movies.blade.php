<x-admin.layout title="Movies" description="Import movies from TMDB, then edit or delete them in the catalog.">
    <section class="space-y-3 rounded-2xl border border-line bg-surface-1 p-5" aria-labelledby="import-title">
        <h2 id="import-title" class="text-sm font-semibold text-fg">Import from TMDB</h2>
        <form wire:submit="import" class="flex flex-wrap items-start gap-2">
            <div class="min-w-48 flex-1">
                <label for="tmdbId" class="sr-only">TMDB id</label>
                <input id="tmdbId" type="text" inputmode="numeric" wire:model="tmdbId" placeholder="TMDB id, e.g. 27205" autocomplete="off"
                       @error('tmdbId') aria-invalid="true" aria-describedby="tmdbId-error" @enderror
                       @class(['block w-full rounded-lg border bg-surface-1 px-3 py-2 text-sm text-fg placeholder-subtle focus:ring-[1.5px] focus:ring-neon-rose/75 focus:outline-none',
                               'border-line-strong' => ! $errors->has('tmdbId'), 'border-neon-rose' => $errors->has('tmdbId')])>
                @error('tmdbId')
                    <p id="tmdbId-error" class="mt-1 text-sm text-neon-rose">{{ $message }}</p>
                @enderror
            </div>
            <x-button type="submit" variant="secondary" wire:loading.attr="disabled" wire:target="import">Import</x-button>
        </form>
        <p class="text-xs text-subtle">The id is the number in the movie's TMDB address: themoviedb.org/movie/<strong>27205</strong>-inception.</p>
        @if ($this->isUnavailable('import'))
            <x-service-unavailable :service="$unavailable['import']" compact />
        @endif
    </section>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="w-full sm:w-72 sm:max-w-full">
            <label for="q" class="sr-only">Search by title</label>
            <div class="relative">
                <input id="q" type="search" wire:model.live.debounce.400ms="q" placeholder="Search by title…" maxlength="100"
                       class="block w-full rounded-lg border border-line-strong bg-surface-1 py-2 pl-3 pr-10 text-sm text-fg placeholder-subtle focus:ring-[1.5px] focus:ring-neon-rose/75 focus:outline-none">
                <x-search-spinner target="q" />
            </div>
        </div>
        @unless ($this->isUnavailable('movies'))
            <p class="text-sm text-muted">{{ $meta['total'] }} {{ $meta['total'] === 1 ? 'movie' : 'movies' }}</p>
        @endunless
    </div>

    @if ($this->isUnavailable('movies'))
        <x-service-unavailable :service="$unavailable['movies']" :retry="true" />
    @elseif ($movies === [])
        <x-empty-state title="No movies found" :description="$q !== '' ? 'No title matches “'.$q.'”.' : 'Import one from TMDB above, or run catalog:sync-popular.'" />
    @else
        @php
            // Each movie once, for the table (from sm) and the cards (phones).
            $rows = array_map(fn (array $movie) => $movie + [
                'poster' => $movie['poster_url'] ? \App\Services\TmdbImage::url($movie['poster_path'], 'w92') : null,
                'year' => $movie['release_date'] ? substr($movie['release_date'], 0, 4) : '–',
                'actions' => [
                    ['Edit', 'ghost', "edit('{$movie['id']}')"],
                    ['Delete', 'danger-ghost', "confirmDelete('{$movie['id']}', ".\Illuminate\Support\Js::from($movie['title']).')'],
                ],
            ], $movies);
        @endphp

        <div class="relative hidden overflow-x-auto rounded-[14px] border border-line sm:block">
            <table class="w-full min-w-[36rem] text-left text-sm">
                <thead class="bg-surface-1 text-xs tracking-wide text-muted uppercase">
                    <tr>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Poster</span></th>
                        <th scope="col" class="px-4 py-3">Title</th>
                        <th scope="col" class="px-4 py-3">Year</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($rows as $movie)
                        <tr wire:key="movie-{{ $movie['id'] }}" class="hover:bg-surface-2">
                            <td class="w-14 px-4 py-2">
                                @if ($movie['poster'])
                                    <img src="{{ $movie['poster'] }}" alt="" class="h-15 w-10 rounded object-cover" loading="lazy">
                                @else
                                    <div class="h-15 w-10 rounded bg-surface-1" aria-hidden="true"></div>
                                @endif
                            </td>
                            <td class="px-4 py-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('movies.show', $movie['id']) }}" class="font-medium text-fg hover:underline">{{ $movie['title'] }}</a>
                                    @include('livewire.admin.partials.movie-tags', ['movie' => $movie])
                                </div>
                            </td>
                            <td class="px-4 py-2 text-muted">{{ $movie['year'] }}</td>
                            <td class="px-4 py-2">
                                @include('livewire.admin.partials.row-actions', ['actions' => $movie['actions'], 'card' => false])
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Phones: one card per movie, its actions as full-width buttons (1348). --}}
        <ul class="space-y-3 sm:hidden">
            @foreach ($rows as $movie)
                <li wire:key="movie-card-{{ $movie['id'] }}" class="space-y-3 rounded-[14px] border border-line bg-surface-1 p-4">
                    <div class="flex items-center gap-3">
                        @if ($movie['poster'])
                            <img src="{{ $movie['poster'] }}" alt="" class="h-15 w-10 shrink-0 rounded object-cover" loading="lazy">
                        @else
                            <div class="h-15 w-10 shrink-0 rounded bg-surface-2" aria-hidden="true"></div>
                        @endif
                        <div class="min-w-0">
                            <a href="{{ route('movies.show', $movie['id']) }}" class="block font-semibold text-fg hover:underline wrap-anywhere">{{ $movie['title'] }}</a>
                            <span class="text-sm text-muted">{{ $movie['year'] }}</span>
                        </div>
                    </div>
                    @if ($movie['is_edited'] || $movie['tmdb_id'] === null)
                        <div class="flex flex-wrap items-center gap-2">
                            @include('livewire.admin.partials.movie-tags', ['movie' => $movie])
                        </div>
                    @endif
                    @include('livewire.admin.partials.row-actions', ['actions' => $movie['actions'], 'card' => true])
                </li>
            @endforeach
        </ul>

        @if ($meta['last_page'] > 1)
            <nav class="flex items-center justify-between text-sm text-muted" aria-label="Pagination">
                <x-button variant="ghost" size="sm" wire:click="goToPage({{ $page - 1 }})" :disabled="$page <= 1">Previous</x-button>
                <span>Page {{ $page }} of {{ $meta['last_page'] }}</span>
                <x-button variant="ghost" size="sm" wire:click="goToPage({{ $page + 1 }})" :disabled="$page >= $meta['last_page']">Next</x-button>
            </nav>
        @endif
    @endif

    <x-modal name="edit-movie" title="Edit movie" max-width="2xl">
        @if ($editingId)
            <form wire:submit="save" id="edit-movie-form" class="space-y-4">
                <x-input label="Title" name="title" wire:model="title" maxlength="255" required />

                <div>
                    <label for="overview" class="block text-sm font-medium text-fg">Overview</label>
                    <textarea id="overview" wire:model="overview" rows="4" maxlength="5000"
                              @error('overview') aria-invalid="true" aria-describedby="overview-error" @enderror
                              @class(['mt-1 block w-full rounded-lg border bg-surface-1 px-3 py-2 text-sm text-fg placeholder-subtle focus:ring-[1.5px] focus:ring-neon-rose/75 focus:outline-none',
                                      'border-line-strong' => ! $errors->has('overview'), 'border-neon-rose' => $errors->has('overview')])></textarea>
                    @error('overview')
                        <p id="overview-error" class="mt-1 text-sm text-neon-rose">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input label="Release date" name="release_date" type="date" wire:model="release_date" />
                    <x-input label="Runtime (minutes)" name="runtime" type="number" min="1" max="1000" wire:model="runtime" />
                </div>

                <div x-data="{ path: $wire.entangle('poster_path'), base: @js($imageBase) }" class="flex items-start gap-4">
                    <div class="flex-1">
                        <x-input label="Poster path" name="poster_path" x-model="path" placeholder="/oYuLEt3zVCKq57qu2F8dT7NIa6f.jpg" maxlength="255" />
                        <p class="mt-1 text-xs text-subtle">The part after the size in a TMDB image address.</p>
                    </div>
                    <div class="h-24 w-16 shrink-0 overflow-hidden rounded bg-surface-1" aria-hidden="true">
                        <template x-if="/^\/[A-Za-z0-9_.-]+$/.test(path ?? '')">
                            <img :src="base + path" alt="" class="h-full w-full object-cover">
                        </template>
                    </div>
                </div>

                <fieldset>
                    <legend class="block text-sm font-medium text-fg">Genres</legend>
                    @if ($this->isUnavailable('genres'))
                        <x-service-unavailable :service="$unavailable['genres']" compact class="mt-1" />
                    @else
                        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                            @php($genresInvalid = $errors->has('genre_ids') || $errors->has('genre_ids.*'))
                            @foreach ($genres as $genre)
                                <label wire:key="genre-{{ $genre['id'] }}" class="flex items-center gap-2 text-sm text-fg">
                                    {{-- The first box carries the group's error, so focus lands on the group (1362) --}}
                                    <input type="checkbox" value="{{ $genre['id'] }}" wire:model="genre_ids"
                                           @if ($genresInvalid && $loop->first) aria-invalid="true" aria-describedby="genre_ids-error" @endif
                                           class="h-4 w-4 rounded border-line-strong bg-surface-1 text-cerulean focus:ring-cerulean">
                                    {{ $genre['name'] }}
                                </label>
                            @endforeach
                        </div>
                    @endif
                    @if ($errors->has('genre_ids') || $errors->has('genre_ids.*'))
                        <p id="genre_ids-error" class="mt-1 text-sm text-neon-rose">{{ $errors->first('genre_ids') ?: $errors->first('genre_ids.*') }}</p>
                    @endif
                </fieldset>

                <p class="text-xs text-subtle">Saving marks the movie as edited: the TMDB sync will no longer change these fields.</p>

                @if ($this->isUnavailable('save'))
                    <x-service-unavailable :service="$unavailable['save']" compact />
                @endif
            </form>
        @endif

        <x-slot:footer>
            <x-button variant="ghost" x-on:click="$dispatch('close-modal', 'edit-movie')">Cancel</x-button>
            <x-button type="submit" form="edit-movie-form" wire:loading.attr="disabled" wire:target="save">Save</x-button>
        </x-slot:footer>
    </x-modal>

    <x-modal name="delete-movie" title="Delete movie">
        <p>
            Delete <strong class="text-fg">{{ $deleting['title'] ?? '' }}</strong>? Its ratings, reviews, list entries and
            chat room are removed in the other services too. This cannot be undone.
        </p>
        @if ($this->isUnavailable('delete'))
            <x-service-unavailable :service="$unavailable['delete']" compact class="mt-3" />
        @endif

        <x-slot:footer>
            <x-button variant="ghost" x-on:click="$dispatch('close-modal', 'delete-movie')">Keep it</x-button>
            <x-button variant="danger" wire:click="delete" wire:loading.attr="disabled" wire:target="delete">Delete</x-button>
        </x-slot:footer>
    </x-modal>
</x-admin.layout>
