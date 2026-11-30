{{-- Live updates come through Echo (NotificationCreated). Polling every 30 seconds is only the fallback while the WebSocket is not connected. --}}
<div class="relative"
     x-data="{
         timer: null,
         init() {
             this.timer = setInterval(() => {
                 if (! document.hidden && window.Echo?.connector?.pusher?.connection?.state !== 'connected') {
                     $wire.$refresh();
                 }
             }, 30000);
         },
         destroy() { clearInterval(this.timer); },
     }"
     x-on:click.outside="$wire.expanded && $wire.close()" x-on:keydown.escape.window="$wire.expanded && $wire.close()">
    <button type="button" wire:click="toggle" class="header-icon"
            aria-label="Notifications{{ $count ? " ({$count} unread)" : '' }}" aria-haspopup="true" aria-expanded="{{ $expanded ? 'true' : 'false' }}">
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8M10 20a2 2 0 0 0 4 0"/>
        </svg>

        @if ($count)
            <span class="absolute top-[11px] right-3 h-2 w-2 rounded-full bg-neon-rose ring-2 ring-jet" aria-hidden="true"></span>
        @endif
    </button>

    @if ($expanded)
        <div class="fixed inset-x-4 top-[4.5rem] z-50 overflow-hidden rounded-2xl border border-line bg-surface-2 shadow-xl shadow-black/40 sm:absolute sm:inset-x-auto sm:top-full sm:right-0 sm:mt-2 sm:w-96">
            <div class="flex items-center justify-between border-b border-line px-4 py-3">
                <p class="text-sm font-semibold text-fg">Notifications</p>
                @if ($count)
                    <button type="button" wire:click="markAllAsRead" wire:loading.attr="disabled" wire:target="markAllAsRead" class="text-xs font-medium text-cerulean-light hover:text-fg">Mark all as read</button>
                @endif
            </div>

            @if ($this->isUnavailable('notifications'))
                <p class="px-4 py-6 text-center text-sm text-muted">Notifications can't be loaded right now.</p>
            @elseif ($latest === [])
                <p class="px-4 py-6 text-center text-sm text-muted">No notifications yet.</p>
            @else
                <div class="divide-y divide-line">
                    @foreach ($latest as $notification)
                        @include('livewire.notifications.item', ['notification' => $notification, 'compact' => true])
                    @endforeach
                </div>
            @endif

            <a href="{{ route('notifications') }}" class="block border-t border-line px-4 py-3 text-center text-sm font-medium text-cerulean-light hover:bg-surface-1 hover:text-fg">
                See all notifications
            </a>
        </div>
    @endif
</div>
