{{--
    One dashboard chart (1347). $chart = ['type' => line|bar|doughnut, 'labels' => [...], 'values' => [...]]; a doughnut
    also has 'colors' (theme token names, one per slice). A line chart shows its total next to the title; a doughnut
    writes each slice's count and share next to it, so colour is never the only way to read it.
--}}
@php
    $values = $chart['values'] ?? [];
    $total = array_sum($values);
    $donut = ($chart['type'] ?? null) === 'doughnut';
    $height = $donut ? 'h-[130px] w-[130px] sm:h-[170px] sm:w-[170px]' : 'h-56';
    // Full class names, so Tailwind generates them (it never sees a class built from a variable).
    $swatches = ['success' => 'bg-success', 'cerulean-light' => 'bg-cerulean-light', 'neon-rose' => 'bg-neon-rose', 'line-strong' => 'bg-line-strong', 'cerulean' => 'bg-cerulean'];
@endphp

<section class="rounded-[14px] border border-line bg-surface-1 px-5 py-[18px]" aria-labelledby="chart-{{ $id }}-title">
    <div class="flex items-baseline justify-between gap-2.5">
        <h2 id="chart-{{ $id }}-title" class="font-display text-[19px] leading-tight font-bold text-fg">{{ $title }}</h2>
        @if (! $unavailable && ($chart['type'] ?? null) === 'line')
            <span class="font-display text-[22px] font-bold text-fg tabular-nums">{{ number_format($total) }}</span>
        @endif
    </div>
    @isset($subtitle)
        <p class="text-[13px] text-subtle">{{ $subtitle }}</p>
    @endisset

    @if ($unavailable)
        <x-service-unavailable :service="$unavailable" :retry="true" class="mt-3" />
    @elseif ($total === 0)
        <p class="mt-3 rounded-xl border border-dashed border-line-strong px-4 py-10 text-center text-sm text-muted">{{ $empty }}</p>
    @else
        <div @class(['mt-3.5', 'flex items-center gap-4 sm:gap-6' => $donut])>
            {{-- The placeholder has the chart's size and stays until Chart.js has drawn it (no pulse with reduced motion). --}}
            <div wire:key="chart-{{ $id }}" wire:ignore x-data="{ ready: false }" x-init="window.mountAdminChart($el).then(() => ready = true)"
                 data-chart="{{ json_encode($chart) }}" @class(['relative shrink-0', $height]) role="img"
                 aria-label="{{ $title }}{{ $donut ? '' : ': '.number_format($total).' in total' }}">
                <div x-show="! ready" aria-hidden="true"
                     @class(['absolute inset-0 animate-pulse motion-reduce:animate-none', 'rounded-full border-[18px] border-surface-2' => $donut, 'rounded-lg bg-surface-2' => ! $donut])></div>
                <canvas></canvas>
                @if ($donut)
                    <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center" aria-hidden="true">
                        <span class="font-display text-2xl leading-none font-bold text-fg tabular-nums sm:text-[28px]">{{ number_format($total) }}</span>
                        <span class="mt-1 text-xs text-muted">{{ $chart['unit'] ?? '' }}</span>
                    </div>
                @endif
            </div>

            @if ($donut)
                <ul class="grid min-w-0 flex-1 gap-3 text-[15px]">
                    @foreach ($chart['labels'] as $i => $label)
                        <li class="grid grid-cols-[12px_1fr_auto] items-center gap-2.5">
                            <span class="h-3 w-3 rounded-[3px] {{ $swatches[$chart['colors'][$i]] }}" aria-hidden="true"></span>
                            <span class="min-w-0 leading-tight text-fg">{{ $label }}</span>
                            <span class="font-semibold text-fg tabular-nums">
                                {{ number_format($values[$i]) }}<small class="ml-1.5 text-xs font-medium text-muted">{{ round($values[$i] / $total * 100) }}%</small>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif
</section>
