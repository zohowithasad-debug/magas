<x-public-layout title="Downloads" description="MAGAS company documents, flyers, press and whitepapers.">
    <x-ui.breadcrumb :items="[['Home', url('/')], ['Downloads', null]]" />
    <x-ui.page-heading title="Downloads" lead="Company documents, flyers, press and whitepapers." icon="file" />

    <ul class="grid gap-4 md:grid-cols-2">
        @foreach ($items as $d)
            <li class="panel flex items-start gap-4 p-5">
                <span class="flex size-12 shrink-0 items-center justify-center tile-icon rounded-panel bg-brand-50 text-brand-600"><x-ui.icon name="file" class="size-6" /></span>
                <div class="min-w-0 flex-1">
                    <h2 class="font-display text-display-sm">{{ $d['title'] }}</h2>
                    <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-600"><x-ui.badge>{{ $d['kind'] }}</x-ui.badge><span>{{ $d['ext'] }}@if ($d['size']), {{ $d['size'] }}@endif</span><span>Added {{ $d['added'] }}</span></p>
                    <div class="mt-3">
                        @if ($d['url'])
                            <x-ui.button size="sm" :href="$d['url']" download><x-ui.icon name="arrow-right" class="size-4 rotate-90" />Download {{ $d['ext'] }}</x-ui.button>
                        @else
                            <x-ui.button variant="secondary" size="sm" :href="url('contact-us?service='.urlencode('Document: '.$d['title']))">Request this document</x-ui.button>
                        @endif
                    </div>
                </div>
            </li>
        @endforeach
    </ul>
</x-public-layout>
