<?php

namespace Database\Seeders;

use App\Models\Ad;
use App\Models\ListingPost;
use Illuminate\Database\Seeder;

/** Sample updates so the demo home page shows what "Latest activity" looks like. */
class ListingPostSeeder extends Seeder
{
    private const SAMPLES = [
        'New this week: we are now taking bookings for next month.',
        'A look at a project our team finished recently.',
        'Open for enquiries across the UAE and India. Send us your requirement.',
        'We have added a new service. Ask us for details.',
    ];

    public function run(): void
    {
        if (ListingPost::exists()) {
            return;
        }

        $ads = Ad::published()->whereIn('type', ['sme', 'pro_premium', 'pro_standard'])->whereNotNull('image')->latest('updated_at')->take(count(self::SAMPLES))->get();

        foreach ($ads->values() as $i => $ad) {
            ListingPost::create(['ad_id' => $ad->id, 'body' => self::SAMPLES[$i], 'image' => $ad->image, 'status' => 'published', 'published_at' => now()->subHours($i * 7 + 2)]);
        }
    }
}
