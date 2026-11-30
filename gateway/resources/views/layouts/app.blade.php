<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/brand/kaia-favicon.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700|saira-semi-condensed:600,700" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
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
