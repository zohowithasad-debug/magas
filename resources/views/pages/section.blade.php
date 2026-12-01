<x-public-layout :title="$title">
    <x-ui.breadcrumb :items="[['Home', url('/')], [$title, null]]" />
    <x-ui.page-heading :title="$title" lead="This section is being prepared." icon="clipboard" />
    <div class="band-dark flex flex-col items-center gap-4 rounded-panel px-6 py-14 text-center text-white" data-reveal>
        <span class="flex size-14 items-center justify-center rounded-panel border border-white/20 bg-white/10 backdrop-blur"><x-ui.icon name="clipboard" class="size-7" /></span>
        <h2 class="font-display text-display-md !text-white">This page is not built yet</h2>
        <p class="max-w-prose text-ink-200">Content for {{ $title }} is waiting on the client. In the meantime you can explore the rest of MAGAS or get in touch.</p>
        <div class="mt-2 flex flex-wrap justify-center gap-3"><x-ui.button :href="url('/')">Back to home</x-ui.button><x-ui.button variant="secondary" :href="url('contact-us')" class="!border-white !text-white hover:!text-ink-900">Contact us</x-ui.button></div>
    </div>
</x-public-layout>
