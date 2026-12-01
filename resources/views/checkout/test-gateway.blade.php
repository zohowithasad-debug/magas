<x-public-layout title="Test payment">
    <div class="mx-auto max-w-lg">
        <x-ui.alert tone="warning" class="mb-6"><strong>Test gateway.</strong> No real money moves. This page exists only on your local machine.</x-ui.alert>
        <div class="panel p-6">
            <p class="text-sm text-ink-600">Order {{ $order->reference }}</p>
            <p class="mt-1 font-semibold">{{ $order->product->name }}</p>
            <p class="mt-3 font-display text-display-lg">{{ $order->amountFormatted() }}</p>
            <div class="mt-6 flex gap-3">
                <form method="post" action="{{ route('pay.test.pay', $order) }}" class="flex-1">@csrf<x-ui.button type="submit" class="w-full">Pay {{ $order->amountFormatted() }}</x-ui.button></form>
                <form method="post" action="{{ route('pay.test.fail', $order) }}">@csrf<x-ui.button type="submit" variant="secondary">Decline</x-ui.button></form>
            </div>
        </div>
    </div>
</x-public-layout>
