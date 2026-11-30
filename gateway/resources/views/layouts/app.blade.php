<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
@include('layouts.partials.head')
<body @class(['flex min-h-full flex-col bg-jet font-sans text-fg antialiased', 'max-md:pb-[calc(4.25rem+env(safe-area-inset-bottom))]' => ! ($hideTabBar ?? false)])>
    <x-skip-link />

    @include('layouts.partials.navigation')

    <main id="main" tabindex="-1" @class(['flex-1 focus:outline-none', 'w-full pb-6' => $overlayHeader ?? false, 'page-container py-6' => ! ($overlayHeader ?? false)])>
        <x-flash />

        {{ $slot ?? '' }}
        @yield('content')
    </main>

    @include('layouts.partials.footer')

    @livewireScripts
</body>
</html>
