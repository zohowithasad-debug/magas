<?php

namespace App\Http\Controllers;

use App\Models\ListingPost;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/** The playlist behind the full-screen viewer (images and videos): the chosen post, the rest from the same owner, then everyone else. */
class ReelController extends Controller
{
    public function __invoke(ListingPost $post): JsonResponse
    {
        $post = ListingPost::live()->watchable()->with('ad')->findOrFail($post->id);

        // The same person may own several listings. A listing without an account stands on its own.
        $byOwner = fn (Builder $ad) => $post->ad->user_id ? $ad->where('user_id', $post->ad->user_id) : $ad->whereKey($post->ad_id);
        $query = fn () => ListingPost::live()->watchable()->with('ad.country', 'ad.state', 'ad.city')->whereKeyNot($post->id)->latest('published_at');

        $same = $query()->whereHas('ad', $byOwner)->take(30)->get();
        $others = $query()->whereDoesntHave('ad', $byOwner)->take(20)->get();

        $items = collect([$post->load('ad.country', 'ad.state', 'ad.city')])->concat($same)->concat($others);

        return response()->json([
            'ownCount' => $same->count() + 1,
            'items' => $items->map(fn (ListingPost $item) => [
                'id' => $item->id,
                'adId' => $item->ad_id,
                'name' => $item->ad->title,
                'url' => $item->ad->url(),
                'body' => $item->headline(),
                'embed' => $item->embedUrl(),
                'image' => $item->coverUrl(),
                'vertical' => $item->isVertical(),
            ]),
        ]);
    }
}
