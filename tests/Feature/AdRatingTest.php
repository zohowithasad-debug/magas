<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\AdRating;
use App\Models\Country;
use App\Models\User;
use Database\Seeders\AdRatingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdRatingTest extends TestCase
{
    use RefreshDatabase;

    private function listing(array $attrs = []): Ad
    {
        $country = Country::firstOrCreate(['slug' => 'uae'], ['name' => 'UAE']);

        return Ad::create($attrs + [
            'user_id' => User::factory()->create()->id, 'type' => 'sme', 'country_id' => $country->id,
            'title' => 'Rated Co', 'slug' => 'rated-co', 'status' => 'published',
        ]);
    }

    private function rate(Ad $ad, User $user, int $stars): void
    {
        AdRating::create(['ad_id' => $ad->id, 'user_id' => $user->id, 'stars' => $stars]);
        $ad->fresh()->recalculateRating();
    }

    public function test_average_and_count_are_worked_out_from_the_ratings(): void
    {
        $ad = $this->listing();
        foreach ([5, 4, 4] as $stars) {
            $this->rate($ad, User::factory()->create(), $stars);
        }

        $ad->refresh();
        $this->assertSame(3, $ad->rating_count);
        $this->assertEquals(4.33, (float) $ad->rating_avg);
        $this->assertSame(4, $ad->filledStars());       // rounded to the nearest whole star
    }

    public function test_an_unrated_listing_has_no_filled_stars(): void
    {
        $ad = $this->listing()->fresh();

        $this->assertSame(0, $ad->filledStars());
        $this->assertNull($ad->rating_avg);
        $this->assertSame(0, $ad->rating_count);
    }

    public function test_cards_show_five_stars_with_the_right_number_filled_for_sme_and_pro(): void
    {
        $sme = $this->listing(['title' => 'Star Co', 'slug' => 'star-co']);
        $pro = $this->listing(['title' => 'Star Pro', 'slug' => 'star-pro', 'type' => 'pro_premium']);
        $this->listing(['title' => 'Plain Classified', 'slug' => 'plain', 'type' => 'classified']);
        foreach ([User::factory()->create(), User::factory()->create()] as $user) {
            $this->rate($sme, $user, 5);
            $this->rate($pro, $user, 3);
        }

        $home = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('title="5.0 out of 5 from 2 ratings"', $home);
        $this->assertStringContainsString('title="3.0 out of 5 from 2 ratings"', $home);
        // Five stars on the SME card and three on the PRO card are filled in.
        $this->assertSame(5, substr_count($this->section($home, 'latest'), 'fill-amber-400'));
        $this->assertSame(3, substr_count($this->section($home, 'featured'), 'fill-amber-400'));

        $this->get('/sme')->assertOk()->assertSee('5.0 out of 5 from 2 ratings');
        $this->get('/pro-premium')->assertOk()->assertSee('3.0 out of 5 from 2 ratings');
    }

    public function test_unrated_sme_and_pro_cards_still_show_empty_stars(): void
    {
        $this->listing(['title' => 'Fresh Co', 'slug' => 'fresh-co']);

        $html = $this->get('/sme')->assertOk()->assertSee('Not rated yet')->getContent();

        $this->assertStringNotContainsString('fill-amber-400', $html);
    }

    public function test_classifieds_do_not_get_stars(): void
    {
        $this->listing(['title' => 'Old Bike', 'slug' => 'old-bike', 'type' => 'classified']);

        $this->get('/classifieds-general')->assertOk()->assertDontSee('Not rated yet');
    }

    public function test_a_signed_in_visitor_can_rate_and_change_their_rating(): void
    {
        $ad = $this->listing();
        $visitor = User::factory()->create();

        $this->actingAs($visitor)->post(route('ads.rate', $ad), ['stars' => 4])->assertRedirect()->assertSessionHas('rating_status');
        $this->assertSame(4, $ad->fresh()->filledStars());

        $this->actingAs($visitor)->post(route('ads.rate', $ad), ['stars' => 2])->assertRedirect();
        $this->assertSame(1, AdRating::where('ad_id', $ad->id)->count());      // one rating per person
        $this->assertSame(1, $ad->fresh()->rating_count);
        $this->assertSame(2, $ad->fresh()->filledStars());
    }

    public function test_guests_cannot_rate(): void
    {
        $this->post(route('ads.rate', $this->listing()), ['stars' => 5])->assertRedirect('/login');

        $this->assertSame(0, AdRating::count());
    }

    public function test_owners_cannot_rate_their_own_listing(): void
    {
        $ad = $this->listing();

        $this->actingAs($ad->user)->post(route('ads.rate', $ad), ['stars' => 5])->assertForbidden();

        $this->assertSame(0, AdRating::count());
    }

    public function test_only_whole_stars_from_one_to_five_are_accepted(): void
    {
        $ad = $this->listing();
        $visitor = User::factory()->create();

        foreach ([0, 6, -1, 'five', 2.5, null] as $bad) {
            $this->actingAs($visitor)->post(route('ads.rate', $ad), ['stars' => $bad])->assertSessionHasErrors('stars');
        }
        $this->assertSame(0, AdRating::count());
    }

    public function test_classifieds_and_unpublished_listings_cannot_be_rated(): void
    {
        $visitor = User::factory()->create();

        $this->actingAs($visitor)->post(route('ads.rate', $this->listing(['type' => 'classified', 'slug' => 'c'])), ['stars' => 5])->assertNotFound();
        $this->actingAs($visitor)->post(route('ads.rate', $this->listing(['status' => 'pending', 'slug' => 'p'])), ['stars' => 5])->assertNotFound();
        $this->assertSame(0, AdRating::count());
    }

    public function test_rating_a_listing_does_not_count_as_editing_it(): void
    {
        $ad = $this->listing();
        $ad->forceFill(['updated_at' => now()->subDays(20)->startOfSecond()])->saveQuietly();
        $before = $ad->fresh()->updated_at;

        $this->actingAs(User::factory()->create())->post(route('ads.rate', $ad), ['stars' => 5]);

        $this->assertTrue($ad->fresh()->updated_at->equalTo($before), 'A rating must not move the listing up the home page');
    }

    public function test_detail_page_offers_rating_to_signed_in_visitors_and_login_to_guests(): void
    {
        $ad = $this->listing();

        $this->get($ad->url())->assertOk()->assertSee('Log in to rate')->assertDontSee('Rate this listing');

        $this->actingAs(User::factory()->create())->get($ad->url())->assertOk()
            ->assertSee('Rate this listing')->assertSee(route('ads.rate', $ad), false)->assertDontSee('Log in to rate');

        $this->actingAs($ad->user)->get($ad->url())->assertOk()->assertDontSee('Rate this listing')->assertDontSee('Log in to rate');
    }

    public function test_detail_page_remembers_my_rating(): void
    {
        $ad = $this->listing();
        $visitor = User::factory()->create();
        $this->rate($ad, $visitor, 4);

        $this->actingAs($visitor)->get($ad->url())->assertOk()->assertSee('Update my rating')->assertViewHas('myRating', 4);
    }

    public function test_demo_seeder_rates_published_sme_and_pro_listings_with_consistent_totals(): void
    {
        $this->listing(['title' => 'A', 'slug' => 'a']);
        $this->listing(['title' => 'B', 'slug' => 'b', 'type' => 'pro_standard']);
        $this->listing(['title' => 'C', 'slug' => 'c', 'type' => 'classified']);

        $this->seed(AdRatingSeeder::class);

        $this->assertSame(0, Ad::where('type', 'classified')->first()->rating_count);
        foreach (Ad::whereIn('type', ['sme', 'pro_standard'])->get() as $ad) {
            $this->assertSame($ad->ratings()->count(), $ad->rating_count);
            if ($ad->rating_count) {
                $this->assertGreaterThanOrEqual(1, (float) $ad->rating_avg);
                $this->assertLessThanOrEqual(5, (float) $ad->rating_avg);
            }
        }
    }

    private function section(string $html, string $id): string
    {
        preg_match('#<section id="'.$id.'".*?</section>#s', $html, $m);

        return $m[0] ?? '';
    }
}
