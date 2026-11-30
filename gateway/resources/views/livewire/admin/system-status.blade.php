@php
    $badges = ['up' => ['live', 'Up'], 'degraded' => ['wait', 'Degraded'], 'down' => ['down', 'Down']];
    $allHealthy = $healthy === $services->count();
@endphp

<x-admin.layout title="System status" description="Each service's own health check: its database and its RabbitMQ connection.">
    <section aria-labelledby="status-summary"
             @class(['flex flex-wrap items-center gap-4 rounded-[14px] border border-l-[3px] border-line bg-surface-1 px-5 py-4 sm:flex-nowrap', 'border-l-success' => $allHealthy, 'border-l-warn' => ! $allHealthy])>
        <div class="min-w-0">
            <h2 id="status-summary" class="font-display text-[22px] font-bold text-fg">{{ $healthy }} of {{ $services->count() }} services healthy</h2>
            <p class="text-sm text-muted" role="status">
                Checked at {{ $checkedAt }}.
                @if ($problems->isEmpty())
                    Every service, its database and its RabbitMQ connection answer.
                @else
                    {{ \Illuminate\Support\Arr::join($problems->all(), ', ', ' and ') }}.
                @endif
            </p>
        </div>

        <x-button variant="secondary" wire:click="$refresh" wire:target="$refresh" class="max-sm:w-full sm:ml-auto">
            <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 1 1-3-6.7L21 8M21 3v5h-5"/></svg>
            Check again
        </x-button>
    </section>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($services as $s)
            @php([$tone, $label] = $badges[$s['state']])
            <section wire:key="status-{{ $s['service'] }}" aria-labelledby="status-{{ $s['service'] }}"
                     @class(['rounded-[14px] border bg-surface-1 px-5 py-[18px]', 'border-line' => $s['state'] === 'up', 'border-warn/40' => $s['state'] === 'degraded', 'border-neon-rose/45' => $s['state'] === 'down'])>
                <div class="flex items-center justify-between gap-2.5">
                    <h2 id="status-{{ $s['service'] }}" class="font-display text-[19px] leading-tight font-bold text-fg">{{ $s['name'] }}</h2>
                    <x-pill :tone="$tone" :dot="true">{{ $label }}</x-pill>
                </div>
                <p class="mt-0.5 text-[13px] text-subtle">{{ $s['address'] }}</p>

                <dl class="mt-4 grid grid-cols-[1fr_auto] gap-x-3 gap-y-2.5 text-[15px]">
                    @foreach (['Database' => $s['database'], 'RabbitMQ' => $s['rabbitmq']] as $check => $value)
                        <dt class="text-muted">{{ $check }}</dt>
                        @if ($value === null)
                            <dd class="font-semibold text-subtle">unknown</dd>
                        @else
                            <dd @class(['flex items-center gap-[7px] font-semibold', 'text-fg' => $value === 'ok', 'text-neon-rose' => $value !== 'ok'])>
                                <span @class(['h-2 w-2 rounded-full', 'bg-success' => $value === 'ok', 'bg-neon-rose' => $value !== 'ok']) aria-hidden="true"></span>
                                {{ $value }}
                            </dd>
                        @endif
                    @endforeach

                    <dt class="text-muted">Answered in</dt>
                    @if ($s['ms'] === null)
                        <dd class="font-semibold text-subtle">no answer</dd>
                    @else
                        <dd class="font-semibold text-fg">{{ number_format($s['ms']) }} ms</dd>
                    @endif
                </dl>

                @if ($s['state'] !== 'up')
                    <p class="mt-3.5 rounded-[10px] bg-surface-2 px-3 py-2.5 text-sm text-muted">
                        @if ($s['state'] === 'down' && $s['failure'] === 'connection')
                            No connection. Start it with <code class="text-fg">composer run dev</code> in services/{{ $s['service'] }}.
                        @elseif ($s['state'] === 'down')
                            It answered with an error instead of its health. Its log is in services/{{ $s['service'] }}/storage/logs.
                        @elseif ($s['database'] === 'fail' && $s['rabbitmq'] === 'fail')
                            It answers, but can't reach its database or RabbitMQ: its pages show the unavailable notice and its events wait.
                        @elseif ($s['database'] === 'fail')
                            It answers, but can't reach its database, so its pages show the unavailable notice.
                        @else
                            It answers, but can't publish or receive events, so what other services build from them may be out of date.
                        @endif
                    </p>
                @endif
            </section>
        @endforeach
    </div>
</x-admin.layout>
