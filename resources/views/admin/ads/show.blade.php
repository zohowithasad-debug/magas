<x-app-layout>
    <x-slot name="header">Review: {{ $ad->title }}</x-slot>
    <div class="page py-8">
        <div class="grid max-w-5xl gap-8 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <x-flash />
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.badge>{{ $ad->typeLabel() }}</x-ui.badge>
                    <x-ui.badge :tone="['published' => 'verified', 'pending' => 'pending', 'rejected' => 'brand'][$ad->status] ?? 'neutral'">{{ ucfirst($ad->status) }}</x-ui.badge>
                </div>
                <p class="mt-3 text-sm text-ink-600">{{ collect([$ad->category?->name, $ad->city?->name, $ad->country->name])->filter()->implode(', ') }}. Submitted by {{ $ad->user?->email ?? 'an unknown user' }}.</p>
                @if ($ad->rejection_reason)<x-ui.alert tone="error" class="mt-4">Rejected: {{ $ad->rejection_reason }}</x-ui.alert>@endif
                <div class="panel mt-5 whitespace-pre-line p-5 leading-7">{{ $ad->description }}</div>
                <dl class="mt-5 grid gap-3 text-sm sm:grid-cols-3">
                    <div><dt class="text-ink-500">Email</dt><dd>{{ $ad->contact_email ?: 'None' }}</dd></div>
                    <div><dt class="text-ink-500">Phone</dt><dd>{{ $ad->contact_phone ?: 'None' }}</dd></div>
                    <div><dt class="text-ink-500">Website</dt><dd>{{ $ad->website ?: 'None' }}</dd></div>
                </dl>
                <x-ui.button variant="ghost" size="sm" :href="route('admin.ads.index')" class="mt-6">Back to the queue</x-ui.button>
            </div>

            <aside class="space-y-4 lg:self-start">
                <x-ui.card>
                    <h2 class="text-display-sm">Approve</h2>
                    <p class="mt-1 text-sm text-ink-600">The listing becomes public right away.</p>
                    <form method="post" action="{{ route('admin.ads.approve', $ad) }}" class="mt-4">@csrf @method('patch')<x-ui.button type="submit" class="w-full">Approve and publish</x-ui.button></form>
                </x-ui.card>
                <x-ui.card>
                    <h2 class="text-display-sm">Reject</h2>
                    <form method="post" action="{{ route('admin.ads.reject', $ad) }}" class="mt-3 space-y-3">@csrf @method('patch')
                        <x-ui.field name="rejection_reason" label="Reason shown to the owner" type="textarea" :required="true" rows="3" />
                        <x-ui.button type="submit" variant="danger" class="w-full">Reject listing</x-ui.button>
                    </form>
                </x-ui.card>
            </aside>
        </div>
    </div>
</x-app-layout>
