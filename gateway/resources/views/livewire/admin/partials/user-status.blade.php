{{-- A user's account status in the admin list ($blocked), in its table row and its phone card. --}}
@if ($blocked)
    <x-pill tone="down" :dot="true">Blocked</x-pill>
@else
    <x-pill tone="live">Active</x-pill>
@endif
