<x-public-layout title="Request a service" description="Tell MAGAS what you need. Complete the Know Your Client form to start a service request.">
    <div class="mx-auto max-w-4xl">
    <x-ui.breadcrumb :items="[['Home', url('/')], ['Request a service', null]]" />
    <x-ui.page-heading title="Know your client (KYC)" lead="Basic information requirements. We need this as part of the engagement process for new leads." icon="briefcase" />

        <x-flash />

        <form method="post" action="{{ route('service-request.store') }}" enctype="multipart/form-data" class="panel p-5 sm:p-8"
              x-data="{ sending: false }" @submit="sending = true" @reset="$dispatch('files-cleared')">
            @csrf
            <p class="mb-6 text-sm text-ink-600">Fields marked <span class="text-red-600">*</span> are required.</p>

            <fieldset class="grid gap-5 sm:grid-cols-2">
                <legend class="float-left mb-1 flex w-full items-center gap-3 text-display-sm sm:col-span-2"><span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-ink-900 text-sm font-semibold text-white" aria-hidden="true">1</span>Your details</legend>
                <x-ui.field name="contact_name" label="Name of the contact person" :value="auth()->user()->name" :required="true" :asterisk="true" autocomplete="name" maxlength="120" />
                <x-ui.field name="legal_name" label="Legal name of entity" :required="true" :asterisk="true" autocomplete="organization" maxlength="190" />
                <div class="sm:col-span-2"><x-ui.field name="address" label="Company full address" type="textarea" :required="true" :asterisk="true" autocomplete="street-address" maxlength="1000" rows="3" /></div>
                <x-ui.field name="email" label="Email ID" type="email" :value="auth()->user()->email" :required="true" :asterisk="true" autocomplete="email" />
                <x-ui.field name="mobile" label="Mobile number" type="tel" :required="true" :asterisk="true" autocomplete="tel" maxlength="40" />
                <x-ui.field name="city" label="City" :required="true" :asterisk="true" autocomplete="address-level2" maxlength="120" />
                <x-ui.field name="pin_code" label="Pin code" :required="true" :asterisk="true" autocomplete="postal-code" maxlength="20" />
            </fieldset>

            <fieldset class="mt-8 grid gap-5 border-t border-ink-200 pt-6 sm:grid-cols-2">
                <legend class="float-left mb-1 flex w-full items-center gap-3 text-display-sm sm:col-span-2"><span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-ink-900 text-sm font-semibold text-white" aria-hidden="true">2</span>The service you need</legend>
                <x-ui.field name="service_type" label="Service type" type="select" :required="true" :asterisk="true">
                    <option value="">Choose a service type</option>
                    @foreach ($serviceTypes as $type)<option @selected(old('service_type') === $type)>{{ $type }}</option>@endforeach
                </x-ui.field>
                <x-ui.field name="delivery_place" label="Place of delivery" :required="true" :asterisk="true" maxlength="190" />
                <div class="sm:col-span-2"><x-ui.field name="scope" label="Scope of work" type="textarea" :required="true" :asterisk="true" maxlength="3000" /></div>
                <x-ui.field name="budget" label="Budget (USD $)" type="number" min="1" step="any" inputmode="decimal" :required="true" :asterisk="true" />
                <x-ui.field name="timeline" label="Timeline of delivery" :required="true" :asterisk="true" maxlength="190" />
                <x-ui.field name="affiliate_code" label="Affiliate code" help="Mandatory if you are an Elite user." maxlength="60" />
                <x-ui.field name="signatory" label="Authorised signatory / name" :required="true" :asterisk="true" maxlength="120" />
                <x-ui.field name="facebook" label="Facebook link" type="url" placeholder="https://facebook.com/yourpage" />
                <x-ui.field name="linkedin" label="LinkedIn link" type="url" placeholder="https://linkedin.com/company/yourname" />
            </fieldset>

            <fieldset class="mt-8 grid gap-5 border-t border-ink-200 pt-6 sm:grid-cols-2">
                <legend class="float-left mb-1 flex w-full items-center gap-3 text-display-sm sm:col-span-2"><span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-ink-900 text-sm font-semibold text-white" aria-hidden="true">3</span>Documents</legend>
                @foreach ([['id_proof', 'Upload ID proof', true], ['brochure', 'CV / brochure', false]] as [$field, $label, $required])
                    <div class="min-w-0" x-data="{ file: '', over: false }" @files-cleared.window="file = ''">
                        <label for="f-{{ $field }}" class="field-label">{{ $label }}@if ($required)<span class="text-red-600" aria-hidden="true"> *</span>@endif @unless ($required)<span class="font-normal text-ink-500"> (optional)</span>@endunless</label>
                        {{-- The real file input covers the box, so click, drag and drop and keyboard all work natively. --}}
                        <div class="relative flex flex-col items-center gap-2 rounded-panel border-2 border-dashed px-4 py-6 text-center transition-colors focus-within:border-brand-500 focus-within:ring-4 focus-within:ring-brand-500/15 hover:border-brand-500 {{ $errors->has($field) ? 'border-brand-600' : 'border-ink-300' }}"
                             :class="over && '!border-brand-500 bg-brand-500/5'">
                            <x-ui.icon name="upload" class="size-8 text-ink-500" />
                            <p class="max-w-full truncate text-sm font-medium text-ink-800" x-text="file || 'Drag a file here or click to choose'">Drag a file here or click to choose</p>
                            <p class="text-xs text-ink-500">JPG, PNG, WebP or PDF, up to 5 MB</p>
                            <input id="f-{{ $field }}" name="{{ $field }}" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" @required($required)
                                   class="absolute inset-0 size-full cursor-pointer opacity-0"
                                   @change="file = $event.target.files[0]?.name ?? ''; over = false" @dragenter="over = true" @dragleave="over = false" @drop="over = false">
                        </div>
                        @error($field)<p class="field-message">{{ $message }}</p>@enderror
                    </div>
                @endforeach
                @if ($errors->any())<p class="text-sm text-ink-600 sm:col-span-2">Choose your files again before resending.</p>@endif
            </fieldset>

            <div class="mt-8 border-t border-ink-200 pt-6">
                <label class="flex items-start gap-3 text-sm text-ink-800">
                    <input type="checkbox" name="certify" value="1" required @checked(old('certify')) class="mt-0.5 size-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                    <span>I certify that the information provided above is true.<span class="text-red-600" aria-hidden="true"> *</span></span>
                </label>
                @error('certify')<p class="field-message">{{ $message }}</p>@enderror

                <div class="mt-5 flex flex-wrap gap-3">
                    <x-ui.button type="submit" ::disabled="sending" x-text="sending ? 'Sending...' : 'Submit request'">Submit request</x-ui.button>
                    <x-ui.button type="reset" variant="secondary">Reset</x-ui.button>
                </div>
            </div>
        </form>
    </div>
</x-public-layout>
