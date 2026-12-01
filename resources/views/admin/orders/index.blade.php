<x-app-layout>
    <x-slot name="header">Orders</x-slot>
    <div class="page py-8">
        <div class="mb-5 grid gap-3 sm:grid-cols-3">
            @forelse ($revenue as $currency => $cents)
                <x-ui.card><p class="text-sm text-ink-600">Paid revenue</p><p class="font-display text-display-md">{{ $currency }} {{ number_format($cents / 100, 2) }}</p></x-ui.card>
            @empty
                <x-ui.card><p class="text-sm text-ink-600">Paid revenue</p><p class="font-display text-display-md">0</p></x-ui.card>
            @endforelse
        </div>
        <div class="mb-5 flex flex-wrap gap-2 text-sm">
            @foreach (['paid' => 'Paid', 'pending' => 'Pending', 'failed' => 'Failed', 'all' => 'All'] as $s => $label)
                <a href="{{ route('admin.orders.index', ['status' => $s]) }}" @if ($status === $s) aria-current="page" @endif class="tab {{ $status === $s ? 'is-active' : '' }}">{{ $label }}@if ($s !== 'all') ({{ $counts[$s] ?? 0 }})@endif</a>
            @endforeach
        </div>
        @if ($orders->isEmpty())
            <x-ui.empty-state title="No orders here" />
        @else
            <div class="panel relative overflow-x-auto"><table class="w-full text-sm">
                <thead class="border-b border-ink-200 bg-ink-50 text-ink-600"><tr>@foreach (['Date', 'Buyer', 'Item', 'Amount', 'Status', 'Gateway'] as $h)<th class="px-4 py-3 text-start font-semibold">{{ $h }}</th>@endforeach</tr></thead>
                <tbody class="divide-y divide-ink-100">
                @foreach ($orders as $o)
                    <tr><td class="px-4 py-3">{{ $o->created_at->format('j M Y H:i') }}</td><td class="px-4 py-3">{{ $o->user->email }}</td><td class="px-4 py-3">{{ $o->product->name }}</td><td class="px-4 py-3">{{ $o->amountFormatted() }}</td>
                        <td class="px-4 py-3"><x-ui.badge :tone="['paid' => 'verified', 'pending' => 'pending', 'failed' => 'brand'][$o->status] ?? 'neutral'">{{ ucfirst($o->status) }}</x-ui.badge></td><td class="px-4 py-3">{{ $o->gateway }}</td></tr>
                @endforeach
                </tbody></table></div>
            <div class="mt-6">{{ $orders->links() }}</div>
        @endif
    </div>
</x-app-layout>
