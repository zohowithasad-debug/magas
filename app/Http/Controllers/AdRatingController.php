<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use Illuminate\Http\Request;

class AdRatingController extends Controller
{
    /** A signed-in visitor rates an SME or PRO listing from 1 to 5 stars. Rating again changes their rating. */
    public function store(Request $request, Ad $ad)
    {
        abort_unless($ad->status === 'published' && $ad->isRateable(), 404);
        abort_if($ad->user_id === $request->user()->id, 403, 'You cannot rate your own listing.');

        $data = $request->validate(['stars' => 'required|integer|between:1,5']);

        $ad->ratings()->updateOrCreate(['user_id' => $request->user()->id], ['stars' => $data['stars']]);
        $ad->recalculateRating();

        return back()->with('rating_status', 'Thanks, your rating was saved.');
    }
}
