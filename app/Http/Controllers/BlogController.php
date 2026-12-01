<?php

namespace App\Http\Controllers;

use App\Models\Post;

class BlogController extends Controller
{
    public function index(string $kind = 'blog')
    {
        return view('blog.index', [
            'posts' => Post::where('status', 'published')->where('kind', $kind)->latest('published_at')->paginate(9),
            'kind' => $kind,
            'title' => $kind === 'whitepaper' ? 'Whitepapers and PR' : 'Blogs',
            'lead' => $kind === 'whitepaper'
                ? 'Publications from professionals, innovators and PR teams.'
                : 'Practical guides for starting and growing a business in India and the GCC.',
        ]);
    }

    public function show(Post $post)
    {
        $related = Post::where('status', 'published')
            ->where('kind', $post->kind)
            ->whereKeyNot($post->id)
            ->latest('published_at')
            ->limit(3)
            ->get();

        return view('blog.show', ['post' => $post->load('category'), 'related' => $related, 'title' => $post->title]);
    }
}
