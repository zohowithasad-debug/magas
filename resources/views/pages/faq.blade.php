@php
    $haystack = collect($faq)->map(fn ($f) => mb_strtolower($f['q'].' '.$f['a']))->all();
    $cats = collect($faq)->pluck('cat')->all();
    $schema = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => collect($faq)->map(fn ($f) => [
        '@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
    ])->all()];
@endphp
@push('head')
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
<x-public-layout title="Frequently asked questions" description="Answers about MAGAS plans, payments, services, partnerships and how to get started.">
    <x-ui.breadcrumb :items="[['Home', url('/')], ['FAQ', null]]" />
    <x-ui.page-heading title="Frequently asked questions" lead="Answers about plans, payments, services and working with MAGAS." icon="shield" />

    <div class="grid gap-10 lg:grid-cols-3"
         x-data="{
            q: '', cat: 'All', open: [], haystack: @js($haystack), cats: @js($cats), total: {{ count($faq) }},
            visible(i) { return (this.cat === 'All' || this.cats[i] === this.cat) && (this.q.trim() === '' || this.haystack[i].includes(this.q.trim().toLowerCase())) },
            get count() { return this.haystack.filter((_, i) => this.visible(i)).length },
            toggle(i) { this.open = this.open.includes(i) ? this.open.filter(x => x !== i) : [...this.open, i]; if (this.open.includes(i)) history.replaceState(null, '', '#q-' + i) },
            init() { const m = location.hash.match(/^#q-(\d+)$/); if (m) { this.open = [Number(m[1])]; this.$nextTick(() => document.getElementById('q-' + m[1])?.scrollIntoView({ block: 'center' })) } }
         }">
        <div class="lg:col-span-2">
            <div role="search" class="flex flex-col gap-3 sm:flex-row">
                <label for="faq-q" class="sr-only">Search the FAQ</label>
                <input id="faq-q" type="search" x-model="q" placeholder="Search questions and answers" class="field">
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2" role="group" aria-label="Question categories">
                <button type="button" class="tab" @click="cat = 'All'" :aria-pressed="cat === 'All'">All</button>
                @foreach ($categories as $c)
                    <button type="button" class="tab" @click="cat = @js($c)" :aria-pressed="cat === @js($c)">{{ $c }}</button>
                @endforeach
            </div>

            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 text-sm text-ink-600">
                <p aria-live="polite">Showing <strong class="text-ink-900" x-text="count"></strong> of {{ count($faq) }} questions</p>
                <div class="flex gap-2">
                    <button type="button" class="font-semibold text-brand-700 underline" @click="open = haystack.map((_, i) => i).filter(i => visible(i))">Expand all</button>
                    <span aria-hidden="true">/</span>
                    <button type="button" class="font-semibold text-brand-700 underline" @click="open = []">Collapse all</button>
                </div>
            </div>

            <div class="panel mt-3 divide-y divide-ink-100">
                @foreach ($faq as $i => $item)
                    <article id="q-{{ $i }}" x-show="visible({{ $i }})" class="scroll-mt-28">
                        <h2 class="text-base">
                            <button type="button" class="flex w-full items-start justify-between gap-4 px-5 py-4 text-start font-display text-lg font-semibold text-ink-900 hover:bg-ink-50" @click="toggle({{ $i }})" :aria-expanded="open.includes({{ $i }})" aria-controls="a-{{ $i }}">
                                <span>{{ $item['q'] }}<span class="mt-1 block text-xs font-normal text-ink-500">{{ $item['cat'] }}</span></span>
                                <svg class="mt-1.5 size-4 shrink-0 transition-transform duration-200 ease-out-strong" :class="open.includes({{ $i }}) ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                            </button>
                        </h2>
                        <div id="a-{{ $i }}" x-show="open.includes({{ $i }})" x-cloak x-transition:enter="fade-enter" x-transition:enter-start="fade-hidden" x-transition:enter-end="opacity-100" class="px-5 pb-5">
                            <p class="max-w-prose leading-7 text-ink-700">{{ $item['a'] }}</p>
                            <a href="#q-{{ $i }}" class="mt-2 inline-block text-xs text-ink-500 underline" @click.prevent="navigator.clipboard?.writeText(location.origin + location.pathname + '#q-{{ $i }}')">Copy link to this answer</a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div x-show="count === 0" x-cloak class="mt-4">
                <x-ui.empty-state title="No questions match your search" action="Ask us directly" :href="url('contact-us?service=FAQ+question')">Try fewer words, or pick "All" above.</x-ui.empty-state>
            </div>
        </div>

        <aside class="space-y-6 lg:sticky lg:top-24 lg:self-start">
            <x-ui.card>
                <h2 class="text-display-sm">Still need help?</h2>
                <p class="mt-1 text-sm text-ink-600">For technical issues or anything not covered here.</p>
                <p class="mt-3 text-sm"><a class="font-semibold text-brand-700 underline" href="mailto:{{ config('content.contact.email') }}">{{ config('content.contact.email') }}</a></p>
                <x-ui.button :href="url('contact-us?service=FAQ+question')" class="mt-4 w-full">Contact us</x-ui.button>
            </x-ui.card>
            <x-ui.card>
                <h2 class="text-display-sm">Downloads</h2>
                <ul class="mt-3 space-y-2 text-sm text-ink-800">@foreach (array_slice(config('content.downloads'), 0, 3) as $d)<li class="flex gap-2"><x-ui.icon name="file" class="mt-0.5 size-4 shrink-0 text-ink-500" />{{ $d[0] }}</li>@endforeach</ul>
                <x-ui.button variant="secondary" size="sm" :href="url('downloads')" class="mt-4">See all documents</x-ui.button>
            </x-ui.card>
        </aside>
    </div>
</x-public-layout>
