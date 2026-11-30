{{--
    The actions of one row in an admin list (1348), shared by its table and its phone card.
    $actions: [[label, x-button variant, wire:click], …]; $card: true for full-width 44 px buttons side by side (phones),
    false for small buttons at the end of a table row.
--}}
<div @class(['grid grid-cols-2 gap-2' => $card, 'flex justify-end gap-2' => ! $card])>
    @foreach ($actions as [$label, $variant, $click])
        <x-button :variant="$variant" :size="$card ? 'md' : 'sm'" wire:click="{{ $click }}" :class="$card ? 'min-h-11 w-full' : ''">{{ $label }}</x-button>
    @endforeach
</div>
