<x-app-layout>
    <x-slot name="header">Enquiries</x-slot>
    <div class="page py-8" x-init="$store.inbox.unread = {{ $unread }}">
        <x-flash />
        <div class="mb-5 flex flex-wrap items-center gap-2 text-sm">
            <a href="{{ route('dashboard.enquiries.index') }}" @if ($filter === 'unread') aria-current="page" @endif class="tab {{ $filter === 'unread' ? 'is-active' : '' }}"><span>Unread (<span x-text="$store.inbox.unread" class="tabular-nums">{{ $unread }}</span>)</span></a>
            <a href="{{ route('dashboard.enquiries.index', ['filter' => 'all']) }}" @if ($filter === 'all') aria-current="page" @endif class="tab {{ $filter === 'all' ? 'is-active' : '' }}">All</a>
            {{-- Works with JavaScript (instant) and without it (normal form post) --}}
            <form method="post" action="{{ route('dashboard.enquiries.read-all') }}" class="ms-auto" x-data="markAllRead(@js(route('dashboard.enquiries.read-all')))" @submit.prevent="run()" x-show="$store.inbox.unread > 0" @if (! $unread) style="display: none" @endif>
                @csrf<x-ui.button type="submit" variant="ghost" size="sm">Mark all as read</x-ui.button>
            </form>
        </div>

        <div class="space-y-3">
            @forelse ($enquiries as $e)
                <article class="panel p-5 text-sm transition-colors duration-150" :class="read ? 'bg-ink-50' : ''"
                         x-data="enquiry({{ $e->owner_read_at ? 'true' : 'false' }}, @js(route('dashboard.enquiries.toggle', $e)))" @inbox-all-read.window="read = true">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="flex items-center gap-2">
                                <span class="size-2 rounded-full bg-brand-500 transition-opacity duration-150" :class="read ? 'opacity-0' : 'opacity-100'" aria-hidden="true"></span>
                                <strong class="text-ink-900">{{ $e->name }}</strong>
                                <span class="sr-only" x-text="read ? 'Read' : 'Unread'">{{ $e->owner_read_at ? 'Read' : 'Unread' }}</span>
                            </p>
                            <p class="mt-1 text-xs text-ink-500">{{ $e->created_at->format('j M Y, H:i') }} about <a class="underline" href="{{ $e->leadable?->url() }}">{{ $e->leadable?->title }}</a></p>
                        </div>
                        <form method="post" action="{{ route('dashboard.enquiries.toggle', $e) }}" @submit.prevent="toggle()">@csrf @method('patch')
                            <x-ui.button type="submit" variant="ghost" size="sm"><span x-text="read ? 'Mark as unread' : 'Mark as read'">{{ $e->owner_read_at ? 'Mark as unread' : 'Mark as read' }}</span></x-ui.button>
                        </form>
                    </div>
                    <p class="mt-3 max-w-prose whitespace-pre-line text-ink-800">{{ $e->message }}</p>
                    <p class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-1">
                        <a class="inline-flex items-center gap-1.5 font-semibold text-brand-700 underline" href="mailto:{{ $e->email }}?subject={{ rawurlencode('Re: '.$e->leadable?->title) }}"><x-ui.icon name="mail" class="size-4" />{{ $e->email }}</a>
                        @if ($e->phone)<a class="inline-flex items-center gap-1.5" href="tel:{{ preg_replace('/\s+/', '', $e->phone) }}"><x-ui.icon name="phone" class="size-4" />{{ $e->phone }}</a>@endif
                    </p>
                    <p x-show="error" x-cloak role="alert" class="mt-3 text-xs font-medium text-brand-700">Could not save that change. It has been undone, so try again.</p>
                </article>
            @empty
                <x-ui.empty-state :title="$filter === 'unread' ? 'You are all caught up' : 'No enquiries yet'">
                    @if ($filter === 'unread')No unread enquiries. <a class="font-semibold text-brand-700 underline" href="{{ route('dashboard.enquiries.index', ['filter' => 'all']) }}">See all enquiries</a>.@else Enquiries sent through your listings appear here.@endif
                </x-ui.empty-state>
            @endforelse
        </div>
        <div class="mt-6">{{ $enquiries->links() }}</div>
    </div>
</x-app-layout>
