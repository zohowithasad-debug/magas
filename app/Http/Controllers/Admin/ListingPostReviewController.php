<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ListingPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ListingPostReviewController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), ['published', 'rejected'], true) ? $request->query('status') : 'pending';

        return view('admin.posts.index', [
            'status' => $status,
            'posts' => ListingPost::with('ad')->where('status', $status)->latest()->paginate(15)->withQueryString(),
        ]);
    }

    public function update(Request $request, ListingPost $post): RedirectResponse
    {
        $status = $request->validate(['status' => 'required|in:published,rejected'])['status'];
        $post->update(['status' => $status, 'published_at' => $status === 'published' ? now() : null]);

        return back()->with('status', $status === 'published' ? 'Post approved.' : 'Post rejected.');
    }
}
