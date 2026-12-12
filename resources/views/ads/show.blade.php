@php
    $page = config('content.listing_pages.'.$ad->type);
    $sectionPath = ['sme' => 'sme', 'classified' => 'classifieds-general', 'job' => 'classifieds-jobs', 'pro_standard' => 'pro-standard', 'pro_premium' => 'pro-premium'][$ad->type] ?? 'classifieds-general';
    $place = collect([$ad->city?->name, $ad->state?->name, $ad->country->name])->filter()->unique()->implode(', ');
@endphp
<x-public-layout :title="$ad->title" :description="\Illuminate\Support\Str::limit($ad->description, 150)">
    <x-ui.breadcrumb :items="[['Home', url('/')], [$ad->typeLabel().'s', url($sectionPath)], [$ad->title, null]]" />

    <div class="grid gap-8 lg:grid-cols-3">
        <div class="lg:col-span-2">
            {{-- Profile header --}}
            <header class="panel overflow-hidden !p-0">
                @php
                    $initials = collect(preg_split('/[\s,&]+/', trim($ad->title)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                    $tone = 'opp-tone-'.(crc32($ad->title) % 4);
                    $isPro = in_array($ad->type, ['pro_standard', 'pro_premium']);
                    $imageUrl = $ad->imageUrl();
                @endphp
                <div class="relative">
                    <div class="opp-cover {{ $tone }} !h-28 sm:!h-36">
                        @if ($imageUrl && ! $isPro)<img src="{{ $imageUrl }}" alt="" decoding="async" class="absolute inset-0 z-0 size-full object-cover">@endif
                        <div class="relative z-10 flex items-start justify-between gap-2 p-4">
                            <x-ui.badge class="!bg-white/15 !text-white !ring-white/25 backdrop-blur-md">{{ $ad->typeLabel() }}</x-ui.badge>
                            @if ($ad->is_featured)<span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-brand-700 shadow-sm">Featured</span>@endif
                        </div>
                    </div>
                    <span aria-hidden="true" class="opp-mark absolute bottom-0 start-6 z-20 flex size-16 translate-y-1/2 items-center justify-center overflow-hidden rounded-panel border border-white/60 bg-white font-display text-2xl font-bold text-ink-900 shadow-[0_16px_30px_-14px_rgb(22_29_69/0.65)]">@if ($imageUrl && $isPro)<img src="{{ $imageUrl }}" alt="" decoding="async" class="size-full object-cover">@else{{ $initials }}@endif</span>
                </div>
                <div class="flex flex-wrap items-start gap-5 px-6 pb-6 pt-12">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap gap-2">
                            @if ($ad->industry)<x-ui.badge>{{ $ad->industry->name }}</x-ui.badge>@endif
                            @if ($ad->category)<x-ui.badge>{{ $ad->category->name }}</x-ui.badge>@endif
                        </div>
                        <h1 class="mt-2 text-display-lg">{{ $ad->title }}</h1>
                        <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-600">
                            <span class="flex items-center gap-1"><x-ui.icon name="pin" class="size-4" />{{ $place }}</span>
                            <span class="flex items-center gap-1"><x-ui.icon name="eye" class="size-4" />{{ number_format($ad->views) }} views</span>
                            <span>Reference: MAGAS-{{ $ad->id }}</span>
                        </p>
                        @if ($ad->isRateable())
                            <div id="rating" class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2">
                                <x-ui.stars :ad="$ad" size="size-5" />
                                @guest
                                    <a href="{{ route('login') }}" class="text-sm font-semibold text-brand-700 underline">Log in to rate</a>
                                @else
                                    @if ($ad->user_id !== auth()->id())
                                        <form method="post" action="{{ route('ads.rate', $ad) }}" x-data="{ value: {{ (int) $myRating }}, hover: 0 }" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            <fieldset class="flex items-center gap-0.5">
                                                <legend class="sr-only">Your rating</legend>
                                                @foreach (range(1, 5) as $i)
                                                    <label class="cursor-pointer rounded focus-within:outline focus-within:outline-2 focus-within:outline-brand-500" @mouseenter="hover = {{ $i }}" @mouseleave="hover = 0">
                                                        <input type="radio" name="stars" value="{{ $i }}" class="sr-only" x-model.number="value" @checked($myRating === $i) required>
                                                        <span class="sr-only">{{ $i }} {{ $i === 1 ? 'star' : 'stars' }}</span>
                                                        <svg viewBox="0 0 24 24" stroke="currentColor" stroke-width="1" stroke-linejoin="round" aria-hidden="true" class="size-6 transition-colors duration-100 {{ $myRating >= $i ? 'fill-amber-400 text-amber-400' : 'fill-ink-100 text-ink-300' }}" :class="(hover || value) >= {{ $i }} ? 'fill-amber-400 text-amber-400' : 'fill-ink-100 text-ink-300'"><path d="M12 2.8l2.8 5.9 6.4.9-4.7 4.5 1.2 6.4L12 17.5l-5.7 3 1.2-6.4L2.8 9.6l6.4-.9z"/></svg>
                                                    </label>
                                                @endforeach
                                            </fieldset>
                                            <button type="submit" class="btn btn-secondary btn-sm">{{ $myRating ? 'Update my rating' : 'Rate this listing' }}</button>
                                        </form>
                                    @endif
                                @endguest
                                @if (session('rating_status'))<p class="text-sm font-medium text-verified" role="status">{{ session('rating_status') }}</p>@endif
                                @error('stars')<p class="field-message" role="alert">{{ $message }}</p>@enderror
                            </div>
                        @endif
                    </div>
                    <div class="flex gap-2" x-data="{ copied: false }">
                    <form method="post" action="{{ route('ads.favorite', $ad) }}">@csrf
                        <button class="btn btn-secondary btn-sm" aria-pressed="{{ $isFavorite ? 'true' : 'false' }}"><span class="{{ $isFavorite ? 'text-brand-600' : '' }}" aria-hidden="true">{{ $isFavorite ? '♥' : '♡' }}</span> {{ $isFavorite ? 'Saved' : 'Favorite' }}</button>
                    </form>
                    <button type="button" class="btn btn-secondary btn-sm" @click="navigator.share ? navigator.share({ title: @js($ad->title), url: location.href }) : (navigator.clipboard.writeText(location.href), copied = true, setTimeout(() => copied = false, 1800))"><span x-text="copied ? 'Link copied' : 'Share'">Share</span></button>
                </div>
            
                </div>
            </header>

            <section class="panel mt-6 p-6">
                <h2 class="text-display-sm">About</h2>
                <div class="mt-3 max-w-prose whitespace-pre-line leading-7 text-ink-800">{{ $ad->description }}</div>
            </section>

            @if ($ad->canPost())
                <section id="updates" class="panel mt-6 scroll-mt-24 p-6" x-data="{ tab: 'all' }">
                    <h2 class="text-center text-display-sm">Service Media Activity</h2>
                    <div class="mt-4 flex flex-wrap justify-center gap-2" role="tablist" aria-label="Kind of post">
                        @foreach (['all' => 'All', 'image' => 'Images', 'video' => 'Videos', 'article' => 'Articles'] as $key => $label)
                            <button type="button" role="tab" @click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'" class="tab">{{ $label }}</button>
                        @endforeach
                    </div>

                    @if ($posts->isEmpty())
                        <p class="mt-8 text-center text-sm text-ink-600">No posts yet.</p>
                    @else
                        <ul class="mt-5 grid gap-4 sm:grid-cols-2">
                            @foreach ($posts as $post)
                                <li x-show="tab === 'all' || tab === '{{ $post->type }}'" x-data="{ open: false }" class="min-w-0 overflow-hidden rounded-panel border border-ink-200 {{ $post->type === 'article' ? 'sm:col-span-2' : '' }}">
                                    @if ($post->type === 'article')
                                        <div class="p-4 text-sm">
                                            <p class="text-[0.65rem] font-semibold uppercase tracking-wider text-ink-500">{{ $post->typeLabel() }}</p>
                                            <h3 class="mt-1 break-words font-display text-base font-semibold text-ink-900">{{ $post->headline() }}</h3>
                                            <div class="mt-2 whitespace-pre-line break-words leading-6 text-ink-800" :class="open || 'line-clamp-4'">{{ $post->body }}</div>
                                            @if (mb_strlen((string) $post->body) > 220)<button type="button" class="mt-2 font-semibold text-brand-700 underline" @click="open = ! open" x-text="open ? 'Show less' : 'Read more'">Read more</button>@endif
                                            <p class="mt-2 text-xs text-ink-500">{{ $post->published_at->diffForHumans() }}</p>
                                        </div>
                                    @else
                                        <button type="button" @click="$dispatch('open-reel', @js(route('reels.show', $post)))" class="group block w-full text-start">
                                            <span class="relative block aspect-square bg-ink-900">
                                                @if ($post->coverUrl())<img src="{{ $post->coverUrl() }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover transition-transform duration-200 ease-out-strong group-hover:scale-[1.02]">@endif
                                                @if ($post->hasVideo())<span class="absolute inset-0 m-auto flex size-12 items-center justify-center rounded-full bg-black/60 text-white"><x-ui.icon name="play" class="size-5" /><span class="sr-only">Play video</span></span>@endif
                                            </span>
                                            <span class="block p-3 text-sm">
                                                <span class="block text-[0.65rem] font-semibold uppercase tracking-wider text-ink-500">{{ $post->typeLabel() }}</span>
                                                <span class="block break-words font-medium text-ink-900">{{ $post->headline() }}</span>
                                                <span class="mt-1 block text-xs text-ink-500">{{ $post->published_at->diffForHumans() }}</span>
                                            </span>
                                        </button>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        <p x-show="tab !== 'all' && ! $root.querySelector('li:not([style*=\'display: none\'])')" class="mt-8 text-center text-sm text-ink-600">Nothing here yet.</p>
                    @endif
                </section>
                @if ($posts->isNotEmpty())<x-ui.reel-viewer />@endif
            @endif

            <div class="mt-6 flex items-center justify-between gap-3">
                @if ($previous)<x-ui.button variant="secondary" size="sm" :href="$previous->url()"><x-ui.icon name="chevron-left" class="size-4" />Back</x-ui.button>@else<span></span>@endif
                @if ($next)<x-ui.button variant="secondary" size="sm" :href="$next->url()">Next<x-ui.icon name="chevron-right" class="size-4" /></x-ui.button>@endif
            </div>
        </div>

        <aside class="space-y-6 lg:sticky lg:top-24 lg:self-start">
            <x-ui.card>
                <h2 class="text-display-sm">Get in touch</h2>
                @auth
                    <dl class="mt-3 space-y-2 text-sm">
                        @if ($ad->contact_email)<div><dt class="text-ink-500">Email</dt><dd><a class="text-brand-700 underline" href="mailto:{{ $ad->contact_email }}">{{ $ad->contact_email }}</a></dd></div>@endif
                        @if ($ad->contact_phone)<div><dt class="text-ink-500">Phone</dt><dd>{{ $ad->contact_phone }}</dd></div>@endif
                        @if ($ad->website)<div><dt class="text-ink-500">Website</dt><dd><a class="text-brand-700 underline" href="{{ $ad->website }}" rel="nofollow noopener" target="_blank">{{ $ad->website }}</a></dd></div>@endif
                        @unless ($ad->contact_email || $ad->contact_phone || $ad->website)<p class="text-ink-500">No contact details were given.</p>@endunless
                    </dl>
                @else
                    <p class="mt-3 text-sm text-ink-600">Log in to view the company details.</p>
                    <x-ui.button :href="route('login')" class="mt-4 w-full"><x-ui.icon name="user" class="size-4" />Log in to view details</x-ui.button>
                    <p class="mt-2 text-center text-xs text-ink-500">No account? <a class="underline" href="{{ route('register') }}">Sign up free</a></p>
                @endauth
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-display-sm">Quick enquiry</h2>
                <div class="mt-4"><x-flash /><x-lead-form :action="url('enquiry-store')" type="ad" :id="$ad->id" button="Send enquiry" /></div>
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-display-sm">Location</h2>
                <p class="mt-2 flex items-center gap-1.5 text-sm text-ink-700"><x-ui.icon name="pin" class="size-4" />{{ $place }}</p>
            </x-ui.card>

            <details class="panel p-4 text-sm" x-data>
                <summary class="cursor-pointer font-medium text-ink-700">Report this listing</summary>
                <form method="post" action="{{ url('enquiry-store') }}" class="mt-3 space-y-3">@csrf
                    <input type="hidden" name="type" value="ad"><input type="hidden" name="id" value="{{ $ad->id }}"><input type="hidden" name="source" value="report">
                    <x-ui.field name="name" label="Your name" :required="true" />
                    <x-ui.field name="email" label="Email" type="email" :required="true" />
                    <x-ui.field name="message" label="What is wrong with this listing?" type="textarea" :required="true" rows="3" />
                    <x-ui.button type="submit" variant="secondary" class="w-full">Send report</x-ui.button>
                </form>
            </details>
        </aside>
    </div>

    @if ($similar->isNotEmpty())
        <section class="mt-14">
            <h2 class="text-display-md">Similar ads</h2>
            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach ($similar as $s)<x-ui.listing-card :ad="$s" />@endforeach</div>
        </section>
    @endif
</x-public-layout>
