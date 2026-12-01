@php $tone = ['paid' => 'verified', 'pending' => 'pending', 'failed' => 'brand', 'cancelled' => 'neutral'][$order->status] ?? 'neutral'; @endphp
<x-app-layout>
    <x-slot name="header">Receipt</x-slot>
    <div class="page py-8"><div class="max-w-xl">
        <x-flash />
        <div class="panel p-6">
            <div class="flex items-center justify-between"><p class="text-sm text-ink-600">Order {{ $order->reference }}</p><x-ui.badge :tone="$tone">{{ ucfirst($order->status) }}</x-ui.badge></div>
            <p class="mt-3 text-display-sm font-display">{{ $order->product->name }}</p>
            @if ($order->orderable)<p class="text-sm text-ink-600">For: {{ $order->orderable->title }}</p>@endif
            <dl class="mt-5 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-ink-600">Amount</dt><dd class="font-semibold">{{ $order->amountFormatted() }}</dd></div>
                <div class="flex justify-between"><dt class="text-ink-600">Ordered</dt><dd>{{ $order->created_at->format('j F Y, H:i') }}</dd></div>
                @if ($order->paid_at)<div class="flex justify-between"><dt class="text-ink-600">Paid</dt><dd>{{ $order->paid_at->format('j F Y, H:i') }}</dd></div>@endif
                @if ($order->expires_at)<div class="flex justify-between"><dt class="text-ink-600">Valid until</dt><dd>{{ $order->expires_at->format('j F Y') }}</dd></div>@endif
                @if ($order->gateway_ref)<div class="flex justify-between"><dt class="text-ink-600">Payment reference</dt><dd class="font-mono text-xs">{{ $order->gateway_ref }}</dd></div>@endif
            </dl>
            @if ($order->status === 'pending')<x-ui.button :href="route('pay.test', $order)" class="mt-6 w-full">Continue to payment</x-ui.button>@endif
            @if ($order->status === 'failed')<x-ui.button :href="route('checkout.show', array_filter(['product' => $order->product->code, 'ad' => $order->orderable_id]))" class="mt-6 w-full">Try again</x-ui.button>@endif
        </div>
        <x-ui.button variant="ghost" size="sm" :href="route('billing.index')" class="mt-4">Back to billing</x-ui.button>
    </div></div>
</x-app-layout>
