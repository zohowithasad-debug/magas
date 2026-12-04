@props(['groups' => [], 'catalogue' => [], 'details' => [], 'mode' => 'tabs', 'active' => null])
@php
    $source = $mode === 'tabs' ? $catalogue : $groups;
    $names = array_keys($source);
    $active = $active ?? $names[0];
    $slugOf = fn ($item) => \Illuminate\Support\Str::slug($item);
    $page = fn ($item) => in_array($slugOf($item), config('magas.services'), true) ? url($slugOf($item)) : ($slugOf($item) === 'solutions' ? url('solutions') : null);
    $icons = ['Advisory' => 'briefcase', 'Corporate services' => 'store', 'Capital' => 'card', 'Technology' => 'cpu'];
    // A service that has its own page on the site links to it; the rest go straight to the inquiry form.
    $landing = collect($groups)->map(fn ($items) => collect($items)->mapWithKeys(fn ($item) => [$item => $page($item)])->all())->all();
    // Every service the page can show, keyed by name, plus the first service of each category (picked when its tab opens).
    $entries = [];
    $firsts = [];
    foreach ($catalogue as $category => $subgroups) {
        foreach ($subgroups as $heading => $items) {
            foreach ($items as $item) {
                $entries[$item] = ['name' => $item, 'group' => $heading, 'category' => $category, 'url' => $page($item), 'intro' => $details[$item]['intro'] ?? null, 'includes' => $details[$item]['includes'] ?? []];
                $firsts[$category] ??= $item;
            }
        }
    }
    $chip = 'rounded-full border px-3.5 py-1.5 text-sm font-medium transition-colors duration-150';
