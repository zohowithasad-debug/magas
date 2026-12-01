<x-public-layout title="Confirm your order">
    <div class="mx-auto max-w-lg">
        <x-ui.page-heading title="Confirm your order" />
        <x-flash />
        <div class="panel divide-y divide-ink-100">
            <div class="flex items-start justify-between gap-4 p-5">
                <div>
                    <p class="font-semibold">{{ $product->name }}</p>
                    @if ($ad)<p class="text-sm text-ink-600">For: {{ $ad->title }}</p>@endif
                    <p class="text-sm text-ink-600">{{ $product->period_months }} months</p>
                </div>
                <p class="font-display text-display-md">{{ $product->priceFormatted() }}</p>
            </div>
            <div class="flex items-center justify-between p-5 text-sm"><span class="text-ink-600">Total today</span><strong class="text-lg">{{ $product->priceFormatted() }}</strong></div>
        </div>
        <form method="post" action="{{ route('checkout.store', $product) }}" class="mt-6">
            @csrf
            @if ($ad)<input type="hidden" name="ad" value="{{ $ad->id }}">@endif
            <x-ui.button type="submit" class="w-full">Continue to payment</x-ui.button>
        </form>
        <p class="mt-3 text-center text-xs text-ink-500">Taxes are not included. You will be able to review your receipt in Billing.</p>
    </div>
</x-public-layout>
