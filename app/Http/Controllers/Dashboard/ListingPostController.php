<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\ListingPost;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ListingPostController extends Controller
{
    public function index(Request $request, Ad $ad): View
    {
        $this->authorizeOwner($request, $ad);

        return view('dashboard.posts.index', ['ad' => $ad, 'posts' => $ad->posts()->latest()->paginate(10)]);
    }

    public function store(Request $request, Ad $ad): RedirectResponse
    {
        $this->authorizeOwner($request, $ad);

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(ListingPost::TYPES))],
            'title' => 'required|string|max:150',
            'image' => ['nullable', 'required_if:type,image', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=5000,max_height=5000'],
            'body' => 'nullable|required_if:type,article|string|max:5000',
            'video_url' => ['nullable', 'required_if:type,video', 'string', 'max:255', function (string $attribute, mixed $value, Closure $fail): void {
                if (! preg_match(ListingPost::YOUTUBE_PATTERN, $value) && ! preg_match(ListingPost::INSTAGRAM_PATTERN, $value)) {
                    $fail('Paste a YouTube or Instagram link, starting with https://');
                }
            }],
        ]);

        $ad->posts()->create([
            'type' => $data['type'],
            'title' => $data['title'],
            'body' => $data['type'] === 'article' ? $data['body'] : null,
            'video_url' => $data['type'] === 'video' ? $data['video_url'] : null,
            'image' => $data['type'] === 'image' ? $request->file('image')->store('posts', 'public') : null,
            'status' => 'pending',
        ]);

        return back()->with('status', 'Submitted. It will appear once approved.');
    }

    public function destroy(Request $request, Ad $ad, ListingPost $post): RedirectResponse
    {
        $this->authorizeOwner($request, $ad);
        $post->deleteImage();
        $post->delete();

        return back()->with('status', 'Post deleted.');
    }

    private function authorizeOwner(Request $request, Ad $ad): void
    {
        abort_unless($ad->user_id === $request->user()->id && $ad->canPost(), 403);
    }
}
