<x-app-layout>
    <x-slot name="header">Posts, reels and promos</x-slot>
    <div class="page py-8">
        <x-flash />
        <p class="mb-5 text-sm text-ink-600">For <strong class="text-ink-900">{{ $ad->title }}</strong>. Approved posts show on your listing page and in Latest activity on the home page. Reels, videos, service media posts and promos are all welcome. <a class="font-semibold text-brand-700 underline" href="{{ route('dashboard.ads.index') }}">Back to my listings</a></p>

        <div class="grid gap-6 lg:grid-cols-5">
            <form method="post" action="{{ route('dashboard.posts.store', $ad) }}" enctype="multipart/form-data" class="panel space-y-4 p-5 lg:col-span-2 lg:self-start"
                  x-data="{ type: @js(old('type', 'reel')) }">
                @csrf
                <x-ui.field name="type" label="What are you sharing?" type="select" :required="true" x-model="type">
                    @foreach (\App\Models\ListingPost::TYPES as $value => $label)<option value="{{ $value }}" @selected(old('type', 'reel') === $value)>{{ $label }}</option>@endforeach
                </x-ui.field>
                <x-ui.field name="body" label="What is new?" type="textarea" :required="true" maxlength="500" rows="3" />
                <x-ui.field name="image" label="Photo" type="file" accept=".jpg,.jpeg,.png,.webp" help="JPG, PNG or WebP, up to 2 MB." />
                <div x-show="type === 'reel' || type === 'video'">
                    <x-ui.field name="video_url" label="Reel or video link" type="url" :required="false" :show-optional="false" help="YouTube or Instagram." placeholder="https://" />
                </div>
                <x-ui.button type="submit" class="w-full">Submit for approval</x-ui.button>
            </form>

            <div class="space-y-3 lg:col-span-3">
                @forelse ($posts as $post)
                    <article class="panel flex gap-4 p-4 text-sm">
                        @if ($post->coverUrl())<img src="{{ $post->coverUrl() }}" alt="" class="size-20 shrink-0 rounded-control object-cover">@endif
                        <div class="min-w-0 flex-1">
                            <x-ui.badge>{{ $post->typeLabel() }}</x-ui.badge> <x-ui.badge :tone="['published' => 'verified', 'pending' => 'pending', 'rejected' => 'brand'][$post->status]">{{ ['published' => 'Live', 'pending' => 'In review', 'rejected' => 'Rejected'][$post->status] }}</x-ui.badge>
                            <p class="mt-1 break-words">{{ $post->body }}</p>
                            @if ($post->video_url)<a class="mt-1 block truncate text-brand-700 underline" href="{{ $post->video_url }}" target="_blank" rel="noopener nofollow">{{ $post->video_url }}</a>@endif
                        </div>
                        <form method="post" action="{{ route('dashboard.posts.destroy', [$ad, $post]) }}" x-data="confirmDelete()" @submit="press($event)" @keydown.escape="disarm()" @focusout="disarm()">
                            @csrf @method('delete')
                            <x-ui.button type="submit" variant="ghost" size="sm" ::class="armed ? '!bg-brand-600 !text-white' : '!text-brand-700'"><span x-text="armed ? 'Confirm' : 'Delete'">Delete</span></x-ui.button>
                        </form>
                    </article>
                @empty
                    <x-ui.empty-state title="No posts yet">Share a reel, a video, a service media post or a promo.</x-ui.empty-state>
                @endforelse
                {{ $posts->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
