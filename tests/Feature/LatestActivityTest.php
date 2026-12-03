<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\Country;
use App\Models\Opportunity;
use App\Models\User;
use Database\Seeders\AdImageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LatestActivityTest extends TestCase
{
    use RefreshDatabase;

    private function listing(string $title, string $type, Carbon $createdAt, Carbon $updatedAt): Ad
    {
        $country = Country::firstOrCreate(['slug' => 'uae'], ['name' => 'UAE']);

        return Ad::create([
            'user_id' => User::factory()->create()->id, 'type' => $type, 'country_id' => $country->id, 'title' => $title,
            'slug' => str($title)->slug()->toString(), 'status' => 'published', 'created_at' => $createdAt, 'updated_at' => $updatedAt,
        ]);
    }

    private function section(string $id): string
    {
        preg_match('#<section id="'.$id.'".*?</section>#s', $this->get('/')->assertOk()->getContent(), $m);

        return $m[0];
    }

    public function test_sme_row_shows_the_most_recently_updated_listing_first_not_the_newest_one(): void
    {
        // "Old Favourite" was created long ago but updated today. "Brand New" was created today and never touched since.
        $this->listing('Brand New', 'sme', now()->subHour(), now()->subHour());
        $this->listing('Old Favourite', 'sme', now()->subMonths(6), now()->subMinutes(5));
        $this->listing('Middle', 'sme', now()->subDays(3), now()->subDays(2));

        $this->assertSame(['Old Favourite', 'Brand New', 'Middle'], $this->titlesInOrder($this->section('latest'), ['Old Favourite', 'Brand New', 'Middle']));
    }

    public function test_touching_a_listing_moves_it_to_the_top(): void
    {
        $this->listing('First', 'pro_premium', now()->subDays(5), now()->subDays(1));
        $stale = $this->listing('Second', 'pro_premium', now()->subDays(9), now()->subDays(8));

        $this->assertSame(['First', 'Second'], $this->titlesInOrder($this->section('featured'), ['First', 'Second']));

        $stale->touch();

        $this->assertSame(['Second', 'First'], $this->titlesInOrder($this->section('featured'), ['First', 'Second']));
    }

    public function test_opportunities_and_classifieds_follow_the_same_rule(): void
    {
        $this->listing('Quiet Classified', 'classified', now()->subDays(1), now()->subDays(1));
        $this->listing('Edited Classified', 'classified', now()->subDays(30), now()->subMinutes(10));
        Opportunity::create(['title' => 'Quiet Opportunity', 'slug' => 'quiet', 'summary' => 's', 'body' => 'b', 'country_id' => Country::firstOrCreate(['slug' => 'uae'], ['name' => 'UAE'])->id, 'status' => 'published', 'created_at' => now()->subDay(), 'updated_at' => now()->subDay()]);
        Opportunity::create(['title' => 'Edited Opportunity', 'slug' => 'edited', 'summary' => 's', 'body' => 'b', 'country_id' => Country::firstOrCreate(['slug' => 'uae'], ['name' => 'UAE'])->id, 'status' => 'published', 'created_at' => now()->subDays(40), 'updated_at' => now()->subMinutes(10)]);

        $section = $this->section('classifieds');

        $this->assertSame(['Edited Classified', 'Quiet Classified'], $this->titlesInOrder($section, ['Quiet Classified', 'Edited Classified']));
        $this->assertSame(['Edited Opportunity', 'Quiet Opportunity'], $this->titlesInOrder($section, ['Quiet Opportunity', 'Edited Opportunity']));
    }

    public function test_cards_say_how_long_ago_the_listing_was_updated(): void
    {
        $this->listing('Three Days', 'sme', now()->subDays(10), now()->subDays(3));
        $this->listing('Two Hours', 'pro_standard', now()->subDays(10), now()->subHours(2));

        $home = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Updated 3d ago', $home);
        $this->assertStringContainsString('Updated 2h ago', $home);
        $this->assertStringContainsString('title="Last updated '.now()->subDays(3)->format('j M Y, H:i').'"', $home);
        $this->get('/sme')->assertOk()->assertSee('Updated 3d ago');
        $this->get('/pro-standard')->assertOk()->assertSee('Updated 2h ago');
    }

    public function test_listings_that_are_not_published_never_appear_however_recently_they_changed(): void
    {
        $ad = $this->listing('Waiting For Review', 'sme', now()->subDay(), now());
        $ad->update(['status' => 'pending']);

        $this->assertStringNotContainsString('Waiting For Review', $this->section('latest'));
    }

    public function test_adding_demo_artwork_or_marking_an_sme_as_paid_does_not_change_the_updated_time(): void
    {
        $updated = now()->subDays(12)->startOfSecond();
        $ad = $this->listing('Untouched Co', 'sme', now()->subDays(20), $updated);

        $this->seed(AdImageSeeder::class);

        $this->assertNotNull($ad->fresh()->image);
        $this->assertTrue($ad->fresh()->updated_at->equalTo($updated), 'Seeding artwork must not look like an edit');
    }

    /**
     * Returns the given titles in the order they first appear in the html.
     *
     * @param  array<int, string>  $titles
     * @return array<int, string>
     */
    private function titlesInOrder(string $html, array $titles): array
    {
        $positions = collect($titles)->mapWithKeys(fn ($t) => [$t => strpos($html, $t)])->filter(fn ($p) => $p !== false)->sort();

        return $positions->keys()->all();
    }
}
