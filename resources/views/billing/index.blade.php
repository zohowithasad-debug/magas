<x-app-layout>
    <x-slot name="header">Billing</x-slot>
    <div class="page py-8">
        <x-flash />
        <x-ui.card class="mb-6">
            <h2 class="text-display-sm">Your plan: {{ ucfirst($user->currentPlan()) }}</h2>
            <p class="mt-1 text-sm text-ink-600">@if ($user->currentPlan() === 'standard')You are on the free Standard plan.@else Valid until {{ $user->plan_expires_at->format('j F Y') }}.@endif</p>
            <x-ui.button size="sm" variant="secondary" :href="url('advertising-products')" class="mt-4">See plans</x-ui.button>
        </x-ui.card>

        @if ($adBanner)
            <a href="{{ url('advertising-products') }}" class="panel panel-lift mb-6 block overflow-hidden" aria-label="Advertise on the MAGAS homepage. See advertising plans.">
                <img src="{{ asset($adBanner['image']) }}" width="{{ $adBanner['w'] }}" height="{{ $adBanner['h'] }}" alt="{{ $adBanner['alt'] }}" loading="lazy" decoding="async" class="h-auto w-full">
            </a>
        @endif

        @if ($orders->isEmpty())
            <x-ui.empty-state title="No orders yet" action="See plans and products" :href="url('advertising-products')" />
        @else
            <div class="panel relative overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-ink-200 bg-ink-50 text-ink-600"><tr>
                        @foreach (['Date', 'Item', 'Amount', 'Status'] as $h)<th class="px-4 py-3 text-start font-semibold">{{ $h }}</th>@endforeach<th class="px-4 py-3"></th>
                    </tr></thead>
                    <tbody class="divide-y divide-ink-100">
                    @foreach ($orders as $o)
                        <tr>
                            <td class="px-4 py-3">{{ $o->created_at->format('j M Y') }}</td>
                            <td class="px-4 py-3 font-medium text-ink-900">{{ $o->product->name }}</td>
                            <td class="px-4 py-3">{{ $o->amountFormatted() }}</td>
                            <td class="px-4 py-3"><x-ui.badge :tone="['paid' => 'verified', 'pending' => 'pending', 'failed' => 'brand'][$o->status] ?? 'neutral'">{{ ucfirst($o->status) }}</x-ui.badge></td>
                            <td class="px-4 py-3 text-end"><x-ui.button variant="ghost" size="sm" :href="route('billing.show', $o)">Receipt</x-ui.button></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-6">{{ $orders->links() }}</div>
        @endif
    </div>
</x-app-layout>
