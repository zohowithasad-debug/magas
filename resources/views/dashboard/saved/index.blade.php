<x-app-layout>
    <x-slot name="header">Saved listings</x-slot>
    <div class="page py-8">
        <x-flash />
        @if ($ads->isEmpty())
            <x-ui.empty-state title="Nothing saved yet" action="Browse SMEs" :href="url('sme')">Use Favorite on any listing to keep it here.</x-ui.empty-state>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($ads as $ad)
                    <div class="flex flex-col gap-2" x-data="removable(@js(route('ads.favorite', $ad)))" x-show="! gone"
                         x-transition:leave="menu-leave" x-transition:leave-start="menu-shown" x-transition:leave-end="menu-hidden">
                        <x-ui.listing-card :ad="$ad" class="flex-1" />
                        <form method="post" action="{{ route('ads.favorite', $ad) }}" @submit.prevent="remove()">@csrf
                            <x-ui.button type="submit" variant="ghost" size="sm" class="w-full"><span x-text="busy ? 'Removing' : 'Remove from saved'">Remove from saved</span></x-ui.button>
                            <p x-show="error" x-cloak role="alert" class="mt-1 text-center text-xs font-medium text-brand-700">Could not remove it. Try again.</p>
                        </form>
                    </div>
                @endforeach
            </div>
            <div class="mt-6">{{ $ads->links() }}</div>
        @endif
    </div>
</x-app-layout>
