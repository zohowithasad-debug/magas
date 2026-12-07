<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ in_array(app()->getLocale(), ['ar', 'ur']) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'MAGAS: B2B marketplace' }} | MAGAS</title>
    <meta name="description" content="{{ $description ?? 'Find businesses, buyers, partners and opportunities across India and the GCC.' }}">
    <meta name="theme-color" content="#465acd">
    @if (! empty($robots))<meta name="robots" content="{{ $robots }}">@endif
    <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
    <meta property="og:site_name" content="MAGAS">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="{{ $title ?? 'MAGAS: B2B marketplace' }} | MAGAS">
    <meta property="og:description" content="{{ $description ?? 'Find businesses, buyers, partners and opportunities across India and the GCC.' }}">
    <meta name="twitter:card" content="summary">
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col" x-data="{ consent: localStorage.getItem('magas-consent') }">
    <x-ui.splash />
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-ink-900 focus:px-4 focus:py-2 focus:text-white">Skip to content</a>

    {{-- Contact bar --}}
    @php $contact = config('content.contact'); @endphp
    <div class="bg-ink-900 text-ink-100">
        <div class="page flex flex-wrap items-center justify-between gap-x-6 gap-y-2 py-2 text-xs sm:text-sm">
            <div class="flex flex-wrap items-center gap-x-5 gap-y-1">
                @foreach ($contact['phones'] as [$label, $tel])
                    <a href="tel:{{ $tel }}" class="hidden items-center gap-1.5 hover:text-white sm:flex"><x-ui.icon name="phone" class="size-4" />{{ $label }}</a>
                @endforeach
                <a href="mailto:{{ $contact['email'] }}" class="flex items-center gap-1.5 hover:text-white"><x-ui.icon name="mail" class="size-4" />{{ $contact['email'] }}</a>
            </div>
            <div class="flex items-center gap-4">
                <a href="{{ route('service-request.create') }}" class="rounded-control bg-white px-2.5 py-1 text-xs font-semibold text-ink-900 hover:bg-ink-100">Request a service</a>
                <ul class="hidden items-center gap-3 sm:flex" aria-label="MAGAS on social media">
                    @foreach (config('content.social') as [$label, $icon, $href])
                        <li><a href="{{ $href }}" target="_blank" rel="noopener" aria-label="{{ $label }}" class="hover:text-white"><x-ui.icon :name="$icon" class="size-[18px]" /></a></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <header class="sticky top-0 z-40 border-b border-ink-200/70 bg-paper-raised/75 backdrop-blur-xl backdrop-saturate-150" x-data="{ open: false, search: false }" @keydown.escape="search = false">
        <div class="page flex items-center justify-between gap-6 py-3">
            <a href="{{ url('/') }}" aria-label="MAGAS home"><x-application-logo class="h-12 w-auto" /></a>

            <nav class="hidden items-center gap-0.5 lg:flex" aria-label="Main">
                @foreach (config('magas.menu') as $group)
                    @if (isset($group['href']))
                        <a href="{{ url($group['href']) }}" class="rounded-control px-3 py-2 text-[0.8125rem] font-semibold uppercase tracking-wide text-ink-700 hover:bg-ink-100">{{ $group['label'] }}</a>
                    @else
                        <div class="relative" x-data="{ o: false }" @keydown.escape="o = false" @click.outside="o = false">
                            <button type="button" class="flex items-center gap-1 rounded-control px-3 py-2 text-[0.8125rem] font-semibold uppercase tracking-wide text-ink-700 hover:bg-ink-100" @click="o = !o" :aria-expanded="o">
                                {{ $group['label'] }}<x-ui.icon name="chevron-down" class="size-4" />
                            </button>
                            <div x-show="o" x-cloak x-transition:enter="menu-enter" x-transition:enter-start="menu-hidden" x-transition:enter-end="menu-shown" x-transition:leave="menu-leave" x-transition:leave-start="menu-shown" x-transition:leave-end="menu-hidden" class="absolute start-0 top-full z-30 mt-1 w-60 origin-top-left rounded-panel border border-ink-200 bg-paper-raised p-1.5 shadow-stamp">
                                @foreach ($group['items'] as $item)
                                    <a href="{{ url($item[1]) }}" class="flex items-center justify-between rounded-control px-3 py-2 text-[0.8125rem] font-medium uppercase tracking-wide text-ink-800 hover:bg-ink-100">
                                        {{ $item[0] }}@if (isset($item[2]))<x-ui.badge tone="verified">{{ $item[2] }}</x-ui.badge>@endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </nav>

            <div class="flex items-center gap-1.5">
                <button type="button" class="btn btn-ghost !px-2.5" @click="search = !search; $nextTick(() => search && $refs.q.focus())" :aria-expanded="search" aria-label="Search"><x-ui.icon name="search" /></button>
                <x-ui.button size="sm" :href="url('advertising-products')" class="hidden sm:inline-flex">Advertise</x-ui.button>
                <div class="relative hidden lg:block" x-data="{ o: false }" @click.outside="o = false" @keydown.escape="o = false">
                    @auth
                        <x-ui.button variant="secondary" size="sm" :href="route('dashboard')">Dashboard</x-ui.button>
                    @else
                        <button type="button" class="btn btn-ghost btn-sm" @click="o = !o" :aria-expanded="o">Log in<x-ui.icon name="chevron-down" class="size-4" /></button>
                        <div x-show="o" x-cloak x-transition:enter="menu-enter" x-transition:enter-start="menu-hidden" x-transition:enter-end="menu-shown" x-transition:leave="menu-leave" x-transition:leave-start="menu-shown" x-transition:leave-end="menu-hidden" class="absolute end-0 top-full z-30 mt-1 w-44 origin-top-right rounded-panel border border-ink-200 bg-paper-raised p-1.5 shadow-stamp">
                            <a href="{{ route('login') }}" class="block rounded-control px-3 py-2 text-sm hover:bg-ink-100">Log in</a>
                            <a href="{{ route('register') }}" class="block rounded-control px-3 py-2 text-sm hover:bg-ink-100">Sign up free</a>
                        </div>
                    @endauth
                </div>
                <button type="button" class="btn btn-ghost -me-2 lg:hidden" @click="open = !open" :aria-expanded="open" aria-controls="mobile-nav" aria-label="Menu">
                    <svg class="size-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
            </div>
        </div>

        <form x-show="search" x-cloak x-transition:enter="menu-enter" x-transition:enter-start="sheet-hidden" x-transition:enter-end="menu-shown" action="{{ url('classifieds-general') }}" role="search" class="border-t border-ink-200 bg-paper-raised">
            <div class="page flex gap-2 py-3">
                <label for="site-search" class="sr-only">Search MAGAS</label>
                <input id="site-search" x-ref="q" name="q" class="field" placeholder="Search listings, services and classifieds">
                <x-ui.button type="submit">Search</x-ui.button>
            </div>
        </form>

        <nav id="mobile-nav" x-show="open" x-cloak x-transition:enter="menu-enter" x-transition:enter-start="sheet-hidden" x-transition:enter-end="menu-shown" x-transition:leave="menu-leave" x-transition:leave-start="menu-shown" x-transition:leave-end="sheet-hidden" class="max-h-[70vh] overflow-y-auto border-t border-ink-200 px-4 py-3 lg:hidden" aria-label="Mobile">
            @foreach (config('magas.menu') as $group)
                @if (isset($group['href']))
                    <a href="{{ url($group['href']) }}" class="block rounded-control px-3 py-2.5 text-sm font-semibold uppercase tracking-wide text-ink-900 hover:bg-ink-100">{{ $group['label'] }}</a>
                @else
                    <details class="group">
                        <summary class="flex cursor-pointer list-none items-center justify-between rounded-control px-3 py-2.5 text-sm font-semibold uppercase tracking-wide text-ink-900 hover:bg-ink-100">{{ $group['label'] }}
                            <x-ui.icon name="chevron-down" class="size-4 transition-transform duration-200 ease-out-strong group-open:rotate-180" />
                        </summary>
                        @foreach ($group['items'] as $item)
                            <a href="{{ url($item[1]) }}" class="block rounded-control py-2 ps-6 pe-3 text-sm uppercase tracking-wide text-ink-700 hover:bg-ink-100">{{ $item[0] }}@if (isset($item[2])) <span class="text-verified">({{ $item[2] }})</span>@endif</a>
                        @endforeach
                    </details>
                @endif
            @endforeach
            <div class="mt-3 grid grid-cols-2 gap-2">
                <x-ui.button :href="url('advertising-products')">Advertise</x-ui.button>
                @auth
                    <x-ui.button variant="secondary" :href="route('dashboard')">Dashboard</x-ui.button>
                @else
                    <x-ui.button variant="secondary" :href="route('login')">Log in</x-ui.button>
                @endauth
            </div>
        </nav>
    </header>

    <main id="main" data-auto-reveal class="page w-full flex-1 py-8 sm:py-10">
        {{ $slot }}
    </main>

    {{-- On phones the link columns fold away, so the footer is one screen instead of four. --}}
    <footer class="band-dark border-t border-ink-700 text-ink-200">
        @php $footer = config('content.footer'); @endphp
        <div class="page grid py-10 md:grid-cols-5 md:gap-10 md:py-12">
            <div class="text-center md:col-span-2 md:text-start">
                <a href="{{ url('/') }}" aria-label="MAGAS home" class="inline-block"><x-application-logo variant="white" class="h-14 w-auto" /></a>
                <p class="mx-auto mt-3 max-w-sm text-sm leading-6 text-ink-300 max-md:line-clamp-3 md:mx-0">{{ $footer['blurb'] }}</p>
                <a href="{{ url('about-us') }}" class="mt-1 inline-block py-1 text-sm text-white underline">Learn more</a>
                <ul class="mt-4 flex items-center justify-center gap-3 md:justify-start" aria-label="MAGAS on social media">
                    @foreach (config('content.social') as [$label, $icon, $href])
                        <li><a href="{{ $href }}" target="_blank" rel="noopener" aria-label="{{ $label }}" class="flex size-11 items-center justify-center rounded-full bg-white/10 text-ink-200 transition-colors duration-150 hover:bg-white/20 hover:text-white md:size-9"><x-ui.icon :name="$icon" /></a></li>
                    @endforeach
                </ul>
            </div>
            @foreach ($footer['columns'] as [$heading, $links])
                <nav aria-label="{{ $heading }}" class="border-t border-white/10 text-sm first-of-type:max-md:mt-8 md:border-0" x-data="{ open: false }">
                    <button type="button" class="flex min-h-14 w-full items-center justify-between gap-3 text-start font-semibold text-white md:hidden" @click="open = ! open" :aria-expanded="open">
                        {{ $heading }}
                        <span class="transition-transform duration-200 ease-out-strong" :class="open && 'rotate-180'"><x-ui.icon name="chevron-down" class="size-5" /></span>
                    </button>
                    <p class="hidden font-semibold text-white md:block">{{ $heading }}</p>
                    <ul class="max-md:hidden max-md:pb-3 md:mt-3 md:space-y-2" :class="open && '!block'">
                        @foreach ($links as [$label, $path])<li><a class="block py-2.5 hover:text-white md:py-0" href="{{ url($path) }}">{{ $label }}</a></li>@endforeach
                    </ul>
                </nav>
            @endforeach
        </div>
        <div class="border-t border-ink-700">
            {{-- Extra space at the bottom on phones keeps the WhatsApp button off the links. --}}
            <div class="page flex flex-col-reverse items-center gap-3 pb-24 pt-5 text-center text-xs text-ink-400 md:flex-row md:justify-between md:pb-5 md:text-start">
                <p>&copy; 2010 - {{ date('Y') }} MAGAS International. All rights reserved.</p>
                <ul class="grid w-full grid-cols-2 gap-x-4 md:flex md:w-auto md:flex-wrap md:gap-x-5 md:gap-y-1">@foreach ($footer['links'] as [$label, $path])<li><a class="block py-2.5 hover:text-white md:py-0" href="{{ url($path) }}">{{ $label }}</a></li>@endforeach</ul>
            </div>
        </div>
    </footer>

    {{-- WhatsApp --}}
    <a href="https://api.whatsapp.com/send?phone={{ $contact['whatsapp'] }}&text={{ urlencode('I got your reference from your website Magas.Services and I have an enquiry.') }}" target="_blank" rel="noopener"
       aria-label="Chat with MAGAS on WhatsApp" class="fixed bottom-4 start-4 z-40 flex size-12 items-center justify-center rounded-full bg-verified text-white shadow-stamp transition-transform duration-150 ease-out-strong active:scale-95">
        <x-ui.icon name="whatsapp" class="size-6" />
    </a>

    {{-- Cookie consent: remembered in this browser only. Nothing non-essential loads before "Allow". --}}
    <div x-show="! consent" x-cloak x-transition:enter="menu-enter" x-transition:enter-start="sheet-hidden" x-transition:enter-end="menu-shown" role="region" aria-label="Cookie consent"
         class="fixed inset-x-3 bottom-3 z-50 mx-auto flex max-w-3xl flex-wrap items-center justify-between gap-3 rounded-panel border border-white/70 bg-white/80 p-4 shadow-stamp backdrop-blur-xl sm:ps-20">
        <p class="max-w-prose text-sm text-ink-800">We use cookies to improve your experience. Allow them, or reject the optional ones.</p>
        <div class="flex gap-2">
            <button type="button" class="btn btn-secondary btn-sm" @click="localStorage.setItem('magas-consent', 'rejected'); consent = 'rejected'">Reject</button>
            <button type="button" class="btn btn-primary btn-sm" @click="localStorage.setItem('magas-consent', 'allowed'); consent = 'allowed'">Allow</button>
        </div>
    </div>

    <x-ui.inquiry-modal />
</body>
</html>
