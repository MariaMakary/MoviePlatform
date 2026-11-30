<div class="space-y-3">
    <div class="flex items-center gap-3 text-xs text-muted" aria-hidden="true">
        <span class="h-px flex-1 bg-line"></span>
        or
        <span class="h-px flex-1 bg-line"></span>
    </div>

    @foreach (\App\Enums\SocialProvider::cases() as $provider)
        <x-button variant="ghost" size="lg" :href="route('auth.social', $provider->value)" class="w-full">
            <x-dynamic-component :component="'icons.'.$provider->value" class="h-5 w-5 shrink-0" />
            Continue with {{ $provider->label() }}
        </x-button>
    @endforeach
</div>
