<x-app-layout>
    <x-slot name="header">Service media activity</x-slot>
    <div class="page py-8">
        <x-flash />
        <div class="mb-5 flex flex-wrap gap-2 text-sm">
            @foreach (['pending' => 'Waiting', 'published' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
                <a href="{{ route('admin.posts.index', ['status' => $key]) }}" @if ($status === $key) aria-current="page" @endif class="tab {{ $status === $key ? 'is-active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>

        <div class="space-y-3">
            @forelse ($posts as $post)
                <article class="panel flex flex-wrap items-start gap-4 p-5 text-sm">
                    @if ($post->coverUrl())<img src="{{ $post->coverUrl() }}" alt="" class="size-24 shrink-0 rounded-control object-cover">@endif
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-ink-900">{{ $post->ad->title }} <x-ui.badge>{{ $post->typeLabel() }}</x-ui.badge></p>
                        <p class="text-xs text-ink-500">{{ $post->created_at->diffForHumans() }}</p>
                        <p class="mt-2 max-w-prose break-words font-medium">{{ $post->headline() }}</p>
                        @if ($post->type === 'article')<p class="mt-1 max-w-prose whitespace-pre-line break-words text-ink-700">{{ \Illuminate\Support\Str::limit($post->body, 600) }}</p>@endif
                        @if ($post->video_url)<a class="mt-1 block break-all text-brand-700 underline" href="{{ $post->video_url }}" target="_blank" rel="noopener nofollow">{{ $post->video_url }}</a>@endif
                    </div>
                    <form method="post" action="{{ route('admin.posts.update', $post) }}" class="flex gap-2">
                        @csrf @method('patch')
                        @if ($post->status !== 'published')<x-ui.button type="submit" size="sm" name="status" value="published">Approve</x-ui.button>@endif
                        @if ($post->status !== 'rejected')<x-ui.button type="submit" variant="secondary" size="sm" name="status" value="rejected">Reject</x-ui.button>@endif
                    </form>
                </article>
            @empty
                <x-ui.empty-state title="Nothing here" />
            @endforelse
        </div>
        <div class="mt-6">{{ $posts->links() }}</div>
    </div>
</x-app-layout>
