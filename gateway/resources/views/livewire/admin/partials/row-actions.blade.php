<div @class(['grid grid-cols-2 gap-2' => $card, 'flex justify-end gap-2' => ! $card])>
    @foreach ($actions as [$label, $variant, $click])
        <x-button :variant="$variant" :size="$card ? 'md' : 'sm'" wire:click="{{ $click }}" :class="$card ? 'min-h-11 w-full' : ''">{{ $label }}</x-button>
    @endforeach
</div>
