<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ config('app.name', 'MAGAS') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-surface min-h-screen" x-data="{ drawer: false }" @keydown.escape.window="drawer = false">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-[60] focus:rounded-control focus:bg-ink-900 focus:px-4 focus:py-2 focus:text-white">Skip to content</a>

    {{-- Desktop sidebar --}}
    <aside class="fixed inset-y-0 start-0 z-30 hidden w-64 border-e border-ink-200/70 bg-white/80 backdrop-blur-xl lg:block" aria-label="Sidebar">
        @include('layouts.sidebar')
    </aside>

    {{-- Phone: top bar + drawer --}}
    <header class="sticky top-0 z-30 flex items-center justify-between border-b border-ink-200/70 bg-white/80 px-4 py-3 backdrop-blur-xl lg:hidden">
        <a href="{{ url('/') }}" aria-label="MAGAS home"><x-application-logo class="h-8 w-auto" /></a>
        <button type="button" class="btn btn-ghost -me-2 !px-2.5" @click="drawer = true" :aria-expanded="drawer" aria-controls="drawer" aria-label="Open menu"><x-ui.icon name="menu" class="size-6" /></button>
    </header>
    <div x-show="drawer" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu">
        <div x-show="drawer" x-transition:enter="fade-enter" x-transition:enter-start="fade-hidden" x-transition:enter-end="opacity-100" class="absolute inset-0 bg-ink-950/50" @click="drawer = false"></div>
        <aside id="drawer" x-show="drawer" x-transition:enter="drawer-enter" x-transition:enter-start="drawer-hidden" x-transition:enter-end="drawer-shown" x-transition:leave="drawer-leave" x-transition:leave-start="drawer-shown" x-transition:leave-end="drawer-hidden"
               class="absolute inset-y-0 start-0 w-72 max-w-[85vw] bg-paper-raised shadow-stamp">
            <button type="button" class="btn btn-ghost absolute end-2 top-3 !px-2.5" @click="drawer = false" aria-label="Close menu"><x-ui.icon name="close" class="size-5" /></button>
            @include('layouts.sidebar')
        </aside>
    </div>

    <div class="lg:ps-64">
        @isset($header)
            <div class="border-b border-ink-200/70 bg-white/70 backdrop-blur-xl">
                <div class="page flex flex-wrap items-center justify-between gap-3 py-5">
                    <div class="font-display text-display-md text-ink-900">{{ $header }}</div>
                    @isset($actions)<div class="flex items-center gap-2">{{ $actions }}</div>@endisset
                </div>
            </div>
        @endisset
        <main id="main">{{ $slot }}</main>
    </div>
</body>
</html>
