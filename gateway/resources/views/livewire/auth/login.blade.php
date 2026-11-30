<div class="mx-auto max-w-md space-y-6 py-6">
    <header class="text-center">
        <h1 class="text-2xl font-bold text-fg">Log in</h1>
        <p class="mt-1 text-sm text-muted">Welcome back. Pick up where you left off.</p>
    </header>

    @if ($this->isUnavailable('identity'))
        <x-service-unavailable :service="$unavailable['identity']" />
    @endif

    <form wire:submit="login" class="space-y-4 rounded-2xl border border-line bg-surface-1 p-6 shadow-2xl shadow-cerulean/30">
        @error('form')
            <p role="alert" class="rounded-lg border border-neon-rose/40 bg-neon-rose/10 px-3 py-2 text-sm text-pink-100">{{ $message }}</p>
        @enderror

        <x-input label="Email" name="email" type="email" wire:model="email" autocomplete="email" required autofocus />
        <x-input label="Password" name="password" type="password" wire:model="password" autocomplete="current-password" required />
        <p class="-mt-2 text-right text-sm">
            <a href="{{ route('password.request') }}" class="text-muted hover:text-fg hover:underline">Forgot password?</a>
        </p>

        <x-button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="login">Log in</x-button>
    </form>

    @include('livewire.auth.partials.social-buttons')

    <p class="text-center text-sm text-muted">
        New here? <a href="{{ route('register') }}" class="font-semibold text-neon-rose hover:underline">Create an account</a>
    </p>
</div>
