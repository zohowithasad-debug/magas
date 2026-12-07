<?php

namespace Database\Seeders;

use App\Models\Ad;
use App\Models\ListingPost;
use Illuminate\Database\Seeder;

/** Sample updates so the demo home page shows what "Latest activity" looks like. */
class ListingPostSeeder extends Seeder
{
    /** Public YouTube Shorts used as placeholders: [video id, caption crediting the channel]. */
    private const SAMPLES = [
        ['HvO6ZOtf4Vs', 'Three marketing tips for small businesses. Video: SiteGround.'],
        ['PbWV0cKJibM', 'Content idea: show what happens behind the scenes. Video: Carlos Gil.'],
        ['q-f_3Yf6LJQ', 'Handling small business taxes. Video: ADP.'],
        ['XfxHtu6ZtfM', 'Digital marketing ideas for small businesses. Video: Digital Resource.'],
        ['D9JPE1h8kPQ', 'A tip for new business owners. Video: Joe Amato.'],
        ['CznAOV9LuQk', 'One tip for growing a small business. Video: John Assaraf.'],
        ['MaglHbD772o', 'Be prepared when starting a new business. Video: Side Hustle Professional.'],
        ['IgEopyRyckg', 'Digital marketing basics for beginners. Video: Skillfloor.'],
    ];

    public function run(): void
    {
        if (ListingPost::exists()) {
            return;
        }

        $ads = Ad::published()->whereIn('type', ['sme', 'pro_premium', 'pro_standard'])->latest('updated_at')->take(4)->get();

        // The first two listings get three reels each, so the viewer has something to page through.
        $owners = [0, 1, 0, 1, 0, 1, 2, 3];

        foreach (self::SAMPLES as $i => [$videoId, $caption]) {
            $ad = $ads->get($owners[$i]) ?? $ads->first();
            if (! $ad) {
                return;
            }
            ListingPost::create(['ad_id' => $ad->id, 'body' => $caption, 'video_url' => "https://www.youtube.com/shorts/{$videoId}", 'status' => 'published', 'published_at' => now()->subHours($i * 5 + 2)]);
        }
    }
}
