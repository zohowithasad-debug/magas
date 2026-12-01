<x-public-layout title="API solutions" description="Business APIs and tools from MAGAS: GST e-invoicing, VAT submissions and free calculators.">
    <x-ui.breadcrumb :items="[['Home', url('/')], ['API solutions', null]]" />
    <x-ui.page-heading title="Power your business with MAGAS API solutions" lead="Connect tax, finance and business tools to your own systems." icon="cpu" />

    <section>
        <h2 class="text-display-md">Featured APIs</h2>
        <div class="mt-5 grid gap-4 md:grid-cols-2">
            @foreach ($content['apis_featured'] as [$name, $text, $status])
                <x-ui.card>
                    <div class="flex items-start justify-between gap-3"><h3 class="text-display-sm">{{ $name }}</h3>@if ($status)<x-ui.badge tone="pending">{{ $status }}</x-ui.badge>@endif</div>
                    <p class="mt-2 text-sm text-ink-700">{{ $text }}</p>
                </x-ui.card>
            @endforeach
        </div>
    </section>

    <section class="mt-12">
        <h2 class="text-display-md">Free APIs</h2>
        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($content['apis_free'] as [$name, $category])
                <x-ui.card><x-ui.badge>{{ $category }}</x-ui.badge><h3 class="mt-3 text-display-sm">{{ $name }}</h3></x-ui.card>
            @endforeach
        </div>
    </section>

    <section class="mt-14 grid gap-8 lg:grid-cols-2">
        <div><h2 class="text-display-md">Interested in integrating?</h2><p class="mt-2 max-w-prose text-ink-600">Tell us which API you need and how you plan to use it. We will reply by email.</p></div>
        <div><x-flash /><x-lead-form :action="url('contact-us')" source="api" button="Send request" /></div>
    </section>
</x-public-layout>
