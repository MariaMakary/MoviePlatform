@if ($blocked)
    <x-pill tone="down" :dot="true">Blocked</x-pill>
@else
    <x-pill tone="live">Active</x-pill>
@endif
