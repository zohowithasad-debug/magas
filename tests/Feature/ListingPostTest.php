<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\Country;
use App\Models\ListingPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ListingPostTest extends TestCase
{
    use RefreshDatabase;

    private function listing(User $owner, string $type = 'sme'): Ad
    {
        $country = Country::firstOrCreate(['slug' => 'uae'], ['name' => 'UAE']);

        return Ad::create(['user_id' => $owner->id, 'type' => $type, 'country_id' => $country->id, 'title' => 'Palm Trading', 'slug' => 'palm-trading-'.uniqid(), 'status' => 'published']);
    }

    public function test_a_post_appears_on_the_home_and_listing_pages_only_after_approval(): void
    {
        $owner = User::factory()->create();
        $ad = $this->listing($owner);

        $this->actingAs($owner)->post(route('dashboard.posts.store', $ad), ['type' => 'reel', 'body' => 'Fresh stock arrived', 'video_url' => 'https://youtube.com/shorts/abcdefghijk'])->assertSessionHasNoErrors();
        $this->get('/')->assertDontSee('Fresh stock arrived');
        $this->get($ad->url())->assertDontSee('Fresh stock arrived');

        Role::findOrCreate('admin');
        $this->actingAs(User::factory()->create()->assignRole('admin'));
        $this->get(route('admin.posts.index'))->assertSee('Fresh stock arrived');
        $this->patch(route('admin.posts.update', ListingPost::sole()), ['status' => 'published']);

        $this->get('/')->assertSee('Fresh stock arrived')->assertSee($ad->url().'#updates', false);
        $this->get($ad->url())->assertSee('https://www.youtube-nocookie.com/embed/abcdefghijk', false);

        $ad->update(['status' => 'pending']);
        $this->get('/')->assertDontSee('Fresh stock arrived');
    }

    public function test_only_the_owner_can_post_or_delete(): void
    {
        $ad = $this->listing(User::factory()->create());
        $post = ListingPost::factory()->for($ad)->create();
        $this->actingAs(User::factory()->create());

        $this->post(route('dashboard.posts.store', $ad), ['type' => 'post', 'body' => 'Not mine'])->assertForbidden();
        $this->delete(route('dashboard.posts.destroy', [$ad, $post]))->assertForbidden();
        $this->patch(route('admin.posts.update', $post), ['status' => 'published'])->assertForbidden();
        $this->assertSame(1, ListingPost::count());
    }

    public function test_the_viewer_plays_the_owners_reels_first_then_others(): void
    {
        $owner = User::factory()->create();
        $first = $this->listing($owner);
        $second = $this->listing($owner);
        $stranger = $this->listing(User::factory()->create());
        $clicked = ListingPost::factory()->published()->for($first)->create(['published_at' => now()->subDays(3)]);
        $sameOwner = ListingPost::factory()->published()->for($second)->create(['published_at' => now()->subDays(2)]);
        $other = ListingPost::factory()->published()->for($stranger)->create();
        $unapproved = ListingPost::factory()->for($first)->create();

        $response = $this->getJson(route('reels.show', $clicked))->assertOk()->assertJsonPath('ownCount', 2);

        $this->assertSame([$clicked->id, $sameOwner->id, $other->id], array_column($response->json('items'), 'id'));
        $this->getJson(route('reels.show', $unapproved))->assertNotFound();
        $this->postJson('/enquiry-store', ['type' => 'ad', 'id' => $first->id, 'name' => 'Sam', 'email' => 'sam@example.com', 'message' => 'Hi'])->assertOk();
        $this->assertSame(1, $first->leads()->count());
    }

    public function test_links_from_other_sites_are_rejected(): void
    {
        $owner = User::factory()->create();
        $ad = $this->listing($owner);

        $this->actingAs($owner)->post(route('dashboard.posts.store', $ad), ['type' => 'reel', 'body' => 'Hi', 'video_url' => 'https://example.com/reel/abc'])->assertSessionHasErrors('video_url');
        $this->assertSame(0, ListingPost::count());
    }

    public function test_only_sme_and_pro_premium_listings_can_post_and_show_activity(): void
    {
        $owner = User::factory()->create();

        foreach (['pro_standard', 'job', 'classified'] as $type) {
            $ad = $this->listing($owner, $type);
            $this->actingAs($owner)->post(route('dashboard.posts.store', $ad), ['type' => 'post', 'body' => 'Nope'])->assertForbidden();
            $this->get(route('dashboard.posts.index', $ad))->assertForbidden();
            ListingPost::factory()->published()->for($ad)->create(['body' => "Hidden {$type} post"]);
            $this->get('/')->assertDontSee("Hidden {$type} post");
            $this->get($ad->url())->assertDontSee("Hidden {$type} post");
        }

        foreach (['sme', 'pro_premium'] as $type) {
            $ad = $this->listing($owner, $type);
            $this->actingAs($owner)->post(route('dashboard.posts.store', $ad), ['type' => 'post', 'body' => "Allowed {$type} post"])->assertSessionHasNoErrors();
            $this->assertSame(1, $ad->posts()->count());
        }
    }

    public function test_every_post_type_is_accepted_and_only_approved_ones_show_on_home_and_the_members_page(): void
    {
        $owner = User::factory()->create();
        $ad = $this->listing($owner, 'pro_premium');
        $this->actingAs($owner);

        $this->post(route('dashboard.posts.store', $ad), ['type' => 'reel', 'body' => 'A reel', 'video_url' => 'https://www.youtube.com/shorts/abcdefghijk'])->assertSessionHasNoErrors();
        $this->post(route('dashboard.posts.store', $ad), ['type' => 'video', 'body' => 'A video', 'video_url' => 'https://www.youtube.com/watch?v=abcdefghijl'])->assertSessionHasNoErrors();
        $this->post(route('dashboard.posts.store', $ad), ['type' => 'post', 'body' => 'A service media post'])->assertSessionHasNoErrors();
        $this->post(route('dashboard.posts.store', $ad), ['type' => 'promo', 'body' => 'A promo'])->assertSessionHasNoErrors();
        $this->post(route('dashboard.posts.store', $ad), ['type' => 'reel', 'body' => 'No link'])->assertSessionHasErrors('video_url');
        $this->post(route('dashboard.posts.store', $ad), ['type' => 'story', 'body' => 'Bad type'])->assertSessionHasErrors('type');
        $this->assertEqualsCanonicalizing(['reel', 'video', 'post', 'promo'], $ad->posts()->pluck('type')->all());
        $this->assertNull($ad->posts()->where('type', 'promo')->first()->video_url);

        $this->get('/')->assertDontSee('A service media post')->assertDontSee('A promo');
        $this->get($ad->url())->assertDontSee('A service media post')->assertDontSee('A promo');

        ListingPost::query()->update(['status' => 'published', 'published_at' => now()]);
        ListingPost::where('body', 'A reel')->update(['status' => 'rejected']);

        foreach (['/', $ad->url()] as $page) {
            $this->get($page)->assertSee('A video')->assertSee('A service media post')->assertSee('A promo')->assertSee('Service media post')->assertDontSee('A reel');
        }
    }
}
