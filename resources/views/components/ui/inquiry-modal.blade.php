{{-- The "Business inquiry" form. It opens on top of the page the visitor is on and sends in the background, so nobody is ever
     redirected. Open it from anywhere with: $dispatch('open-inquiry', { service: 'Accounting' }) --}}
<div data-inquiry-modal x-cloak
     x-data="{
        open: false, service: '', sent: false, busy: false, errors: {}, general: '', trigger: null,
        form: { name: '', email: '', phone: '', message: '' },
        show(detail) {
            this.service = (detail && detail.service) || ''; this.sent = false; this.errors = {}; this.general = '';
            this.form.message = this.service ? 'I would like to inquire about: ' + this.service + '.' : '';
            this.trigger = document.activeElement; this.open = true;
            document.querySelectorAll('body > *:not(script):not([data-inquiry-modal])').forEach((el) => { el.inert = true });
            this.$nextTick(() => this.$refs.name && this.$refs.name.focus());
        },
        hide() {
            this.open = false;
            document.querySelectorAll('body > *').forEach((el) => { el.inert = false });
            if (this.trigger && this.trigger.focus) this.trigger.focus();
        },
        async send() {
            this.busy = true; this.errors = {}; this.general = '';
            try {
                const res = await fetch(@js(url('contact-us')), { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: new FormData(this.$refs.form) });
                if (res.status === 422) { this.errors = (await res.json()).errors || {}; }
                else if (res.status === 429) { this.general = 'That was a lot of tries. Please wait a minute and send it again.'; }
                else if (res.ok) { this.sent = true; this.form = { name: '', email: '', phone: '', message: '' }; }
                else { this.general = 'Something went wrong. Please try again.'; }
            } catch (e) { this.general = 'We could not send it. Check your connection and try again.'; }
            this.busy = false;
        },
     }"
     @open-inquiry.window="show($event.detail)" @keydown.escape.window="open && hide()">
    <div x-show="open" x-transition.opacity.duration.150ms class="fixed inset-0 z-[60] bg-ink-950/50 backdrop-blur-sm" @click="hide()" aria-hidden="true"></div>
    <div x-show="open" x-transition:enter="transition duration-200 ease-out-strong" x-transition:enter-start="translate-y-3 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
         role="dialog" aria-modal="true" aria-labelledby="inquiry-title" class="fixed inset-x-3 top-1/2 z-[61] mx-auto max-h-[92vh] w-auto max-w-md -translate-y-1/2 overflow-y-auto rounded-panel border border-ink-200 bg-white p-6 shadow-stamp">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 id="inquiry-title" class="font-display text-display-md text-ink-900">Business inquiry</h2>
                <p x-show="service" class="mt-1 text-sm text-ink-600">Service: <span class="font-semibold text-ink-900" x-text="service"></span></p>
            </div>
            <button type="button" class="btn btn-ghost -me-2 -mt-1 !px-2.5" @click="hide()" aria-label="Close"><x-ui.icon name="close" /></button>
        </div>

        <div x-show="sent" role="status" class="mt-6 text-center">
            <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-verified-soft text-verified"><x-ui.icon name="send" class="size-6" /></span>
            <p class="mt-3 font-display text-display-sm text-ink-900">Thanks, we will get back to you shortly.</p>
            <x-ui.button class="mt-5" @click="hide()">Close</x-ui.button>
        </div>

        <form x-show="! sent" x-ref="form" @submit.prevent="send()" class="mt-5 space-y-4" novalidate>
            @csrf
            <div role="alert" x-show="general" class="rounded-control bg-pending-soft px-3 py-2 text-sm text-pending" x-text="general"></div>
            <div>
                <label for="inq-name" class="field-label">Your name</label>
                <input id="inq-name" name="name" type="text" required autocomplete="name" x-ref="name" x-model="form.name" class="field" :class="errors.name && 'field-error'" :aria-invalid="errors.name ? 'true' : null">
                <p class="field-message" x-show="errors.name" x-text="errors.name && errors.name[0]"></p>
            </div>
            <div>
                <label for="inq-email" class="field-label">Email</label>
                <input id="inq-email" name="email" type="email" required autocomplete="email" x-model="form.email" class="field" :class="errors.email && 'field-error'" :aria-invalid="errors.email ? 'true' : null">
                <p class="field-message" x-show="errors.email" x-text="errors.email && errors.email[0]"></p>
            </div>
            <div>
                <label for="inq-phone" class="field-label">Phone<span class="font-normal text-ink-500"> (optional)</span></label>
                <input id="inq-phone" name="phone" type="tel" autocomplete="tel" x-model="form.phone" class="field">
            </div>
            <div>
                <label for="inq-message" class="field-label">Message</label>
                <textarea id="inq-message" name="message" rows="4" required x-model="form.message" class="field" :class="errors.message && 'field-error'" :aria-invalid="errors.message ? 'true' : null"></textarea>
                <p class="field-message" x-show="errors.message" x-text="errors.message && errors.message[0]"></p>
            </div>
            <button type="submit" class="btn btn-primary w-full" :disabled="busy"><span x-text="busy ? 'Sending...' : 'Send inquiry'"></span></button>
        </form>
    </div>
</div>
