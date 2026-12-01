<x-public-layout title="Services à la carte">
    <x-ui.breadcrumb :items="[['Home', url('/')], ['Services à la carte', null]]" />
    <x-ui.page-heading title="Services à la carte" lead="Pick the service you need and send an enquiry. We will connect you with a provider." icon="briefcase" />
    <div x-data="{ tab: @js(array_key_first($groups)) }">
        <div class="flex flex-wrap gap-2" role="tablist">
            @foreach (array_keys($groups) as $g)
                <button type="button" role="tab" @click="tab = @js($g)" :aria-selected="tab === @js($g)" class="tab">{{ $g }}</button>
            @endforeach
        </div>
        @foreach ($groups as $g => $items)
            <div x-show="tab === @js($g)" x-cloak x-transition:enter="fade-enter" x-transition:enter-start="fade-hidden" x-transition:enter-end="opacity-100" role="tabpanel" class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($items as $item)
                    <x-ui.card :href="url('contact-us?service='.urlencode($item))" lift class="flex items-center justify-between gap-3"><span class="font-semibold">{{ $item }}</span><span class="text-sm text-brand-700">Enquire</span></x-ui.card>
                @endforeach
            </div>
        @endforeach
    </div>
</x-public-layout>
