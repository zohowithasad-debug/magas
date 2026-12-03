<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\Country;
use App\Models\User;
use Database\Seeders\AdImageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ListingImageTest extends TestCase
{
    use RefreshDatabase;

    private function listing(array $attrs = []): Ad
    {
        $country = Country::firstOrCreate(['slug' => 'uae'], ['name' => 'UAE']);

        return Ad::create($attrs + [
            'user_id' => User::factory()->create()->id, 'type' => 'pro_premium', 'country_id' => $country->id,
            'title' => 'Ada Lovelace', 'slug' => 'ada-lovelace', 'status' => 'published',
        ]);
    }

    /** @return array<string, mixed> */
    private function form(array $extra = []): array
    {
        return $extra + ['type' => 'pro_standard', 'title' => 'Grace Hopper', 'country_id' => Country::firstOrCreate(['slug' => 'uae'], ['name' => 'UAE'])->id];
    }

    public function test_image_url_is_null_without_an_image_or_when_the_file_is_gone(): void
    {
        Storage::fake('public');

        $this->assertNull($this->listing()->imageUrl());
        $this->assertNull($this->listing(['image' => 'listings/missing.jpg', 'slug' => 'x'])->imageUrl());
        $this->assertNull($this->listing(['image' => 'images/demo/not-there.svg', 'slug' => 'y'])->imageUrl());
    }

    public function test_image_url_points_at_an_uploaded_file_and_at_the_demo_artwork(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('listings/a.jpg', 'x');

        $this->assertStringEndsWith('/storage/listings/a.jpg', $this->listing(['image' => 'listings/a.jpg'])->imageUrl());
        $this->assertStringEndsWith('/images/demo/pro-1.svg', $this->listing(['image' => 'images/demo/pro-1.svg', 'slug' => 'z'])->imageUrl());
    }

    public function test_owner_can_upload_a_photo_when_creating_a_listing(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/dashboard/ads', $this->form(['image' => UploadedFile::fake()->image('me.jpg', 600, 600)]))
            ->assertRedirect(route('dashboard.ads.index'));

        $ad = $user->ads()->firstOrFail();
        $this->assertStringStartsWith('listings/', $ad->image);
        Storage::disk('public')->assertExists($ad->image);
    }

    public function test_the_image_is_optional(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/dashboard/ads', $this->form())->assertRedirect(route('dashboard.ads.index'));

        $this->assertNull($user->ads()->firstOrFail()->image);
    }

    public function test_only_real_small_images_are_accepted(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/dashboard/ads', $this->form(['image' => UploadedFile::fake()->create('notes.pdf', 50, 'application/pdf')]))->assertSessionHasErrors('image');
        $this->actingAs($user)->post('/dashboard/ads', $this->form(['image' => UploadedFile::fake()->create('script.svg', 5, 'image/svg+xml')]))->assertSessionHasErrors('image');
        $this->actingAs($user)->post('/dashboard/ads', $this->form(['image' => UploadedFile::fake()->image('huge.jpg', 600, 600)->size(3000)]))->assertSessionHasErrors('image');

        $this->assertSame(0, $user->ads()->count());
    }

    public function test_uploading_a_new_image_replaces_the_old_file(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        Storage::disk('public')->put('listings/old.jpg', 'x');
        $ad = $this->listing(['user_id' => $user->id, 'image' => 'listings/old.jpg']);

        $this->actingAs($user)->put("/dashboard/ads/{$ad->id}", $this->form(['image' => UploadedFile::fake()->image('new.jpg')]))->assertRedirect();

        $ad->refresh();
        $this->assertNotSame('listings/old.jpg', $ad->image);
        Storage::disk('public')->assertMissing('listings/old.jpg');
        Storage::disk('public')->assertExists($ad->image);
    }

    public function test_editing_without_a_new_image_keeps_the_current_one_and_the_remove_box_clears_it(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        Storage::disk('public')->put('listings/keep.jpg', 'x');
        $ad = $this->listing(['user_id' => $user->id, 'image' => 'listings/keep.jpg']);

        $this->actingAs($user)->put("/dashboard/ads/{$ad->id}", $this->form())->assertRedirect();
        $this->assertSame('listings/keep.jpg', $ad->fresh()->image);

        $this->actingAs($user)->put("/dashboard/ads/{$ad->id}", $this->form(['remove_image' => '1']))->assertRedirect();
        $this->assertNull($ad->fresh()->image);
        Storage::disk('public')->assertMissing('listings/keep.jpg');
    }

    public function test_deleting_a_listing_removes_its_uploaded_image_but_never_the_demo_artwork(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        Storage::disk('public')->put('listings/gone.jpg', 'x');
        $uploaded = $this->listing(['user_id' => $user->id, 'image' => 'listings/gone.jpg']);
        $demo = $this->listing(['user_id' => $user->id, 'image' => 'images/demo/pro-1.svg', 'slug' => 'demo']);

        $this->actingAs($user)->delete("/dashboard/ads/{$uploaded->id}");
        $this->actingAs($user)->delete("/dashboard/ads/{$demo->id}");

        Storage::disk('public')->assertMissing('listings/gone.jpg');
        $this->assertFileExists(public_path('images/demo/pro-1.svg'));
    }

    public function test_someone_else_cannot_change_a_listing_image(): void
    {
        Storage::fake('public');
        $ad = $this->listing(['image' => 'images/demo/pro-1.svg']);

        $this->actingAs(User::factory()->create())->put("/dashboard/ads/{$ad->id}", $this->form(['remove_image' => '1']))->assertForbidden();

        $this->assertSame('images/demo/pro-1.svg', $ad->fresh()->image);
    }

    public function test_cards_show_the_photo_or_artwork_and_fall_back_to_the_letter_badge(): void
    {
        $this->listing(['title' => 'Photo Pro', 'slug' => 'photo-pro', 'image' => 'images/demo/pro-2.svg']);
        $this->listing(['title' => 'Plain Pro', 'slug' => 'plain-pro']);
        $this->listing(['title' => 'Artwork Co', 'slug' => 'artwork-co', 'type' => 'sme', 'image' => 'images/demo/sme-3.svg']);
        $this->listing(['title' => 'Bare Co', 'slug' => 'bare-co', 'type' => 'sme']);

        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('/images/demo/pro-2.svg', $home);
        $this->assertStringContainsString('/images/demo/sme-3.svg', $home);
        $this->assertMatchesRegularExpression('#aria-hidden="true"[^>]*>PP</span>#', $home);   // Plain Pro keeps its letters
        $this->assertMatchesRegularExpression('#aria-hidden="true"[^>]*>BC</span>#', $home);   // Bare Co keeps its letters

        $this->get('/sme')->assertOk()->assertSee('/images/demo/sme-3.svg', false);
        $this->get('/pro-premium')->assertOk()->assertSee('/images/demo/pro-2.svg', false);
    }

    public function test_detail_page_shows_the_artwork_for_an_sme_and_the_photo_for_a_pro(): void
    {
        $sme = $this->listing(['title' => 'Artwork Co', 'slug' => 'artwork-co', 'type' => 'sme', 'image' => 'images/demo/sme-3.svg']);
        $pro = $this->listing(['title' => 'Photo Pro', 'slug' => 'photo-pro', 'image' => 'images/demo/pro-2.svg']);

        $this->get($sme->url())->assertOk()->assertSee('/images/demo/sme-3.svg', false);
        $this->get($pro->url())->assertOk()->assertSee('/images/demo/pro-2.svg', false);
    }

    public function test_the_demo_seeder_gives_every_sme_and_pro_listing_artwork_that_exists(): void
    {
        $this->listing(['title' => 'One', 'slug' => 'one']);
        $this->listing(['title' => 'Two', 'slug' => 'two', 'type' => 'sme']);
        $this->listing(['title' => 'Three', 'slug' => 'three', 'type' => 'classified']);

        $this->seed(AdImageSeeder::class);

        foreach (Ad::whereIn('type', ['sme', 'pro_premium'])->get() as $ad) {
            $this->assertNotNull($ad->imageUrl(), $ad->title.' has no artwork');
        }
        $this->assertNull(Ad::where('type', 'classified')->first()->image);
    }
}
