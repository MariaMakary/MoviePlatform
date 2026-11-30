<div class="relative inline-flex flex-col items-start gap-1" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
    @if (! $loggedIn)
        <button type="button" wire:click="logIn" wire:loading.attr="disabled" wire:target="logIn"
                class="inline-flex items-center gap-2 rounded-lg bg-surface-1 px-3 py-2 text-sm font-semibold text-fg ring-1 ring-line transition hover:bg-surface-2 focus-visible:ring-2 focus-visible:ring-cerulean focus-visible:outline-none">
            <x-icons.plus class="h-4 w-4" />
            Log in to add to a list
        </button>
    @elseif ($this->isUnavailable('lists'))
        <x-service-unavailable :service="$unavailable['lists']" :retry="true" compact />
    @else
        <button type="button" x-on:click="open = ! open" :aria-expanded="open.toString()" aria-haspopup="true" aria-controls="add-to-list-menu"
                @if ($iconOnly) title="Add to list" @endif
                @class(['inline-flex items-center gap-2 rounded-lg text-sm font-semibold text-fg ring-1 ring-line transition focus-visible:ring-2 focus-visible:ring-cerulean focus-visible:outline-none',
                        'h-12 w-12 justify-center bg-surface-2 hover:bg-surface-1' => $iconOnly,
                        'bg-surface-1 px-3 py-2 hover:bg-surface-2' => ! $iconOnly])>
            <x-icons.plus @class(['h-5 w-5' => $iconOnly, 'h-4 w-4' => ! $iconOnly]) />
            <span @class(['sr-only' => $iconOnly])>Add to list</span>
        </button>

        <div id="add-to-list-menu" x-show="open" x-cloak x-transition.opacity
             class="fixed inset-x-4 bottom-4 z-30 overflow-hidden rounded-xl border border-line bg-jet shadow-2xl sm:absolute sm:inset-x-auto sm:top-full sm:bottom-auto sm:left-0 sm:mt-2 sm:w-72">
            @if ($lists === [])
                <p class="px-4 py-3 text-sm text-muted">You have no lists yet.</p>
            @else
                <ul class="max-h-72 overflow-y-auto py-1">
                    @foreach ($lists as $list)
                        <li wire:key="add-to-list-{{ $list['id'] }}">
                            <button type="button" role="menuitemcheckbox" aria-checked="{{ $list['contains_movie'] ? 'true' : 'false' }}"
                                    wire:click="toggle('{{ $list['id'] }}', {{ $list['contains_movie'] ? 'true' : 'false' }})"
                                    wire:loading.attr="disabled" wire:target="toggle"
                                    class="flex w-full items-center gap-3 px-4 py-2 text-left text-sm text-fg transition hover:bg-surface-2 disabled:opacity-50">
                                <span @class(['flex h-5 w-5 shrink-0 items-center justify-center rounded border',
                                              'border-cerulean bg-cerulean text-white' => $list['contains_movie'],
                                              'border-line-strong' => ! $list['contains_movie']]) aria-hidden="true">
                                    @if ($list['contains_movie'])
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                    @endif
                                </span>
                                <span class="min-w-0 flex-1 truncate">{{ $list['title'] }}</span>
                                @unless ($list['is_public'])
                                    <span class="text-xs text-subtle">Private</span>
                                @endunless
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
            <a href="{{ route('lists.create') }}" class="flex items-center gap-2 border-t border-line px-4 py-3 text-sm font-semibold text-cerulean-light hover:bg-surface-2">
                <x-icons.plus class="h-4 w-4" />
                New list
            </a>
        </div>
    @endif

    @if ($error)
        <p role="alert" class="text-xs text-neon-rose">{{ $error }}</p>
    @endif
</div>
