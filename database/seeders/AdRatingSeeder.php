<?php

namespace Database\Seeders;

use App\Models\Ad;
use App\Models\AdRating;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo star ratings for SME and PRO listings, left by a pool of demo visitors. Mostly 3 and 4 stars, a few 5s and
 * 1s, and some listings with none yet, much like the live site. Rating is not an edit, so listings keep their dates.
 */
class AdRatingSeeder extends Seeder
{
    /** How likely each star value is, out of 17. */
    private const WEIGHTS = [1 => 1, 2 => 2, 3 => 6, 4 => 5, 5 => 3];

    public function run(): void
    {
        $visitors = User::factory()->count(12)->create();
        $pool = collect(self::WEIGHTS)->flatMap(fn (int $weight, int $stars) => array_fill(0, $weight, $stars))->all();

        Ad::withoutTimestamps(fn () => Ad::where('status', 'published')->whereIn('type', ['sme', 'pro_standard', 'pro_premium'])->each(function (Ad $ad) use ($visitors, $pool): void {
            if (fake()->boolean(12)) {
                return; // nobody has rated this one yet
            }
            $raters = $visitors->where('id', '!=', $ad->user_id)->shuffle()->take(fake()->numberBetween(1, 9));
            AdRating::insert($raters->map(fn (User $user) => [
                'ad_id' => $ad->id, 'user_id' => $user->id, 'stars' => fake()->randomElement($pool), 'created_at' => now(), 'updated_at' => now(),
            ])->all());
            $ad->recalculateRating();
        }));
    }
}
