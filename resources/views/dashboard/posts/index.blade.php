<x-app-layout>
    <x-slot name="header">Service media activity</x-slot>
    <div class="page py-8">
        <x-flash />
        <p class="mb-5 text-sm text-ink-600">For <strong class="text-ink-900">{{ $ad->title }}</strong>. Approved images, videos and articles show in Service Media Activity on your listing page and in Latest activity on the home page. <a class="font-semibold text-brand-700 underline" href="{{ route('dashboard.ads.index') }}">Back to my listings</a></p>

        <div class="grid gap-6 lg:grid-cols-5">
            <form method="post" action="{{ route('dashboard.posts.store', $ad) }}" enctype="multipart/form-data" class="panel space-y-4 p-5 lg:col-span-2 lg:self-start"
                  x-data="{ type: @js(old('type', 'image')) }">
                @csrf
                <x-ui.field name="type" label="Select media type" type="select" :required="true" x-model="type">
                    @foreach (\App\Models\ListingPost::TYPES as $value => $label)<option value="{{ $value }}" @selected(old('type', 'image') === $value)>{{ $label }}s</option>@endforeach
                </x-ui.field>
                <x-ui.field name="title" label="Title" :required="true" maxlength="150" :show-optional="false" placeholder="Give your post a title" />
                <div x-show="type === 'image'">
                    <x-ui.field name="image" label="Select image" type="file" accept=".jpg,.jpeg,.png,.webp" :show-optional="false" help="JPG, PNG or WebP, up to 2 MB. Best at 1080 × 1080 pixels." />
                </div>
                <div x-show="type === 'video'">
                    <x-ui.field name="video_url" label="Video link" type="url" :show-optional="false" help="A YouTube or Instagram link. Reels and Shorts work too." placeholder="https://" />
                </div>
                <div x-show="type === 'article'">
                    <x-ui.field name="body" label="Article content" type="textarea" :show-optional="false" maxlength="5000" rows="6" />
                </div>
                <x-ui.button type="submit" class="w-full">Upload for approval</x-ui.button>
            </form>

            <div class="space-y-3 lg:col-span-3">
                @forelse ($posts as $post)
                    <article class="panel flex gap-4 p-4 text-sm">
                        @if ($post->coverUrl())<img src="{{ $post->coverUrl() }}" alt="" class="size-20 shrink-0 rounded-control object-cover">@endif
                        <div class="min-w-0 flex-1">
                            <x-ui.badge>{{ $post->typeLabel() }}</x-ui.badge> <x-ui.badge :tone="['published' => 'verified', 'pending' => 'pending', 'rejected' => 'brand'][$post->status]">{{ ['published' => 'Live', 'pending' => 'In review', 'rejected' => 'Rejected'][$post->status] }}</x-ui.badge>
                            <p class="mt-1 break-words font-medium">{{ $post->headline() }}</p>
                            @if ($post->video_url)<a class="mt-1 block truncate text-brand-700 underline" href="{{ $post->video_url }}" target="_blank" rel="noopener nofollow">{{ $post->video_url }}</a>@endif
                        </div>
                        <form method="post" action="{{ route('dashboard.posts.destroy', [$ad, $post]) }}" x-data="confirmDelete()" @submit="press($event)" @keydown.escape="disarm()" @focusout="disarm()">
                            @csrf @method('delete')
                            <x-ui.button type="submit" variant="ghost" size="sm" ::class="armed ? '!bg-brand-600 !text-white' : '!text-brand-700'"><span x-text="armed ? 'Confirm' : 'Delete'">Delete</span></x-ui.button>
                        </form>
                    </article>
                @empty
                    <x-ui.empty-state title="No posts yet">Share an image, a video or an article.</x-ui.empty-state>
                @endforelse
                {{ $posts->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
