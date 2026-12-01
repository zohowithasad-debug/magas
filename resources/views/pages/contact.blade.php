<x-public-layout title="Contact us" description="Contact MAGAS International LLC in Dubai or MAGAS Services Private Limited in Goa.">
    <x-ui.breadcrumb :items="[['Home', url('/')], ['Contact us', null]]" />
    <x-ui.page-heading title="Contact us" lead="Get in touch with the MAGAS team." icon="mail" />
    <div class="grid gap-8 lg:grid-cols-5">
        <div class="space-y-4 lg:col-span-3">
            @foreach (config('content.offices') as $o)
                <x-ui.card>
                    <h2 class="text-display-sm">{{ $o['name'] }}</h2>
                    <dl class="mt-3 space-y-2 text-sm">
                        <div class="flex items-start gap-2.5"><dt class="sr-only">Website</dt><x-ui.icon name="globe" class="mt-0.5 size-4 shrink-0 text-ink-500" /><dd><a class="text-brand-700 underline" href="https://{{ $o['web'] }}" target="_blank" rel="noopener">{{ $o['web'] }}</a></dd></div>
                        <div class="flex items-start gap-2.5"><dt class="sr-only">Phone</dt><x-ui.icon name="phone" class="mt-0.5 size-4 shrink-0 text-ink-500" /><dd><a href="tel:{{ preg_replace('/\s+/', '', $o['phone']) }}">{{ $o['phone'] }}</a></dd></div>
                        <div class="flex items-start gap-2.5"><dt class="sr-only">Email</dt><x-ui.icon name="mail" class="mt-0.5 size-4 shrink-0 text-ink-500" /><dd><a class="text-brand-700 underline" href="mailto:{{ $o['email'] }}">{{ $o['email'] }}</a></dd></div>
                        <div class="flex items-start gap-2.5"><dt class="sr-only">Address</dt><x-ui.icon name="pin" class="mt-0.5 size-4 shrink-0 text-ink-500" /><dd>{{ $o['address'] }}</dd></div>
                    </dl>
                </x-ui.card>
            @endforeach
            <div class="flex items-center gap-4 px-1">
                <span class="text-sm text-ink-600">Follow us</span>
                <ul class="flex gap-2">@foreach (config('content.social') as [$label, $icon, $href])<li><a href="{{ $href }}" target="_blank" rel="noopener" aria-label="{{ $label }}" class="flex size-9 items-center justify-center rounded-control bg-ink-100 text-ink-700 hover:bg-ink-200"><x-ui.icon :name="$icon" class="size-[18px]" /></a></li>@endforeach</ul>
            </div>
        </div>
        <div class="lg:col-span-2">
            <x-ui.card>
                <h2 class="text-display-sm">Send us a message</h2>
                <p class="mt-1 text-sm text-ink-600">Questions, requests and complaints all come to the same team.</p>
                <div class="mt-4"><x-flash /><x-lead-form :action="url('contact-us')" button="Send message" :message="request('service') ? 'I am interested in: '.request('service') : null" /></div>
            </x-ui.card>
            <p class="mt-4 text-sm text-ink-600">Looking for a career at MAGAS? <a class="font-semibold text-brand-700 underline" href="{{ route('register') }}">Sign up free</a> and apply from your dashboard.</p>
        </div>
    </div>
</x-public-layout>
