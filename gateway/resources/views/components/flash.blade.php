@php($toasts = [
    'success' => ['edge' => 'bg-success', 'icon' => 'text-success', 'timer' => 'animate-[toast-timer_4s_linear_forwards]', 'path' => 'm4.5 12.75 6 6 9-13.5'],
    'info' => ['edge' => 'bg-cerulean-light', 'icon' => 'text-cerulean-light', 'timer' => 'animate-[toast-timer_4s_linear_forwards]', 'path' => 'M11.25 11.25l.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M12 8.25h.008v.008H12V8.25Z'],
    'error' => ['edge' => 'bg-neon-rose', 'icon' => 'text-neon-rose', 'timer' => null, 'path' => 'M12 9v3.75m0 3.75h.008v.008H12v-.008Z'],
])

<div class="pointer-events-none fixed inset-x-4 top-20 z-50 flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:items-end">
    @foreach ($toasts as $type => $toast)
        @if (session()->has($type))
            <div x-data="{ show: false, paused: false }"
                 x-init="$nextTick(() => show = true)"
                 x-show="show" style="display: none"
                 x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-2 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
                 x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="translate-y-2 opacity-0"
                 @mouseenter="paused = true" @mouseleave="paused = false" @focusin="paused = true" @focusout="paused = false"
                 role="{{ $type === 'error' ? 'alert' : 'status' }}"
                 class="pointer-events-auto relative flex w-full max-w-sm items-start gap-3 overflow-hidden rounded-xl border border-line bg-surface-2 py-3 pr-1.5 pl-4 text-sm text-fg shadow-lg shadow-black/40">
                <span class="absolute inset-y-0 left-0 w-[3px] {{ $toast['edge'] }}" aria-hidden="true"></span>
                <svg class="mt-0.5 h-5 w-5 shrink-0 {{ $toast['icon'] }}" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $toast['path'] }}"/></svg>
                <p class="flex-1 self-center wrap-anywhere">{{ session($type) }}</p>
                <button type="button" @click="show = false" aria-label="Dismiss"
                        class="-my-2 inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-muted transition hover:bg-surface-1 hover:text-fg focus-visible:ring-2 focus-visible:ring-cerulean-light focus-visible:outline-none">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
                @if ($toast['timer'])
                    <span class="absolute inset-x-0 bottom-0 h-0.5 bg-line" aria-hidden="true">
                        <span class="toast-timer block h-full bg-subtle {{ $toast['timer'] }}"
                              :style="{ animationPlayState: paused ? 'paused' : 'running' }"
                              @animationend="show = false"></span>
                    </span>
                @endif
            </div>
        @endif
    @endforeach
</div>
