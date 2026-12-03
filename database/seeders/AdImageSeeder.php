<?php

namespace Database\Seeders;

use App\Models\Ad;
use Illuminate\Database\Seeder;

/**
 * Gives demo SME and PRO listings sample artwork so the cards look finished before real photos exist.
 * Safe to run on its own: it only fills listings that have no image yet.
 */
class AdImageSeeder extends Seeder
{
    private const VARIANTS = 8;

    public function run(): void
    {
        // Adding artwork is not a content update, so it must not change when the listing was last updated.
        Ad::withoutTimestamps(fn () => Ad::whereNull('image')->whereIn('type', ['sme', 'pro_standard', 'pro_premium'])->each(function (Ad $ad): void {
            $prefix = $ad->type === 'sme' ? 'sme' : 'pro';
            $ad->forceFill(['image' => 'images/demo/'.$prefix.'-'.(crc32($ad->title) % self::VARIANTS + 1).'.svg'])->saveQuietly();
        }));
    }
}
