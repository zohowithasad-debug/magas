<x-public-layout :title="$content['seo_title'] ?: $name" :description="$content['seo_description']">
    <x-ui.breadcrumb :items="[['Home', url('/')], ['Services', url('services-ala-cart')], [$name, null]]" />
    <x-ui.page-hero :page="['title' => $content['headline'] ?: $name, 'subtitle' => $content['headline'] ? $name : null, 'paras' => [], 'icon' => $icon]" />

    <div class="mt-10 grid gap-10 lg:grid-cols-3">
        <article class="max-w-prose lg:col-span-2">
            @foreach ($content['blocks'] as $block)
                @if ($block['t'] === 'h')
                    <h2 class="mt-8 text-display-md first:mt-0">{{ $block['text'] }}</h2>
                @elseif ($block['t'] === 'ul')
                    <ul class="my-5 space-y-2">
                        @foreach ($block['items'] as $item)
                            <li class="flex gap-2.5 leading-7 text-ink-800"><x-ui.icon name="arrow-right" class="mt-1.5 size-4 shrink-0 text-brand-600" />{{ $item }}</li>
                        @endforeach
                    </ul>
                @else
                    <p class="my-4 leading-7 text-ink-800">{{ $block['text'] }}</p>
                @endif
            @endforeach
        </article>

        <aside class="lg:sticky lg:top-24 lg:self-start">
            <x-ui.card>
                <h2 class="text-display-sm">Request {{ strtolower($name) }}</h2>
                <p class="mt-1 text-sm text-ink-600">Tell us what you need. We reply by email.</p>
                <div class="mt-4"><x-flash /><x-lead-form :action="url('contact-us')" button="Enquire now" :message="'I am interested in: '.$name" /></div>
            </x-ui.card>
        </aside>
    </div>
</x-public-layout>
