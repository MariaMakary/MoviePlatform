@props(['tone' => 'neutral'])

@php
    $tones = [
        'live' => 'border-success/40 text-success',
        'final' => 'border-cerulean-light/40 text-cerulean-light',
        'wait' => 'border-warn/40 text-warn',
        'neutral' => 'border-line text-muted',
    ];
@endphp

<span {{ $attributes->class(['inline-flex h-7 shrink-0 items-center gap-1.5 rounded-full border px-2.5 text-[13px] font-semibold whitespace-nowrap', $tones[$tone]]) }}>
    @if ($tone === 'live')
        <span class="h-[7px] w-[7px] rounded-full bg-success" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
