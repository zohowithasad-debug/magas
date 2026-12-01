<x-public-layout title="Style guide">
    <x-ui.page-heading title="Style guide" lead="Every token and component used on the new MAGAS site. Local only." />

    <section class="space-y-4">
        <h2 class="text-display-md">Colour</h2>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
            @foreach (['brand-500' => 'Brand pink: actions only', 'ink-900' => 'Ink: text, header', 'paper' => 'Paper: page', 'verified' => 'Verified', 'pending' => 'Pending'] as $c => $label)
                <div class="panel overflow-hidden">
                    <div class="h-16 bg-{{ $c }}"></div>
                    <p class="p-3 text-xs"><strong>{{ $c }}</strong><br>{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="mt-12 space-y-3">
        <h2 class="text-display-md">Type</h2>
        <p class="font-display text-display-xl">Display XL, Plex Condensed 700</p>
        <p class="font-display text-display-lg">Display large for page titles</p>
        <p class="font-display text-display-md">Display medium for sections</p>
        <p class="font-display text-display-sm">Display small for cards</p>
        <p class="max-w-prose">Body text in IBM Plex Sans. Lines stay under about 62 characters so listings and articles are easy to read on any screen size.</p>
        <p class="max-w-prose" dir="rtl" lang="ar">الخط يدعم العربية للقراء في دول الخليج دون تغيير النمط.</p>
    </section>

    <section class="mt-12 space-y-4">
        <h2 class="text-display-md">Buttons and badges</h2>
        <div class="flex flex-wrap items-center gap-3">
            <x-ui.button>Primary</x-ui.button>
            <x-ui.button variant="secondary">Secondary</x-ui.button>
            <x-ui.button variant="ghost">Ghost</x-ui.button>
            <x-ui.button variant="danger">Delete</x-ui.button>
            <x-ui.button size="sm">Small</x-ui.button>
            <x-ui.button disabled>Disabled</x-ui.button>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-ui.badge>Neutral</x-ui.badge><x-ui.badge tone="brand">Featured</x-ui.badge>
            <x-ui.badge tone="verified">Verified</x-ui.badge><x-ui.badge tone="pending">Pending review</x-ui.badge>
        </div>
    </section>

    <section class="mt-12 space-y-4">
        <h2 class="text-display-md">Form fields</h2>
        <form class="grid max-w-2xl gap-4 sm:grid-cols-2" onsubmit="return false">
            <x-ui.field name="sg_name" label="Business name" :required="true" help="As it appears on your trade licence." />
            <x-ui.field name="sg_country" label="Country" type="select" :required="true"><option>India</option><option>UAE</option></x-ui.field>
            <x-ui.field name="sg_note" label="Notes" type="textarea" class="sm:col-span-2" />
        </form>
        <x-ui.alert>Listing submitted for review.</x-ui.alert>
        <x-ui.alert tone="warning">Your listing is waiting for approval.</x-ui.alert>
        <x-ui.alert tone="error">Enter a valid email address.</x-ui.alert>
    </section>

    <section class="mt-12 space-y-4">
        <h2 class="text-display-md">Cards and states</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-ui.card lift href="#"><h3 class="text-display-sm">Hover for the stamp shadow</h3><p class="mt-1 text-sm text-ink-600">Cards lift with a hard ink offset, not a soft blur.</p></x-ui.card>
            <x-ui.card><h3 class="text-display-sm">Static card</h3><p class="mt-1 text-sm text-ink-600">For content that is not a link.</p></x-ui.card>
        </div>
        <x-ui.empty-state title="No listings match your search" action="Clear filters" href="#">Try a shorter keyword.</x-ui.empty-state>
        <div class="panel max-w-xl p-6"><x-ui.corridor /></div>
    </section>
</x-public-layout>
