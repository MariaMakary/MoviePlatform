@props(['value', 'time' => true])

<div {{ $attributes->class('w-[4.5rem] shrink-0 rounded-xl bg-surface-2 py-2.5 text-center') }}>
    <x-date :value="$value" format="D" class="block text-[13px] font-semibold text-neon-rose uppercase" />
    <x-date :value="$value" format="j" class="block font-display text-4xl leading-none font-bold text-fg" />
    @if ($time)
        <x-date :value="$value" format="H:i" class="mt-0.5 block text-[13px] text-muted" />
    @else
        <x-date :value="$value" format="M" class="mt-0.5 block text-[13px] text-muted" />
    @endif
</div>
