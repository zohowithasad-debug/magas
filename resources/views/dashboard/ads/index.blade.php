<x-app-layout>
    <x-slot name="header">My listings</x-slot>
    <div class="page py-8">
        <x-flash />

        <div class="mb-5 flex flex-wrap items-center gap-2 text-sm">
            @foreach (['all' => 'All', 'published' => 'Live', 'pending' => 'In review', 'rejected' => 'Rejected'] as $key => $label)
                @php $n = $key === 'all' ? $counts->sum() : ($counts[$key] ?? 0); @endphp
                <a href="{{ route('dashboard.ads.index', array_filter(['status' => $key === 'all' ? null : $key, 'q' => request('q')])) }}" @if ($status === $key) aria-current="page" @endif
                   class="tab {{ $status === $key ? 'is-active' : '' }}">{{ $label }} ({{ $n }})</a>
            @endforeach
            <form method="get" class="ms-auto flex gap-2" role="search" aria-label="Search my listings">
                @if ($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
                <label class="sr-only" for="my-q">Search my listings</label>
                <input id="my-q" name="q" value="{{ request('q') }}" placeholder="Search my listings" class="field !py-1.5 text-sm">
            </form>
            <x-ui.button size="sm" :href="route('dashboard.ads.create')">New listing</x-ui.button>
        </div>

        @if ($ads->isEmpty())
            @if ($status === 'all' && ! request('q'))
                <x-ui.empty-state title="You have no listings yet" action="Create your first listing" :href="route('dashboard.ads.create')">New listings are reviewed before they appear on the site.</x-ui.empty-state>
            @else
                <x-ui.empty-state title="No listings match">Try another status, or <a class="font-semibold text-brand-700 underline" href="{{ route('dashboard.ads.index') }}">show all your listings</a>.</x-ui.empty-state>
            @endif
        @else
            <div class="panel relative overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-ink-200 bg-ink-50 text-ink-600"><tr>
                        <th class="px-4 py-3 text-start font-semibold">Listing</th>
                        <th class="px-4 py-3 text-start font-semibold">Status</th>
                        <th class="px-4 py-3 text-end font-semibold">Views</th>
                        <th class="px-4 py-3 text-end font-semibold">Enquiries</th>
                        <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                    </tr></thead>
                    <tbody class="divide-y divide-ink-100">
                    @foreach ($ads as $ad)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium text-ink-900">{{ $ad->title }}</p>
                                <p class="text-xs text-ink-500">{{ $ad->typeLabel() }}@if ($ad->requiresPayment() && $ad->paid_until), paid until {{ $ad->paid_until->format('j M Y') }}@endif</p>
                            </td>
                            <td class="px-4 py-3">
                                <x-ui.badge :tone="['published' => 'verified', 'pending' => 'pending', 'rejected' => 'brand'][$ad->status] ?? 'neutral'">{{ ['published' => 'Live', 'pending' => 'In review', 'rejected' => 'Rejected'][$ad->status] ?? ucfirst($ad->status) }}</x-ui.badge>
                                @if ($ad->requiresPayment() && ! $ad->isPaid())<x-ui.badge tone="pending" class="ms-1">Unpaid</x-ui.badge>@endif
                                @if ($ad->rejection_reason)<p class="mt-1 max-w-xs text-xs text-brand-700">{{ $ad->rejection_reason }}</p>@endif
                            </td>
                            <td class="px-4 py-3 text-end tabular-nums">{{ number_format($ad->views) }}</td>
                            <td class="px-4 py-3 text-end tabular-nums">@if ($ad->enquiries_count)<a class="font-semibold text-brand-700 underline" href="{{ route('dashboard.enquiries.index', ['filter' => 'all']) }}">{{ $ad->enquiries_count }}</a>@else 0 @endif</td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1.5">
                                    @if ($ad->requiresPayment() && ! $ad->isPaid())
                                        <x-ui.button size="sm" :href="route('checkout.show', ['product' => 'sme-listing', 'ad' => $ad->id])">Pay to publish</x-ui.button>
                                    @endif
                                    @if ($ad->status === 'published')<x-ui.button variant="ghost" size="sm" :href="$ad->url()">View live</x-ui.button>@endif
                                    @if ($ad->status === 'published' && $ad->canPost())<x-ui.button variant="ghost" size="sm" :href="route('dashboard.posts.index', $ad)">Posts</x-ui.button>@endif
                                    <x-ui.button variant="ghost" size="sm" :href="route('dashboard.ads.edit', $ad)">Edit</x-ui.button>
                                    <form method="post" action="{{ route('dashboard.ads.destroy', $ad) }}" class="relative" x-data="confirmDelete()" @submit="press($event)" @keydown.escape="disarm()" @focusout="disarm()">
                                        @csrf @method('delete')
                                        <x-ui.button type="submit" variant="ghost" size="sm" ::class="armed ? '!bg-brand-600 !text-white' : '!text-brand-700'" class="whitespace-nowrap"><span x-text="armed ? 'Confirm' : 'Delete'">Delete</span></x-ui.button>
                                        <span class="sr-only" aria-live="assertive" x-text="armed ? 'Press delete again to confirm. This cannot be undone.' : ''"></span>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-6">{{ $ads->links() }}</div>
        @endif
    </div>
</x-app-layout>
