<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\Country;
use App\Models\ListingPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

        $this->actingAs($owner)->post(route('dashboard.posts.store', $ad), ['type' => 'video', 'title' => 'Fresh stock arrived', 'video_url' => 'https://youtube.com/shorts/abcdefghijk'])->assertSessionHasNoErrors();
        $this->get('/')->assertDontSee('Fresh stock arrived');
        $this->get($ad->url())->assertDontSee('Fresh stock arrived');

        Role::findOrCreate('admin');
        $this->actingAs(User::factory()->create()->assignRole('admin'));
        $this->get(route('admin.posts.index'))->assertSee('Fresh stock arrived');
        $this->patch(route('admin.posts.update', ListingPost::sole()), ['status' => 'published']);

        $this->get('/')->assertSee('Fresh stock arrived')->assertSee($ad->url().'#updates', false);
        $this->get($ad->url())->assertSee('https://i.ytimg.com/vi/abcdefghijk/hqdefault.jpg', false);

        $ad->update(['status' => 'pending']);
        $this->get('/')->assertDontSee('Fresh stock arrived');
    }

    public function test_only_the_owner_can_post_or_delete(): void
    {
        $ad = $this->listing(User::factory()->create());
        $post = ListingPost::factory()->for($ad)->create();
        $this->actingAs(User::factory()->create());

        $this->post(route('dashboard.posts.store', $ad), ['type' => 'article', 'title' => 'Not mine', 'body' => 'Text'])->assertForbidden();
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
        $clicked = ListingPost::factory()->published()->for($first)->create(['type' => 'video', 'published_at' => now()->subDays(3)]);
        $sameOwner = ListingPost::factory()->published()->for($second)->create(['type' => 'video', 'published_at' => now()->subDays(2)]);
        $other = ListingPost::factory()->published()->for($stranger)->create(['type' => 'video']);
        $unapproved = ListingPost::factory()->for($first)->create(['type' => 'video']);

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

        $this->actingAs($owner)->post(route('dashboard.posts.store', $ad), ['type' => 'video', 'title' => 'Hi', 'video_url' => 'https://example.com/reel/abc'])->assertSessionHasErrors('video_url');
        $this->assertSame(0, ListingPost::count());
    }

    public function test_only_sme_and_pro_premium_listings_can_post_and_show_activity(): void
    {
        $owner = User::factory()->create();

        foreach (['pro_standard', 'job', 'classified'] as $type) {
            $ad = $this->listing($owner, $type);
            $this->actingAs($owner)->post(route('dashboard.posts.store', $ad), ['type' => 'article', 'title' => 'Nope', 'body' => 'Text'])->assertForbidden();
            $this->get(route('dashboard.posts.index', $ad))->assertForbidden();
            ListingPost::factory()->published()->for($ad)->create(['title' => "Hidden {$type} post"]);
            $this->get('/')->assertDontSee("Hidden {$type} post");
            $this->get($ad->url())->assertDontSee("Hidden {$type} post");
        }

        foreach (['sme', 'pro_premium'] as $type) {
            $ad = $this->listing($owner, $type);
            $this->actingAs($owner)->post(route('dashboard.posts.store', $ad), ['type' => 'article', 'title' => "Allowed {$type} post", 'body' => 'Text'])->assertSessionHasNoErrors();
            $this->assertSame(1, $ad->posts()->count());
        }
    }

    public function test_images_videos_and_articles_are_accepted_and_only_approved_ones_show_in_service_media_activity(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $ad = $this->listing($owner, 'pro_premium');
        $this->actingAs($owner);

        $this->post(route('dashboard.posts.store', $ad), ['type' => 'video', 'title' => 'A video title', 'video_url' => 'https://www.youtube.com/shorts/abcdefghijk'])->assertSessionHasNoErrors();
        $this->post(route('dashboard.posts.store', $ad), ['type' => 'image', 'title' => 'An image title', 'image' => UploadedFile::fake()->image('p.jpg', 1080, 1080)])->assertSessionHasNoErrors();
        $this->post(route('dashboard.posts.store', $ad), ['type' => 'article', 'title' => 'An article title', 'body' => 'The article text'])->assertSessionHasNoErrors();
        $this->post(route('dashboard.posts.store', $ad), ['type' => 'video', 'title' => 'No link'])->assertSessionHasErrors('video_url');
        $this->post(route('dashboard.posts.store', $ad), ['type' => 'image', 'title' => 'No file'])->assertSessionHasErrors('image');
        $this->post(route('dashboard.posts.store', $ad), ['type' => 'article', 'title' => 'No text'])->assertSessionHasErrors('body');
        $this->post(route('dashboard.posts.store', $ad), ['type' => 'article', 'body' => 'No title'])->assertSessionHasErrors('title');
        $this->post(route('dashboard.posts.store', $ad), ['type' => 'promo', 'title' => 'Old type', 'body' => 'x'])->assertSessionHasErrors('type');
        $this->assertEqualsCanonicalizing(['video', 'image', 'article'], $ad->posts()->pluck('type')->all());

        $this->get('/')->assertDontSee('An article title');
        $this->get($ad->url())->assertDontSee('An article title')->assertSee('Service Media Activity')->assertSee('No posts yet');

        ListingPost::query()->update(['status' => 'published', 'published_at' => now()]);
        ListingPost::where('title', 'A video title')->update(['status' => 'rejected']);

        foreach (['/', $ad->url()] as $page) {
            $this->get($page)->assertSee('An image title')->assertSee('An article title')->assertDontSee('A video title');
        }
        $this->get($ad->url())->assertSee('Images')->assertSee('Videos')->assertSee('Articles')->assertSee('The article text');
    }

    public function test_the_viewer_skips_articles(): void
    {
        $ad = $this->listing(User::factory()->create());
        $video = ListingPost::factory()->published()->for($ad)->create(['type' => 'video', 'video_url' => 'https://www.youtube.com/shorts/abcdefghijk']);
        $article = ListingPost::factory()->published()->for($ad)->create(['type' => 'article']);

        $this->getJson(route('reels.show', $article))->assertNotFound();
        $this->assertSame([$video->id], array_column($this->getJson(route('reels.show', $video))->json('items'), 'id'));
    }

    public function test_pro_premium_activity_shows_under_featured_pros_on_the_home_page(): void
    {
        $premium = $this->listing(User::factory()->create(), 'pro_premium');
        $sme = $this->listing(User::factory()->create(), 'sme');
        ListingPost::factory()->published()->for($premium)->create(['title' => 'Premium member news']);
        ListingPost::factory()->published()->for($sme)->create(['title' => 'Business owner news']);
        ListingPost::factory()->for($premium)->create(['title' => 'Waiting for approval']);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<div id="premium-activity".*?</ul>#s', $html, $strip));

        $this->assertStringContainsString('Premium member news', $strip[0]);
        $this->assertStringNotContainsString('Business owner news', $strip[0]);
        $this->assertStringNotContainsString('Waiting for approval', $html);
        $this->assertStringContainsString('Business owner news', $html);   // still in Latest activity
    }
}
