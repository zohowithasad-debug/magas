<x-app-layout>
    <x-slot name="header">{{ $ad->exists ? 'Edit listing' : 'New listing' }}</x-slot>
    <div class="page py-8"
         x-data="{
            states: @js($states), cities: @js($cities),
            country: '{{ old('country_id', $ad->country_id) }}', state: '{{ old('state_id', $ad->state_id) }}',
            async loadStates() { this.state=''; this.cities=[]; this.states = this.country ? await (await fetch('{{ url('dashboard/states') }}/'+this.country)).json() : []; },
            async loadCities() { this.cities = this.state ? await (await fetch('{{ url('dashboard/cities') }}/'+this.state)).json() : []; }
         }">
        <div class="grid gap-6 lg:grid-cols-3">
        <div class="min-w-0 lg:col-span-2">
            <x-flash />
            <form method="post" enctype="multipart/form-data" class="panel space-y-5 p-6" action="{{ $ad->exists ? route('dashboard.ads.update', $ad) : route('dashboard.ads.store') }}">
                @csrf @if ($ad->exists) @method('put') @endif

                <x-ui.field name="type" label="Listing type" type="select" :required="true">
                    @foreach (['classified' => 'Classified', 'job' => 'Job', 'sme' => 'Business listing', 'pro_standard' => 'PRO Standard profile'] as $v => $l)
                        <option value="{{ $v }}" @selected(old('type', $ad->type) === $v)>{{ $l }}</option>
                    @endforeach
                </x-ui.field>
                <x-ui.field name="title" label="Title" :value="$ad->title" :required="true" />
                <x-ui.field name="category_id" label="Category" type="select">
                    <option value="">Choose a category</option>
                    @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $ad->category_id) == $c->id)>{{ $c->name }}</option>@endforeach
                </x-ui.field>

                <div class="grid gap-5 sm:grid-cols-3">
                    <x-ui.field name="country_id" label="Country" type="select" :required="true" x-model="country" @change="loadStates()">
                        <option value="">Choose a country</option>
                        @foreach ($countries as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                    </x-ui.field>
                    <x-ui.field name="state_id" label="State" type="select" x-model="state" @change="loadCities()">
                        <option value="">Choose a state</option>
                        <template x-for="s in states" :key="s.id"><option :value="s.id" x-text="s.name" :selected="s.id == state"></option></template>
                    </x-ui.field>
                    <x-ui.field name="city_id" label="City" type="select">
                        <option value="">Choose a city</option>
                        <template x-for="c in cities" :key="c.id"><option :value="c.id" x-text="c.name" :selected="c.id == {{ (int) old('city_id', $ad->city_id) }}"></option></template>
                    </x-ui.field>
                </div>

                <x-ui.field name="description" label="Description" type="textarea" :value="$ad->description" rows="6" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.field name="contact_email" label="Contact email" type="email" :value="$ad->contact_email" />
                    <x-ui.field name="contact_phone" label="Contact phone" type="tel" :value="$ad->contact_phone" />
                </div>
                <x-ui.field name="website" label="Website" type="url" :value="$ad->website" help="Start with https://" />

                <div class="space-y-3">
                    <x-ui.field name="image" label="Photo or company artwork" type="file" accept="image/jpeg,image/png,image/webp"
                                help="A PRO profile photo, or the artwork or logo for a business listing. JPG, PNG or WebP, up to 2 MB." />
                    @if ($ad->imageUrl())
                        <div class="flex items-center gap-4">
                            <img src="{{ $ad->imageUrl() }}" alt="Current image" class="size-20 rounded-control border border-ink-200 object-cover">
                            <label class="flex items-center gap-2 text-sm text-ink-700"><input type="checkbox" name="remove_image" value="1" class="rounded border-ink-300 text-brand-600"> Remove this image</label>
                        </div>
                    @endif
                </div>

                <div class="flex gap-3">
                    <x-ui.button type="submit">{{ $ad->exists ? 'Save changes' : 'Submit for review' }}</x-ui.button>
                    <x-ui.button variant="ghost" :href="route('dashboard.ads.index')">Cancel</x-ui.button>
                </div>
            </form>
        </div>
        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start" aria-label="What happens next">
            <div class="band-dark rounded-panel p-6 text-white">
                <h2 class="font-display text-display-sm !text-white">What happens next</h2>
                <ol class="mt-4 space-y-4 text-sm leading-6 text-ink-100">
                    @foreach ([['clipboard', 'Submit for review', 'Your listing is checked before it goes live.'], ['card', 'SME listings are paid', 'An SME listing needs payment before it can be published.'], ['inbox', 'Enquiries reach you', 'Buyers write to you and the messages land in your Enquiries inbox.']] as [$icon, $step, $text])
                        <li class="flex gap-3"><span class="flex size-9 shrink-0 items-center justify-center rounded-panel border border-white/20 bg-white/10 backdrop-blur"><x-ui.icon :name="$icon" class="size-4" /></span><span><span class="block font-semibold text-white">{{ $step }}</span>{{ $text }}</span></li>
                    @endforeach
                </ol>
            </div>
            <x-ui.card>
                <h2 class="text-display-sm">Tips for a good listing</h2>
                <ul class="mt-3 space-y-2 text-sm leading-6 text-ink-700">
                    <li>Use a clear title that says what you offer.</li>
                    <li>Add a contact email so buyers can reach you.</li>
                    <li>Choose the right category and location so the listing is found.</li>
                </ul>
            </x-ui.card>
        </aside>
        </div>
    </div>
</x-app-layout>
