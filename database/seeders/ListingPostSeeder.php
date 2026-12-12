<?php

namespace Database\Seeders;

use App\Models\Ad;
use App\Models\ListingPost;
use Illuminate\Database\Seeder;

/** Sample updates (videos, images and articles) so the demo shows what "Latest activity" looks like. */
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

        $ads = Ad::published()->whereIn('type', Ad::POSTING_TYPES)->latest('updated_at')->take(4)->get();

        // The first two listings get three reels each, so the viewer has something to page through.
        $owners = [0, 1, 0, 1, 0, 1, 2, 3];

        foreach (self::SAMPLES as $i => [$videoId, $caption]) {
            $ad = $ads->get($owners[$i]) ?? $ads->first();
            if (! $ad) {
                return;
            }
            ListingPost::create(['ad_id' => $ad->id, 'type' => 'video', 'title' => $caption, 'video_url' => "https://www.youtube.com/shorts/{$videoId}", 'status' => 'published', 'published_at' => now()->subHours($i * 5 + 2)]);
        }

        // The other kinds of post, for the first two listings.
        $others = [
            [0, 'article', 'How we handle a customer project from brief to delivery', "We start with a short call to understand the goal, agree the scope and fix a delivery date.\n\nOur team then shares a plan, delivers in stages and reviews each stage with the client before moving on. After handover we stay available for support for 30 days.", null, 7],
            [1, 'article', 'Weekend support is now available', 'Our team now covers weekend support for all clients. Message us any time and we will reply the same day.', null, 11],
            [0, 'image', 'Free consultation for new business enquiries this month', null, 'images/demo/sme-3.svg', 16],
            [1, 'image', 'Launch offer: 10% off your first service package', null, 'images/demo/sme-4.svg', 21],
        ];
        foreach ($others as [$owner, $type, $title, $body, $image, $hours]) {
            if ($ad = $ads->get($owner) ?? $ads->first()) {
                ListingPost::create(['ad_id' => $ad->id, 'type' => $type, 'title' => $title, 'body' => $body, 'image' => $image, 'status' => 'published', 'published_at' => now()->subHours($hours)]);
            }
        }

        // PRO Premium members, for the strip under Featured PRO's on the home page.
        $premium = Ad::published()->where('type', 'pro_premium')->latest('updated_at')->take(3)->get();
        $premiumPosts = [
            ['video', 'Quick tip: how I prepare a client proposal', null, 'https://www.youtube.com/shorts/PbWV0cKJibM', 3, null],
            ['image', 'Our team at this week\'s client workshop', 'images/demo/pro-1.svg', null, 6, null],
            ['article', 'Three lessons from ten years of freelancing', null, null, 9, "Clear scope, honest timelines and regular updates have kept clients coming back.\n\nI share each project plan in writing before work starts, so there are no surprises for anyone."],
            ['video', 'Behind the scenes of a branding project', null, 'https://www.youtube.com/shorts/XfxHtu6ZtfM', 13, null],
            ['image', 'New portfolio piece: annual report design', 'images/demo/pro-2.svg', null, 18, null],
        ];
        foreach ($premiumPosts as $i => [$type, $title, $image, $url, $hours, $body]) {
            if ($ad = $premium->get($i % max($premium->count(), 1))) {
                ListingPost::create(['ad_id' => $ad->id, 'type' => $type, 'title' => $title, 'body' => $body, 'image' => $image, 'video_url' => $url, 'status' => 'published', 'published_at' => now()->subHours($hours)]);
            }
        }
    }
}