@endphp
{{-- Pick a service and an "Inquire now" button appears; it opens the Business inquiry form on this same page. --}}
<div x-data="{ tab: @js($active), selected: @js($mode === 'tabs' ? ($entries[$firsts[$active] ?? ''] ?? null) : null), entries: @js($entries), firsts: @js($firsts),
     pick(name, scroll = false) { this.selected = this.entries[name]; if (scroll && window.innerWidth < 1024) { this.$nextTick(() => document.getElementById('service-detail').scrollIntoView({ behavior: 'smooth', block: 'nearest' })); } } }">
    @if ($mode === 'tabs')
        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Service categories">
            @foreach ($names as $g)
                @php $count = collect($catalogue[$g])->flatten()->count(); @endphp
                <button type="button" role="tab" @click="tab = @js($g); pick(firsts[@js($g)])" :aria-selected="tab === @js($g)" class="tab inline-flex items-center gap-2"><x-ui.icon :name="$icons[$g] ?? 'briefcase'" class="size-4" />{{ $g }}<span class="rounded-full bg-black/10 px-1.5 text-[0.7rem] leading-5" aria-label="{{ $count }} services">{{ $count }}</span></button>
            @endforeach
        </div>
        <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_21rem] lg:items-start">
            <div>
                @foreach ($catalogue as $g => $subgroups)
                    <div x-show="tab === @js($g)" x-cloak x-transition:enter="fade-enter" x-transition:enter-start="fade-hidden" x-transition:enter-end="opacity-100" role="tabpanel" class="grid gap-4 {{ count($subgroups) > 1 ? 'md:grid-cols-2' : '' }}">
                        @foreach ($subgroups as $heading => $items)
                            <section class="panel p-5 text-start">
                                @if ($heading !== '')
                                    <h3 class="flex items-baseline justify-between gap-2 border-b border-ink-100 pb-3 font-display text-display-sm text-ink-900">{{ $heading }}
                                        @if ($page($heading))<a href="{{ $page($heading) }}" class="text-xs font-semibold">Learn more</a>@endif
                                    </h3>
                                @endif
                                <ul class="{{ $heading !== '' ? 'mt-3 ' : '' }}space-y-1 {{ $heading === '' ? 'sm:columns-2 sm:gap-x-4' : '' }}">
                                    @foreach ($items as $item)
                                        <li class="break-inside-avoid"><button type="button" @click="pick(@js($item), true)" :aria-pressed="selected.name === @js($item)"
                                                :class="selected.name === @js($item) ? 'bg-brand-500 text-white shadow-stamp-brand' : 'text-ink-800 hover:bg-brand-50 hover:text-brand-700'" class="flex w-full items-center justify-between gap-2 rounded-panel px-3 py-2.5 text-start text-sm font-medium transition-colors duration-150">{{ $item }}<x-ui.icon name="chevron-right" class="size-4 shrink-0 opacity-60" /></button></li>
                                    @endforeach
                                </ul>
                            </section>
                        @endforeach
                    </div>
                @endforeach
            </div>

            {{-- The picked service: always visible beside the list on wide screens, with the inquiry button in it --}}
            <aside id="service-detail" aria-live="polite" class="panel p-6 text-start lg:sticky lg:top-24">
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-700"><span x-text="selected.category"></span><template x-if="selected.group"><span> / <span x-text="selected.group"></span></span></template></p>
                <h2 class="mt-1 font-display text-display-md text-ink-900" x-text="selected.name"></h2>
                <p class="mt-2 text-sm leading-6 text-ink-700" x-text="selected.intro || 'Tell us what you need and we will connect you with a suitable provider.'"></p>
                <div class="mt-5 grid gap-2">
                    <button type="button" class="btn btn-primary w-full justify-center" @click="$dispatch('open-inquiry', { service: selected.name })">Inquire now <x-ui.icon name="arrow-right" class="size-4" /></button>
                    <a x-show="selected.url" :href="selected.url" class="btn btn-secondary w-full justify-center">Learn more</a>
                </div>
                <ul x-show="selected.includes.length" class="mt-5 space-y-2 border-t border-ink-100 pt-4">
                    <template x-for="line in selected.includes" :key="line"><li class="flex items-start gap-2 text-sm text-ink-800"><span class="mt-2 size-1.5 shrink-0 rounded-full bg-brand-500"></span><span x-text="line"></span></li></template>
                </ul>
                <p class="mt-4 text-xs leading-5 text-ink-600">We connect you with a suitable provider. No obligation.</p>
            </aside>
        </div>
    @else
        <ul class="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            @foreach ($groups as $g => $items)
                <li class="panel flex flex-col p-5 text-start">
                    <h3 class="font-display text-display-sm"><a href="{{ url('services-ala-cart?type='.$loop->iteration) }}" class="flex items-center gap-2 text-ink-900 no-underline hover:text-brand-700"><span class="flex size-9 shrink-0 items-center justify-center rounded-panel bg-brand-50 text-brand-600"><x-ui.icon :name="$icons[$g] ?? 'briefcase'" class="size-5" /></span>{{ $g }}</a></h3>
                    <ul class="mt-4 flex flex-wrap gap-2">
                        @foreach ($items as $item)
                            <li><button type="button" @click="selected = { name: @js($item), url: @js($landing[$g][$item]) }" :aria-pressed="selected && selected.name === @js($item)"
                                    :class="selected && selected.name === @js($item) ? 'border-brand-500 bg-brand-500 text-white' : 'border-ink-200 bg-white text-ink-800 hover:border-brand-500 hover:text-brand-700'" class="{{ $chip }} !px-3 !py-1 !text-xs">{{ $item }}</button></li>
                        @endforeach
                    </ul>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($mode !== 'tabs')
    <div x-show="selected" x-cloak x-transition:enter="fade-enter" x-transition:enter-start="fade-hidden" x-transition:enter-end="opacity-100" role="status" aria-live="polite"
         class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-panel bg-ink-900 p-4 text-start text-white sm:px-6">
        <p class="font-display text-display-sm text-white"><span class="text-ink-300">Selected:</span> <span x-text="selected && selected.name"></span></p>
        <div class="flex flex-wrap gap-2">
            <a x-show="selected && selected.url" :href="selected && selected.url" class="btn btn-secondary btn-sm !border-white/40 !bg-transparent !text-white hover:!bg-white/10">Learn more</a>
            <button type="button" class="btn btn-primary" @click="$dispatch('open-inquiry', { service: selected.name })">Inquire now</button>
        </div>
    </div>
    @endif
</div>
