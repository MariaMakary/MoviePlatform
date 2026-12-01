@props(['title', 'description' => null])

<div class="space-y-6">
    <div>
        <h1 class="font-display text-[28px] leading-[1.05] font-bold text-fg md:text-[34px]">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1 text-[15px] text-muted">{{ $description }}</p>
        @endif
    </div>

    {{ $slot }}
</div>
