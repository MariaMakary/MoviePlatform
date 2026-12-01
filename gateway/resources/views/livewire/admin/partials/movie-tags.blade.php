@if ($movie['is_edited'])
    <x-pill tone="final">Edited</x-pill>
@endif
@if ($movie['tmdb_id'] === null)
    <x-pill>Not from TMDB</x-pill>
@endif
