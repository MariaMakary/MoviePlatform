@if ($review['is_hidden'])
    <x-pill tone="down" :dot="true">Hidden</x-pill>
@endif
@if ($review['author_blocked'])
    <x-pill tone="wait" :dot="true">Author blocked</x-pill>
@endif
@if (! $review['is_hidden'] && ! $review['author_blocked'])
    <x-pill tone="live">Visible</x-pill>
@endif
