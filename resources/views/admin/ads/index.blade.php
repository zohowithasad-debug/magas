<x-app-layout>
    <x-slot name="header">Review listings</x-slot>
    <div class="page py-8">
        <x-flash />
        <div class="mb-5 flex flex-wrap gap-2 text-sm">
            @foreach (['pending' => 'Pending', 'published' => 'Published', 'rejected' => 'Rejected', 'all' => 'All'] as $s => $label)
                <a href="{{ route('admin.ads.index', ['status' => $s]) }}" @if ($status === $s) aria-current="page" @endif
                   class="tab {{ $status === $s ? 'is-active' : '' }}">{{ $label }}@if ($s !== 'all') ({{ $counts[$s] ?? 0 }})@endif</a>
            @endforeach
        </div>

        @if ($ads->isEmpty())
            <x-ui.empty-state title="Nothing to review here" />
        @else
            <div class="panel relative overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-ink-200 bg-ink-50 text-ink-600"><tr>
                        @foreach (['Title', 'Type', 'Owner', 'Location', 'Status'] as $h)<th class="px-4 py-3 text-start font-semibold">{{ $h }}</th>@endforeach
                        <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                    </tr></thead>
                    <tbody class="divide-y divide-ink-100">
                    @foreach ($ads as $ad)
                        <tr>
                            <td class="px-4 py-3"><a href="{{ route('admin.ads.show', $ad) }}" class="font-medium text-ink-900 underline decoration-ink-300 hover:decoration-brand-500">{{ $ad->title }}</a></td>
                            <td class="px-4 py-3">{{ $ad->typeLabel() }}</td>
                            <td class="px-4 py-3">{{ $ad->user?->email ?? 'No owner' }}</td>
                            <td class="px-4 py-3">{{ collect([$ad->city?->name, $ad->country->name])->filter()->implode(', ') }}</td>
                            <td class="px-4 py-3"><x-ui.badge :tone="['published' => 'verified', 'pending' => 'pending', 'rejected' => 'brand'][$ad->status] ?? 'neutral'">{{ ucfirst($ad->status) }}</x-ui.badge>@if ($ad->requiresPayment() && ! $ad->isPaid())<x-ui.badge tone="pending" class="ms-1">Unpaid</x-ui.badge>@endif</td>
                            <td class="px-4 py-3 text-end">
                                @if ($ad->status !== 'published')
                                    <form method="post" action="{{ route('admin.ads.approve', $ad) }}">@csrf @method('patch')<x-ui.button type="submit" size="sm">Approve</x-ui.button></form>
                                @endif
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
