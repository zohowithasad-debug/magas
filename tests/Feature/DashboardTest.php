<?php

namespace Tests\Feature;

use App\Models\{Ad, Country, Lead, User};
use App\Notifications\NewEnquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function ad(User $owner, array $attrs = []): Ad
    {
        $country = Country::firstOrCreate(['slug' => 'uae'], ['name' => 'UAE']);

        return Ad::create($attrs + ['user_id' => $owner->id, 'type' => 'classified', 'country_id' => $country->id, 'title' => 'My Ad '.rand(1, 99999), 'slug' => 'my-ad-'.rand(1, 99999), 'status' => 'published']);
    }

    private function enquiry(Ad $ad, array $attrs = []): Lead
    {
        return $ad->leads()->create($attrs + ['name' => 'Sam', 'email' => 'sam@example.com', 'message' => 'Hello', 'source' => 'enquiry']);
    }

    public function test_new_dashboard_pages_require_login(): void
    {
        foreach (['/dashboard', '/dashboard/enquiries', '/dashboard/saved'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_overview_counts_listings_views_and_unread_enquiries(): void
    {
        $user = User::factory()->create();
        $a = $this->ad($user, ['views' => 100]);
        $this->ad($user, ['status' => 'pending', 'views' => 20]);
        $this->ad($user, ['status' => 'rejected', 'rejection_reason' => 'Too vague', 'views' => 5]);
        $this->enquiry($a);
        $this->enquiry($a, ['owner_read_at' => now()]);

        $data = $this->actingAs($user)->get('/dashboard')->assertOk()->viewData('counts');
        $this->assertSame(['published' => 1, 'pending' => 1, 'rejected' => 1], $data);
        $response = $this->actingAs($user)->get('/dashboard');
        $this->assertSame(3, $response->viewData('totalListings'));
        $this->assertSame(125, $response->viewData('views'));
        $this->assertSame(2, $response->viewData('enquiries'));
        $this->assertSame(1, $response->viewData('unread'));
    }

    public function test_overview_flags_rejected_unpaid_and_expiring_things(): void
    {
        $user = User::factory()->create(['plan' => 'premium', 'plan_expires_at' => now()->addDays(5)]);
        $this->ad($user, ['status' => 'rejected', 'rejection_reason' => 'Add a contact email', 'title' => 'Furniture']);
        $this->ad($user, ['type' => 'sme', 'status' => 'pending', 'title' => 'Bright Path']);

        $this->actingAs($user)->get('/dashboard')->assertOk()
            ->assertSee('Needs your attention')
            ->assertSee('Add a contact email')
            ->assertSee('needs payment before it can be published')
            ->assertSee('Your Premium plan ends on')
            ->assertSee('Renew plan');
    }

    public function test_overview_with_nothing_to_flag_shows_no_attention_panel_and_new_users_get_started(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertDontSee('Needs your attention')->assertSee('Get started');
    }

    public function test_an_ended_plan_is_reported_as_ended(): void
    {
        $user = User::factory()->create(['plan' => 'elite', 'plan_expires_at' => now()->subDays(2)]);
        $this->actingAs($user)->get('/dashboard')->assertSee('plan has ended');
    }

    public function test_owner_sees_only_enquiries_about_their_own_listings_and_never_reports(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $mine = $this->ad($owner, ['title' => 'Mine']);
        $theirs = $this->ad($other, ['title' => 'Theirs']);
        $this->enquiry($mine, ['message' => 'about mine']);
        $this->enquiry($theirs, ['message' => 'about theirs']);
        $this->enquiry($mine, ['message' => 'this listing is a scam', 'source' => 'report']);

        $this->actingAs($owner)->get('/dashboard/enquiries')->assertOk()
            ->assertSee('about mine')->assertDontSee('about theirs')->assertDontSee('this listing is a scam');
    }

    public function test_unread_filter_and_mark_read_toggle(): void
    {
        $owner = User::factory()->create();
        $ad = $this->ad($owner);
        $unread = $this->enquiry($ad, ['message' => 'unread one']);
        $this->enquiry($ad, ['message' => 'already read', 'owner_read_at' => now()]);

        $this->actingAs($owner)->get('/dashboard/enquiries')->assertSee('unread one')->assertDontSee('already read');
        $this->actingAs($owner)->get('/dashboard/enquiries?filter=all')->assertSee('already read');

        $this->actingAs($owner)->patch(route('dashboard.enquiries.toggle', $unread))->assertRedirect();
        $this->assertNotNull($unread->fresh()->owner_read_at);
        $this->actingAs($owner)->patch(route('dashboard.enquiries.toggle', $unread));
        $this->assertNull($unread->fresh()->owner_read_at);
    }

    public function test_user_cannot_read_or_change_someone_elses_enquiry(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $lead = $this->enquiry($this->ad($owner));

        $this->actingAs($stranger)->patch(route('dashboard.enquiries.toggle', $lead))->assertNotFound();
        $this->assertNull($lead->fresh()->owner_read_at);
    }

    public function test_mark_all_read_touches_only_the_current_users_enquiries(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $mine = $this->enquiry($this->ad($owner));
        $theirs = $this->enquiry($this->ad($other));

        $this->actingAs($owner)->post(route('dashboard.enquiries.read-all'))->assertRedirect();

        $this->assertNotNull($mine->fresh()->owner_read_at);
        $this->assertNull($theirs->fresh()->owner_read_at);
    }

    public function test_navigation_shows_the_unread_count(): void
    {
        $owner = User::factory()->create();
        $ad = $this->ad($owner);
        $this->enquiry($ad);
        $this->enquiry($ad);

        $this->actingAs($owner)->get('/dashboard')->assertSee('aria-label="2 unread"', false);
    }

    public function test_owner_is_emailed_about_a_new_enquiry_but_not_about_a_report(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $ad = $this->ad($owner);
        $base = ['type' => 'ad', 'id' => $ad->id, 'name' => 'Sam', 'email' => 'sam@example.com', 'message' => 'Hello there'];

        $this->post('/enquiry-store', $base)->assertSessionHas('status');
        Notification::assertSentTo($owner, NewEnquiry::class);

        $this->post('/enquiry-store', $base + ['source' => 'report']);
        Notification::assertSentToTimes($owner, NewEnquiry::class, 1);   // still just the one
    }

    public function test_listing_without_an_owner_still_accepts_enquiries(): void
    {
        Notification::fake();
        $country = Country::create(['name' => 'UAE', 'slug' => 'uae']);
        $ad = Ad::create(['type' => 'sme', 'country_id' => $country->id, 'title' => 'Orphan', 'slug' => 'orphan', 'status' => 'published']);

        $this->post('/enquiry-store', ['type' => 'ad', 'id' => $ad->id, 'name' => 'Sam', 'email' => 's@example.com', 'message' => 'Hi'])->assertSessionHas('status');
        Notification::assertNothingSent();
        $this->assertSame(1, $ad->leads()->count());
    }

    public function test_enquiry_email_contains_the_message_the_reply_address_and_a_dashboard_link(): void
    {
        $owner = User::factory()->create();
        $lead = $this->enquiry($this->ad($owner, ['title' => 'Cloud Kitchen']), ['message' => 'Need 12,000 sq ft', 'phone' => '+971500000000']);

        $mail = (new NewEnquiry($lead))->toMail($owner);

        $this->assertSame('New enquiry about Cloud Kitchen', $mail->subject);
        $text = implode(' ', array_merge($mail->introLines, [$mail->actionUrl]));
        $this->assertStringContainsString('Need 12,000 sq ft', $text);
        $this->assertStringContainsString('sam@example.com', $text);
        $this->assertStringContainsString('/dashboard/enquiries', $text);
    }

    public function test_my_listings_filters_by_status_and_search_and_shows_enquiry_counts(): void
    {
        $owner = User::factory()->create();
        $live = $this->ad($owner, ['title' => 'Alpha Live']);
        $this->ad($owner, ['title' => 'Beta Pending', 'status' => 'pending']);
        $this->enquiry($live);
        $this->enquiry($live);

        $this->actingAs($owner)->get('/dashboard/ads?status=pending')->assertSee('Beta Pending')->assertDontSee('Alpha Live');
        $this->actingAs($owner)->get('/dashboard/ads?q=alpha')->assertSee('Alpha Live')->assertDontSee('Beta Pending');
        $this->assertSame(2, $this->actingAs($owner)->get('/dashboard/ads')->viewData('ads')->firstWhere('id', $live->id)->enquiries_count);
        $this->actingAs($owner)->get('/dashboard/ads?status=hack')->assertOk();   // unknown status falls back to all
    }

    public function test_saved_page_lists_only_published_favorites_of_the_current_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $owner = User::factory()->create();
        $kept = $this->ad($owner, ['title' => 'Kept Listing']);
        $gone = $this->ad($owner, ['title' => 'Withdrawn Listing']);
        $notMine = $this->ad($owner, ['title' => 'Someone Elses Favorite']);
        $user->favorites()->attach([$kept->id, $gone->id]);
        $other->favorites()->attach($notMine->id);
        $gone->update(['status' => 'rejected']);

        $this->actingAs($user)->get('/dashboard/saved')->assertOk()
            ->assertSee('Kept Listing')->assertDontSee('Withdrawn Listing')->assertDontSee('Someone Elses Favorite');
    }

    public function test_toggling_an_enquiry_over_json_returns_the_new_state_and_the_true_unread_count(): void
    {
        $owner = User::factory()->create();
        $ad = $this->ad($owner);
        $first = $this->enquiry($ad);
        $this->enquiry($ad);

        $this->actingAs($owner)->patchJson(route('dashboard.enquiries.toggle', $first))
            ->assertOk()->assertExactJson(['read' => true, 'unread' => 1]);
        $this->actingAs($owner)->patchJson(route('dashboard.enquiries.toggle', $first))
            ->assertOk()->assertExactJson(['read' => false, 'unread' => 2]);
    }

    public function test_json_toggle_still_refuses_someone_elses_enquiry_and_guests(): void
    {
        $owner = User::factory()->create();
        $lead = $this->enquiry($this->ad($owner));

        $this->actingAs(User::factory()->create())->patchJson(route('dashboard.enquiries.toggle', $lead))->assertNotFound();
        $this->assertNull($lead->fresh()->owner_read_at);

        auth()->logout();
        $this->patchJson(route('dashboard.enquiries.toggle', $lead))->assertUnauthorized();
    }

    public function test_mark_all_read_over_json_reports_zero_unread_and_leaves_other_peoples_alone(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $mine = $this->enquiry($this->ad($owner));
        $theirs = $this->enquiry($this->ad($other));

        $this->actingAs($owner)->postJson(route('dashboard.enquiries.read-all'))->assertOk()->assertExactJson(['unread' => 0]);

        $this->assertNotNull($mine->fresh()->owner_read_at);
        $this->assertNull($theirs->fresh()->owner_read_at);
    }

    public function test_favorite_over_json_says_whether_the_listing_is_now_saved(): void
    {
        $user = User::factory()->create();
        $ad = $this->ad(User::factory()->create());

        $this->actingAs($user)->postJson(route('ads.favorite', $ad))->assertOk()->assertExactJson(['saved' => true]);
        $this->actingAs($user)->postJson(route('ads.favorite', $ad))->assertOk()->assertExactJson(['saved' => false]);
    }

    public function test_the_page_still_works_without_javascript(): void
    {
        $owner = User::factory()->create();
        $lead = $this->enquiry($this->ad($owner));

        // A plain form post (no Accept: application/json) still redirects back, as before
        $this->actingAs($owner)->from('/dashboard/enquiries')->patch(route('dashboard.enquiries.toggle', $lead))->assertRedirect('/dashboard/enquiries');
        $this->actingAs($owner)->from('/dashboard/enquiries')->post(route('dashboard.enquiries.read-all'))->assertRedirect('/dashboard/enquiries');
    }

    public function test_inbox_renders_the_hooks_the_instant_updates_need(): void
    {
        $owner = User::factory()->create();
        $this->enquiry($this->ad($owner));

        $html = $this->actingAs($owner)->get('/dashboard/enquiries')->assertOk()->getContent();
        $this->assertStringContainsString('x-data="enquiry(false,', $html);
        $this->assertStringContainsString('$store.inbox.unread = 1', $html);
        $this->assertStringNotContainsString('confirm(', $this->actingAs($owner)->get('/dashboard/ads')->getContent());
    }

    public function test_banner_images_are_real_small_webp_files(): void
    {
        $files = collect(config('content.dashboard_offers.services'))->pluck('image')->push(config('content.dashboard_offers.advertising.image'));

        $this->assertCount(5, $files);
        foreach ($files as $file) {
            $path = public_path($file);
            $this->assertFileExists($path, "Missing banner image: $file");
            $head = file_get_contents($path, false, null, 0, 12);
            $this->assertSame('RIFF', substr($head, 0, 4), "$file is not a RIFF container");
            $this->assertSame('WEBP', substr($head, 8, 4), "$file is not a WebP image");
            $this->assertLessThan(100 * 1024, filesize($path), "$file is too heavy for a dashboard banner");
        }
    }

    public function test_overview_shows_the_four_service_banners_with_links_and_accessible_markup(): void
    {
        $user = User::factory()->create();

        $html = $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Services you may need')->getContent();

        foreach (['business-plan-writing', 'kyc-credit-check', 'manpower-supply', 'multilingual-translation'] as $slug) {
            $this->assertStringContainsString("images/dashboard/$slug.webp", $html);
            $this->assertStringContainsString('href="'.url($slug).'"', $html);
        }
        $this->assertStringContainsString('KYC and credit check', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
        $this->assertStringContainsString('alt=""', $html);          // card pictures are decorative: the title names them
        $this->assertStringContainsString('width="1280" height="376"', $html);   // reserved space, so the page does not jump while images load
        $this->assertStringContainsString('contact-us?service=KYC+and+credit+check', $html);
    }

    public function test_service_cards_do_not_repeat_the_banner_headline(): void
    {
        $user = User::factory()->create();
        $headline = config('content.services.business-plan-writing.headline');
        $firstParagraph = collect(config('content.services.business-plan-writing.blocks'))->firstWhere('t', 'p')['text'];

        $html = $this->actingAs($user)->get('/dashboard')->getContent();

        $this->assertStringContainsString(e(\Illuminate\Support\Str::limit($firstParagraph, 40, '')), $html);
        $this->assertSame(0, substr_count($html, '>'.e($headline).'<'), 'The card should not print the headline that is already in the banner');
    }

    public function test_free_plan_sees_the_advertising_banner_but_paid_plans_do_not(): void
    {
        $free = User::factory()->create();
        $premium = User::factory()->create(['plan' => 'premium', 'plan_expires_at' => now()->addMonth()]);

        $this->actingAs($free)->get('/dashboard')->assertSee('images/dashboard/advertising.webp', false)->assertSee(url('advertising-products'), false);
        $this->actingAs($free)->get('/billing')->assertSee('images/dashboard/advertising.webp', false);

        $this->actingAs($premium)->get('/dashboard')->assertDontSee('images/dashboard/advertising.webp', false);
        $this->actingAs($premium)->get('/billing')->assertDontSee('images/dashboard/advertising.webp', false);
    }

    public function test_a_missing_banner_file_is_skipped_instead_of_showing_a_broken_picture(): void
    {
        config(['content.dashboard_offers.services' => array_merge(config('content.dashboard_offers.services'), [
            ['slug' => 'accounting', 'title' => 'Accounting', 'image' => 'images/dashboard/does-not-exist.webp', 'w' => 1280, 'h' => 376, 'alt' => 'x'],
        ])]);
        config(['content.dashboard_offers.advertising.image' => 'images/dashboard/also-missing.webp']);

        $html = $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()->getContent();

        $this->assertStringNotContainsString('does-not-exist.webp', $html);
        $this->assertStringNotContainsString('also-missing.webp', $html);
        $this->assertStringContainsString('images/dashboard/kyc-credit-check.webp', $html);   // the good ones still show
    }

    private function enquiryDaysAgo(Ad $ad, int $days, int $n = 1): void
    {
        for ($i = 0; $i < $n; $i++) {
            $this->enquiry($ad)->forceFill(['created_at' => now()->subDays($days)->setTime(10, 0)])->save();
        }
    }

    public function test_chart_has_fourteen_days_oldest_first_with_zero_filled_gaps(): void
    {
        $owner = User::factory()->create();
        $ad = $this->ad($owner);
        $this->enquiryDaysAgo($ad, 0, 2);
        $this->enquiryDaysAgo($ad, 3, 1);
        $this->enquiryDaysAgo($ad, 13, 4);
        $this->enquiryDaysAgo($ad, 14, 9);   // outside the 14-day window

        $chart = $this->actingAs($owner)->get('/dashboard')->viewData('chart');

        $this->assertCount(14, $chart['days']);
        $this->assertSame(now()->subDays(13)->format('Y-m-d'), $chart['days'][0]['date']);
        $this->assertSame(now()->format('Y-m-d'), $chart['days'][13]['date']);
        $this->assertSame([4, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 0, 0, 2], array_column($chart['days'], 'count'));
        $this->assertSame(7, $chart['total']);
        $this->assertSame(4, $chart['max']);
    }

    public function test_change_vs_previous_period_is_real_and_never_invented(): void
    {
        $owner = User::factory()->create();
        $ad = $this->ad($owner);

        // Nothing earlier to compare with: no percentage at all
        $this->enquiryDaysAgo($ad, 1, 3);
        $this->assertNull($this->actingAs($owner)->get('/dashboard')->viewData('chart')['change']);

        // 3 now vs 2 in the 14 days before = +50%
        $this->enquiryDaysAgo($ad, 20, 2);
        $chart = $this->actingAs($owner)->get('/dashboard')->viewData('chart');
        $this->assertSame(2, $chart['previous']);
        $this->assertSame(50, $chart['change']);
    }

    public function test_chart_only_counts_enquiries_about_the_users_own_listings(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->enquiryDaysAgo($this->ad($owner), 1, 1);
        $this->enquiryDaysAgo($this->ad($other), 1, 5);
        $report = $this->ad($owner);
        $report->leads()->create(['name' => 'X', 'email' => 'x@example.com', 'message' => 'scam', 'source' => 'report']);

        $this->assertSame(1, $this->actingAs($owner)->get('/dashboard')->viewData('chart')['total']);
    }

    public function test_chart_with_no_enquiries_still_renders_and_says_so(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()
            ->assertSee('No enquiries yet. They appear here as soon as someone writes to you.');
    }

    public function test_chart_is_readable_without_seeing_it(): void
    {
        $owner = User::factory()->create();
        $this->enquiryDaysAgo($this->ad($owner), 2, 3);

        $html = $this->actingAs($owner)->get('/dashboard')->getContent();

        $this->assertStringContainsString('<caption>Enquiries per day, last 14 days</caption>', $html);
        $this->assertSame(14, preg_match_all('#<tr><td>\d+ \w{3}</td><td>\d+</td></tr>#', $html));
        $this->assertStringContainsString('3</span> enquiries', $html);   // the tooltip text
    }

    public function test_top_listings_are_live_only_ranked_by_views_and_capped_at_five(): void
    {
        $owner = User::factory()->create();
        foreach ([10, 50, 30, 70, 20, 60, 40] as $i => $views) {
            $this->ad($owner, ['title' => "Listing $views", 'views' => $views]);
        }
        $this->ad($owner, ['title' => 'Pending giant', 'views' => 9999, 'status' => 'pending']);

        $top = $this->actingAs($owner)->get('/dashboard')->viewData('topListings');

        $this->assertSame(['Listing 70', 'Listing 60', 'Listing 50', 'Listing 40', 'Listing 30'], $top->pluck('title')->all());
    }

    public function test_status_donut_matches_the_listing_counts(): void
    {
        $owner = User::factory()->create();
        $this->ad($owner);
        $this->ad($owner, ['status' => 'pending']);
        $this->ad($owner, ['status' => 'pending']);
        $this->ad($owner, ['status' => 'rejected']);

        $html = $this->actingAs($owner)->get('/dashboard')->getContent();

        $this->assertStringContainsString('aria-label="Live: 1, In review: 2, Rejected: 1"', $html);
        $this->assertStringContainsString('bg-amber-500', $html);   // legend colours are written out, so they survive the CSS build
    }

    public function test_sidebar_lists_every_account_page_and_marks_the_current_one(): void
    {
        $user = User::factory()->create();

        $html = $this->actingAs($user)->get('/dashboard/enquiries')->assertOk()->getContent();

        foreach (['Dashboard', 'My listings', 'Enquiries', 'Saved', 'Billing', 'Profile'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        $this->assertMatchesRegularExpression('#aria-current="page"[^>]*>\s*<svg[^>]*>.*?</svg>\s*<span class="flex-1">Enquiries</span>#s', $html);
        $this->assertStringNotContainsString('Review listings', $html);
    }

    public function test_admin_group_only_appears_for_admins_and_profile_uses_the_same_sidebar(): void
    {
        \Spatie\Permission\Models\Role::findOrCreate('admin');
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($admin)->get('/profile')->assertOk()->assertSee('Review listings')->assertSee('All enquiries')->assertSee('aria-label="Sidebar"', false);
        $this->actingAs(User::factory()->create())->get('/profile')->assertOk()->assertDontSee('Review listings');
    }

    public function test_sidebar_plan_card_offers_an_upgrade_or_a_renewal(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertSee('Your plan')->assertSee('Compare plans');
        $this->actingAs(User::factory()->create(['plan' => 'premium', 'plan_expires_at' => now()->addMonth()]))->get('/dashboard')
            ->assertSee('Valid until')->assertSee('checkout/premium-plan', false);
    }

    public function test_greeting_follows_the_time_of_day_and_uses_the_first_name(): void
    {
        $user = User::factory()->create(['name' => 'Layla Haddad']);

        foreach (['08:00' => 'Good morning, Layla', '14:00' => 'Good afternoon, Layla', '20:00' => 'Good evening, Layla'] as $time => $expected) {
            \Illuminate\Support\Carbon::setTestNow(now()->setTimeFromTimeString($time));
            $this->actingAs($user)->get('/dashboard')->assertSee($expected);
        }
        \Illuminate\Support\Carbon::setTestNow();
    }

    public function test_dashboard_pages_are_kept_out_of_search_engines(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertSee('<meta name="robots" content="noindex">', false);
    }

    public function test_scrolling_table_wrappers_are_positioned_so_screen_reader_text_cannot_stretch_the_page(): void
    {
        // An absolutely positioned sr-only label inside an overflow-x-auto box escapes the clipping unless the box is
        // position: relative. That once made every phone page 100px wider than the screen.
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $source = file_get_contents($file->getPathname());
            $this->assertSame(
                substr_count($source, 'overflow-x-auto'),
                substr_count($source, 'relative overflow-x-auto'),
                $file->getFilename().' has an overflow-x-auto wrapper that is not position: relative',
            );
        }
    }
}
