@props(['title', 'description' => null])

{{--
    The heading of an admin page. The page itself uses #[Layout('layouts.admin')], which draws the top bar and the
    sidebar (a new page: add its link to $links there).
--}}
<div class="space-y-6">
    <div>
        <h1 class="font-display text-[28px] leading-[1.05] font-bold text-fg md:text-[34px]">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1 text-[15px] text-muted">{{ $description }}</p>
        @endif
    </div>

    {{ $slot }}
</div>
