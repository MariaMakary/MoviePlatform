@props(['tone' => 'neutral', 'dot' => null])

@php
    $tones = [
        'live' => 'border-success/40 text-success',
        'final' => 'border-cerulean-light/40 text-cerulean-light',
        'wait' => 'border-warn/40 text-warn',
        'down' => 'border-neon-rose/45 text-neon-rose',
        'neutral' => 'border-line text-muted',
    ];
    // A dot in the pill's colour: always for "live", on request for the others (e.g. Up / Degraded / Down).
    $dot ??= $tone === 'live';
@endphp

<span {{ $attributes->class(['inline-flex h-7 shrink-0 items-center gap-1.5 rounded-full border px-2.5 text-[13px] font-semibold whitespace-nowrap', $tones[$tone]]) }}>
    @if ($dot)
        <span class="h-[7px] w-[7px] rounded-full bg-current" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
