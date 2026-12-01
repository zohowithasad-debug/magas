<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'MAGAS') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <div class="hero-surface grid min-h-screen lg:grid-cols-2">
        {{-- Brand side: only on wide screens, so phones go straight to the form --}}
        <aside class="band-dark hidden flex-col justify-between p-12 text-white lg:flex">
            <a href="{{ url('/') }}" aria-label="MAGAS home"><x-application-logo variant="white" class="h-14 w-auto" /></a>
            <div>
                <h2 class="font-display text-display-lg !text-white">World's first online business ecosystem</h2>
                <ul class="mt-8 space-y-4 text-ink-100">
                    @foreach ([['clipboard', 'Post and manage your listings'], ['inbox', 'Receive and answer enquiries in one inbox'], ['heart', 'Save the listings you want to come back to']] as [$icon, $line])
                        <li class="flex items-center gap-3"><span class="flex size-10 shrink-0 items-center justify-center rounded-panel border border-white/20 bg-white/10 backdrop-blur"><x-ui.icon :name="$icon" class="size-5" /></span>{{ $line }}</li>
                    @endforeach
                </ul>
            </div>
            <p class="text-sm text-ink-300">India and the GCC</p>
        </aside>
        <div class="flex flex-col items-center justify-center px-4 py-10">
            <a href="{{ url('/') }}" aria-label="MAGAS home" class="lg:hidden"><x-application-logo class="h-16 w-auto" /></a>
            <div class="search-card mt-6 w-full !p-6 sm:max-w-md sm:!p-8 lg:mt-0">{{ $slot }}</div>
            <a href="{{ url('/') }}" class="mt-6 text-sm text-ink-600 hover:underline">Back to the site</a>
        </div>
    </div>
</body>
</html>
