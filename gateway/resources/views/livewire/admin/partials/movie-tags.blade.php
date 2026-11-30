{{-- A movie's tags in the admin list ($movie), in its table row and its phone card. --}}
@if ($movie['is_edited'])
    <x-pill tone="final">Edited</x-pill>
@endif
@if ($movie['tmdb_id'] === null)
    <x-pill>Not from TMDB</x-pill>
@endif
