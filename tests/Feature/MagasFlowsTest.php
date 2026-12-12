<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\Country;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\NetworkMember;
use App\Models\Opportunity;
use App\Models\Post;
use App\Models\ServicePackage;
use App\Models\State;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MagasFlowsTest extends TestCase
{
    use RefreshDatabase;

    private function ad(array $attrs = []): Ad
    {
        $country = Country::firstOrCreate(['slug' => 'uae'], ['name' => 'UAE']);

        return Ad::create($attrs + [
            'type' => 'classified', 'country_id' => $country->id,
            'title' => 'Test Listing', 'slug' => 'test-listing', 'status' => 'published',
        ]);
    }

    public function test_public_pages_load(): void
    {
        foreach (['/', '/classifieds-general', '/classifieds-jobs', '/opportunities', '/blog', '/contact-us', '/accounting'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_listing_wrong_slug_redirects_to_canonical_url(): void
    {
        $ad = $this->ad();
        $this->get("/ad/uae/-/-/wrong-slug/{$ad->id}")->assertRedirect($ad->url())->assertStatus(301);
        $this->get(parse_url($ad->url(), PHP_URL_PATH))->assertOk()->assertSee('Test Listing');
    }

    public function test_unpublished_listing_is_hidden(): void
    {
        $ad = $this->ad(['status' => 'pending']);
        $this->get('/ad/uae/-/-/test-listing/'.$ad->id)->assertNotFound();
    }

    public function test_enquiry_creates_lead(): void
    {
        $ad = $this->ad();
        $this->post('/enquiry-store', [
            'type' => 'ad', 'id' => $ad->id, 'name' => 'Sam', 'email' => 'sam@example.com', 'message' => 'Hello',
        ])->assertSessionHas('status');

        $this->assertSame(1, Lead::where('leadable_id', $ad->id)->count());
    }

    public function test_contact_form_validates(): void
    {
        $this->post('/contact-us', ['name' => ''])->assertSessionHasErrors(['name', 'email', 'message']);
    }

    public function test_dashboard_requires_login(): void
    {
        $this->get('/dashboard/ads')->assertRedirect('/login');
    }

    public function test_user_can_create_listing_pending_review_and_not_edit_others(): void
    {
        $country = Country::create(['name' => 'UAE', 'slug' => 'uae']);
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->post('/dashboard/ads', [
            'type' => 'classified', 'country_id' => $country->id, 'title' => 'My Ad',
        ])->assertRedirect(route('dashboard.ads.index'));

        $ad = Ad::first();
        $this->assertSame('pending', $ad->status);
        $this->assertSame($user->id, $ad->user_id);

        $this->actingAs($other)->get(route('dashboard.ads.edit', $ad))->assertForbidden();
        $this->actingAs($other)->delete(route('dashboard.ads.destroy', $ad))->assertForbidden();
    }

    public function test_sitemap_lists_published_listing(): void
    {
        $ad = $this->ad();
        $this->get('/sitemap.xml')->assertOk()->assertSee($ad->url(), false);
    }

    private function admin(): User
    {
        Role::findOrCreate('admin');

        return User::factory()->create()->assignRole('admin');
    }

    public function test_admin_area_is_blocked_for_guests_and_normal_users(): void
    {
        $this->get('/admin/ads')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/ads')->assertForbidden();
    }

    public function test_admin_can_approve_pending_listing_and_it_goes_public(): void
    {
        $ad = $this->ad(['status' => 'pending']);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/ads')->assertOk()->assertSee('Test Listing');
        $this->actingAs($admin)->patch(route('admin.ads.approve', $ad))->assertSessionHas('status');

        $ad->refresh();
        $this->assertSame('published', $ad->status);
        $this->assertSame($admin->id, $ad->reviewed_by);
        $this->get(parse_url($ad->url(), PHP_URL_PATH))->assertOk();
    }

    public function test_rejection_needs_reason_and_keeps_listing_hidden(): void
    {
        $ad = $this->ad(['status' => 'pending']);
        $admin = $this->admin();

        $this->actingAs($admin)->patch(route('admin.ads.reject', $ad))->assertSessionHasErrors('rejection_reason');
        $this->actingAs($admin)->patch(route('admin.ads.reject', $ad), ['rejection_reason' => 'Spam'])->assertSessionHas('status');

        $this->assertSame('rejected', $ad->fresh()->status);
        $this->get('/ad/uae/-/-/test-listing/'.$ad->id)->assertNotFound();
    }

    public function test_normal_user_cannot_approve(): void
    {
        $ad = $this->ad(['status' => 'pending']);
        $this->actingAs(User::factory()->create())->patch(route('admin.ads.approve', $ad))->assertForbidden();
        $this->assertSame('pending', $ad->fresh()->status);
    }

    public function test_admin_sees_leads_and_can_mark_handled(): void
    {
        $ad = $this->ad();
        $lead = $ad->leads()->create(['name' => 'Sam', 'email' => 'lead-sender-7421@example.com', 'message' => 'Hi', 'source' => 'enquiry']);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/leads')->assertOk()->assertSee('Sam')->assertSee('Test Listing');
        $this->actingAs($admin)->patch(route('admin.leads.toggle', $lead));
        $this->assertNotNull($lead->fresh()->handled_at);
        $this->actingAs($admin)->get('/admin/leads')->assertDontSee('lead-sender-7421@example.com');
    }

    public function test_lead_pages_are_admin_only(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/leads')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/leads-export')->assertForbidden();
    }

    public function test_csv_export_neutralises_formula_injection(): void
    {
        Lead::create(['name' => '=HYPERLINK("http://evil")', 'email' => 'a@b.com', 'message' => 'x', 'source' => 'contact']);

        $csv = $this->actingAs($this->admin())->get('/admin/leads-export?filter=all')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_content_pages_load(): void
    {
        foreach (['/about-us', '/Faq', '/advertising-products', '/solutions', '/magas-network', '/services-ala-cart', '/services-packages'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/advertising-products')->assertSee('Premium user')->assertSee('$99');
    }

    public function test_package_enquiry_creates_lead_and_unknown_package_404s(): void
    {
        $pkg = ServicePackage::create(['name' => 'Auditing', 'slug' => 'auditing', 'tier' => 'package', 'price' => 500]);
        $this->get('/services-packages/auditing')->assertOk()->assertSee('Auditing');
        $this->post('/enquiry-store', ['type' => 'package', 'id' => $pkg->id, 'name' => 'Sam', 'email' => 's@example.com', 'message' => 'Hi'])
            ->assertSessionHas('status');
        $this->assertSame(1, $pkg->leads()->count());
        $this->get('/services-packages/missing')->assertNotFound();
    }

    public function test_api_and_partner_forms_record_their_source_and_reject_unknown_ones(): void
    {
        $base = ['name' => 'Sam', 'email' => 's@example.com', 'message' => 'Hi'];
        $this->post('/contact-us', $base + ['source' => 'api'])->assertSessionHas('status');
        $this->post('/contact-us', $base + ['source' => 'partner'])->assertSessionHas('status');
        $this->post('/contact-us', $base + ['source' => 'hacked'])->assertSessionHasErrors('source');
        $this->assertSame(['api', 'partner'], Lead::orderBy('id')->pluck('source')->all());
    }

    public function test_newsletter_signup_is_idempotent(): void
    {
        $this->post('/newsletter', ['email' => 'A@Example.com'])->assertSessionHas('newsletter');
        $this->post('/newsletter', ['email' => 'a@example.com'])->assertSessionHas('newsletter');
        $this->assertSame(1, Subscriber::count());
        $this->post('/newsletter', ['email' => 'nope'])->assertSessionHasErrors('email', null, 'newsletter');
    }

    public function test_home_page_keeps_the_live_site_section_order(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $positions = [];
        foreach (['slider', 'about-us', 'advertising', 'professionalServices', 'latest', 'featured', 'classifieds', 'insights', 'blog', 'network'] as $id) {
            $pos = strpos($html, 'id="'.$id.'"');
            $this->assertNotFalse($pos, "Section #$id is missing from the home page");
            $positions[] = $pos;
        }
        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions, 'Home page sections are out of order compared with the live site');
    }

    public function test_main_menu_matches_the_live_site_grouping(): void
    {
        $labels = array_column(config('magas.menu'), 'label');
        $this->assertSame(['SMEs', "PRO's", 'Opportunities', 'Insights', 'Services', 'Network'], $labels);
        $this->get('/')->assertSee('Request a service')->assertSee('Advertise');
    }

    public function test_provider_search_filters_by_industry_and_state_and_lists_states(): void
    {
        $country = Country::create(['name' => 'UAE', 'slug' => 'uae']);
        $dubai = State::create(['country_id' => $country->id, 'name' => 'Dubai', 'slug' => 'dubai']);
        $bank = Industry::create(['name' => 'Banking', 'slug' => 'banking']);
        $oil = Industry::create(['name' => 'Mining', 'slug' => 'mining']);
        $make = fn ($title, $industry) => Ad::create(['type' => 'pro_standard', 'country_id' => $country->id, 'state_id' => $dubai->id, 'industry_id' => $industry->id, 'title' => $title, 'slug' => Str::slug($title), 'status' => 'published']);
        $make('Bank Person', $bank);
        $make('Miner Person', $oil);

        $this->get('/pro-standard?industry=banking&country=uae&state=dubai')->assertSee('Bank Person')->assertDontSee('Miner Person');
        $this->get('/pro-standard?industry=banking&state=sharjah')->assertDontSee('Bank Person');
        $this->getJson('/locations/uae/states')->assertOk()->assertJsonFragment(['slug' => 'dubai']);
        $this->getJson('/locations/nowhere/states')->assertNotFound();
    }

    public function test_contact_details_are_hidden_from_guests_but_shown_after_login(): void
    {
        $ad = $this->ad(['contact_email' => 'owner@example.com', 'contact_phone' => '+971500000000']);
        $path = parse_url($ad->url(), PHP_URL_PATH);

        $this->get($path)->assertOk()->assertSee('Log in to view details')->assertDontSee('owner@example.com')->assertDontSee('+971500000000');
        $this->actingAs(User::factory()->create())->get($path)->assertOk()->assertSee('owner@example.com')->assertSee('+971500000000');
    }

    public function test_detail_page_shows_reference_similar_ads_and_back_next(): void
    {
        $a = $this->ad(['slug' => 'a', 'title' => 'First Co']);
        $b = $this->ad(['slug' => 'b', 'title' => 'Second Co']);
        $c = $this->ad(['slug' => 'c', 'title' => 'Third Co']);

        $this->get(parse_url($b->url(), PHP_URL_PATH))->assertOk()
            ->assertSee('MAGAS-'.$b->id)->assertSee('Similar ads')->assertSee('First Co')->assertSee('Third Co')
            ->assertSee($a->url(), false)->assertSee($c->url(), false);
    }

    public function test_favorite_toggles_and_requires_login(): void
    {
        $ad = $this->ad();
        $user = User::factory()->create();

        $this->post(route('ads.favorite', $ad))->assertRedirect('/login');
        $this->actingAs($user)->post(route('ads.favorite', $ad));
        $this->assertTrue($user->favorites()->whereKey($ad->id)->exists());
        $this->actingAs($user)->post(route('ads.favorite', $ad));
        $this->assertFalse($user->favorites()->whereKey($ad->id)->exists());
    }

    public function test_pending_listing_cannot_be_favorited(): void
    {
        $ad = $this->ad(['status' => 'pending']);
        $this->actingAs(User::factory()->create())->post(route('ads.favorite', $ad))->assertNotFound();
    }

    public function test_report_creates_a_lead_with_report_source_and_rejects_other_sources(): void
    {
        $ad = $this->ad();
        $base = ['type' => 'ad', 'id' => $ad->id, 'name' => 'Sam', 'email' => 's@example.com', 'message' => 'Looks fake'];

        $this->post('/enquiry-store', $base + ['source' => 'report'])->assertSessionHas('status');
        $this->assertSame('report', $ad->leads()->first()->source);
        $this->post('/enquiry-store', $base + ['source' => 'admin'])->assertSessionHasErrors('source');
    }

    public function test_footer_and_extra_service_pages_exist(): void
    {
        foreach (['/terms-of-use', '/trading', '/travel-tourism', '/advertising'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/')->assertSee('Managed services')->assertSee('Outsource to us')->assertSee('Sectors');
    }

    public function test_service_pages_render_the_extracted_live_content(): void
    {
        $this->get('/accounting')->assertOk()
            ->assertSee('Your Business Is Our Priority: Accounting Services Designed Around You')
            ->assertSee('Request accounting')->assertSee('Bookkeeping');
        $this->get('/oil-gas')->assertOk()->assertSee('Oil and gas');
        foreach (array_diff(config('magas.services'), ['media-and-pr']) as $slug) {
            $this->assertNotEmpty(config("content.services.$slug.blocks"), "No content for service $slug");
        }
    }

    public function test_contact_page_lists_both_offices(): void
    {
        $this->get('/contact-us')->assertOk()->assertSee('MAGAS International LLC')->assertSee('MAGAS Services Private Limited')->assertSee('Margao');
    }

    public function test_login_page_offers_sign_up_and_password_toggle(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign up for free')->assertSee('Show');
    }

    public function test_home_slideshow_can_be_paused_and_announces_itself(): void
    {
        $this->get('/')->assertOk()->assertSee('Pause slideshow')->assertSee('aria-live="polite"', false)->assertSee('aria-roledescription="carousel"', false);
    }

    public function test_home_has_structured_data_and_share_tags(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('"@type":"Organization"', $html);
        $this->assertStringContainsString('"@type":"SearchAction"', $html);
        $this->assertStringContainsString('property="og:title"', $html);
        $this->assertStringContainsString('rel="canonical"', $html);
        // JSON-LD must be valid JSON, or search engines ignore it
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $this->assertNotNull(json_decode($m[1], true), 'JSON-LD is not valid JSON');
    }

    private function listings(int $n, array $attrs = []): void
    {
        $country = Country::firstOrCreate(['slug' => 'uae'], ['name' => 'UAE']);
        foreach (range(1, $n) as $i) {
            Ad::create($attrs + ['type' => 'sme', 'country_id' => $country->id, 'title' => "Listing $i", 'slug' => "listing-$i", 'status' => 'published', 'views' => $i * 10]);
        }
    }

    public function test_listing_sort_orders_by_views_and_ignores_unknown_values(): void
    {
        $this->listings(3);

        $html = $this->get('/sme?sort=views')->assertOk()->getContent();
        $this->assertTrue(strpos($html, 'Listing 3') < strpos($html, 'Listing 1'), 'Most viewed should list Listing 3 before Listing 1');
        $this->get('/sme?sort=drop-table')->assertOk();   // unknown sort falls back, never errors
    }

    public function test_results_bar_reports_the_shown_range_and_total(): void
    {
        $this->listings(15);

        $this->get('/sme')->assertOk()->assertSee('Showing')->assertSeeInOrder(['1', '12', 'of', '15', 'results']);
        $this->get('/sme?page=2')->assertOk()->assertSeeInOrder(['13', '15', 'of', '15']);
    }

    public function test_active_filter_chips_link_to_the_page_without_that_filter(): void
    {
        $country = Country::create(['name' => 'UAE', 'slug' => 'uae']);
        State::create(['country_id' => $country->id, 'name' => 'Dubai', 'slug' => 'dubai']);

        $html = $this->get('/sme?q=abc&country=uae&state=dubai')->assertOk()->assertSee('Country: UAE')->assertSee('Location: Dubai')->assertSee('Keyword: abc')->getContent();

        // Removing the country must also drop the location, which only makes sense inside a country
        preg_match('~href="([^"]+)#results"\s+class="[^"]*"\s+aria-label="Remove filter: Country: UAE"~', $html, $m);
        $this->assertNotEmpty($m, 'No removable chip found for the country filter');
        $this->assertStringNotContainsString('country=', html_entity_decode($m[1]));
        $this->assertStringNotContainsString('state=', html_entity_decode($m[1]));
        $this->assertStringContainsString('q=abc', html_entity_decode($m[1]));
    }

    public function test_filtered_and_resorted_pages_are_noindex_but_the_main_page_is_not(): void
    {
        $this->listings(2);

        $this->get('/sme')->assertOk()->assertDontSee('noindex', false);
        $this->get('/sme?q=&category=&country=')->assertOk()->assertDontSee('noindex', false);   // an empty submitted form is still the main page
        $this->get('/sme?q=listing')->assertOk()->assertSee('<meta name="robots" content="noindex,follow">', false);
        $this->get('/sme?sort=views')->assertOk()->assertSee('noindex,follow', false);
        $this->get('/opportunities?industry=finance')->assertOk()->assertSee('noindex,follow', false);
    }

    public function test_listing_page_does_not_run_a_query_per_card(): void
    {
        $this->listings(12);

        \DB::enableQueryLog();
        $this->get('/sme')->assertOk();
        $queries = count(\DB::getQueryLog());

        // 12 cards must cost the same few queries as 1 card. A per-card query would push this past 30.
        $this->assertLessThan(20, $queries, "Listing page ran $queries queries");
    }

    public function test_logo_is_served_in_header_and_footer(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('images/magas-logo.png', $html);
        $this->assertStringContainsString('images/magas-logo-white.png', $html);
        $this->assertFileExists(public_path('images/magas-logo.png'));
        $this->assertFileExists(public_path('images/magas-logo-white.png'));
    }

    public function test_about_page_has_every_section_of_the_live_page(): void
    {
        $this->get('/about-us')->assertOk()
            ->assertSee('It\'s not social media.')->assertSee('#Servicemedia')
            ->assertSee('We defined the concept of "Service Media"', false)
            ->assertSee('Your complete 360° ecosystem')
            ->assertSee('Why MAGAS stands out')
            ->assertSee('Our unique selling proposition and competitive edge')
            ->assertSee('How MAGAS helps')
            ->assertSee('For investors')
            ->assertSee('Frequently asked questions');
    }

    public function test_about_page_content_is_complete_and_the_comparison_is_accessible(): void
    {
        $about = config('content.about');

        $this->assertCount(6, $about['ecosystem']['modules']);
        $this->assertCount(8, $about['comparison']['rows']);
        foreach ($about['comparison']['rows'] as $row) {
            $this->assertCount(3, $row, 'Each comparison row needs a topic plus a MAGAS side and a social media side');
            $this->assertNotContains('', $row);
        }
        $this->assertCount(7, $about['audiences']);

        $html = $this->get('/about-us')->getContent();
        $this->assertStringContainsString('role="table"', $html);
        $this->assertSame(8 + 1, substr_count($html, 'role="rowheader"') + 1);   // one row header per comparison row
        $this->assertStringContainsString('Targeted platform', $html);
        $this->assertStringContainsString('Monetisation opportunities', $html);
    }

    public function test_about_page_seo_and_links_use_the_live_title_and_configured_email(): void
    {
        $html = $this->get('/about-us')->assertOk()->getContent();

        $this->assertStringContainsString('<title>About MAGAS | Business Growth Platform for Entrepreneurs, Startups &amp; SMEs | MAGAS</title>', $html);
        $this->assertStringContainsString('shared-economy solutions that empower entrepreneurs', $html);
        $this->assertStringContainsString('mailto:'.config('content.contact.email'), $html);
        $this->assertStringContainsString('All '.count(config('content.faq')).' questions', $html);
    }

    public function test_about_page_shows_six_faq_questions_not_all_of_them(): void
    {
        $faq = config('content.faq');
        $html = $this->get('/about-us')->getContent();

        $this->assertStringContainsString(e($faq[0]['q']), $html);
        $this->assertStringContainsString(e($faq[5]['q']), $html);
        $this->assertStringNotContainsString(e($faq[10]['q']), $html);
    }

    public function test_home_slider_mixes_text_slides_with_real_banner_images_that_exist(): void
    {
        $slides = config('content.slides');
        $this->assertCount(10, $slides);
        $withImage = array_filter($slides, fn ($slide) => $slide[4] !== null);
        $this->assertCount(6, $withImage);
        $this->assertStringEndsWith('main-slider.jpeg', $slides[0][4]['src'], 'The client banner is the first slide');

        $html = $this->get('/')->assertOk()->getContent();
        foreach ($withImage as [$head, , , , $image]) {
            $this->assertFileExists(public_path($image['src']));
            $this->assertStringContainsString(asset($image['src']), $html);
            $this->assertStringContainsString('width="'.$image['w'].'" height="'.$image['h'].'"', $html);   // reserved space, no layout shift
            $this->assertNotSame('', $image['alt']);
        }
    }

    public function test_slider_slides_share_one_cell_and_hide_inactive_ones_from_everyone(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertSame(10, substr_count($html, 'col-start-1 row-start-1'));   // stacked, so the height never changes between slides
        $this->assertSame(10, substr_count($html, ':inert="i !=='));            // inactive slides cannot be tabbed to
        $this->assertSame(10, substr_count($html, ':aria-hidden="i !=='));      // and are hidden from screen readers
        $this->assertStringContainsString('duration-100', $html);              // leaves fast...
        $this->assertStringContainsString('delay-100', $html);                 // ...and the next one arrives just after
    }

    public function test_only_images_after_the_first_slide_are_lazy_loaded(): void
    {
        $html = $this->get('/')->getContent();
        preg_match_all('#<img[^>]+images/dashboard/[^>]+>#', $html, $m);

        $this->assertNotEmpty($m[0]);
        $this->assertStringNotContainsString('loading="lazy"', array_shift($m[0]), 'The first banner is on screen at once, so it loads at once');
        foreach ($m[0] as $tag) {
            $this->assertStringContainsString('loading="lazy"', $tag, 'Banner images are not needed until their slide shows');
        }
    }

    public function test_home_network_section_is_just_logos_with_one_button_to_join_the_elite_membership(): void
    {
        NetworkMember::create(['name' => 'Acme Trading', 'type' => 'client', 'sort' => 1, 'logo' => 'images/network/cranmore.webp']);
        NetworkMember::create(['name' => 'Bolt Works', 'type' => 'partner', 'sort' => 1, 'logo' => 'images/network/splendour.webp']);

        $html = $this->get('/')->assertOk()->getContent();
        preg_match('#<section id="network".*?</section>#s', $html, $m);
        $network = $m[0];

        $this->assertStringContainsString('alt="Acme Trading"', $network);                  // clients and partners together, as logos
        $this->assertStringContainsString('alt="Bolt Works"', $network);
        $this->assertSame(2, substr_count($network, '<img'));
        $this->assertStringNotContainsString('role="tablist"', $network);                    // no Clients and Partners tabs
        $this->assertStringNotContainsString('Clients (', $network);                         // no counts
        $this->assertStringNotContainsString('>Acme Trading<', $network);                    // the name is only in the alt text, not printed under the logo
        $this->assertStringNotContainsString('Become an Associate', $network);               // one call to action only
        $this->assertStringNotContainsString('View all', $network);
        $this->assertStringContainsString('href="'.url('magas-network#apply').'"', $network);
        $this->assertStringContainsString('>Join the Elite Membership<', $network);
    }

    public function test_home_network_section_shows_at_most_twelve_logos(): void
    {
        foreach (range(1, 9) as $i) {
            NetworkMember::create(['name' => "Client $i", 'type' => 'client', 'sort' => $i]);
        }
        foreach (range(1, 9) as $i) {
            NetworkMember::create(['name' => "Partner $i", 'type' => 'partner', 'sort' => $i]);
        }

        $html = $this->get('/')->assertOk()->getContent();
        preg_match('#<section id="network".*?</section>#s', $html, $m);

        // The controller hands over six of each; together that is twelve logo tiles.
        $this->assertSame(12, substr_count($m[0], '<li class="flex h-[6.25rem] w-[7.5rem]'));
    }

    public function test_the_elite_membership_button_leads_to_the_apply_section_on_the_network_page(): void
    {
        $this->get('/magas-network')->assertOk()->assertSee('id="apply"', false);
    }

    public function test_home_prices_match_the_advertise_page_and_what_checkout_charges(): void
    {
        $products = collect(config('content.products'))->pluck('price', 'name');

        $this->assertSame('$199', $products['SMEs']);
        $this->assertSame('$299', $products['Opportunities']);
        $this->assertSame('$399', $products['Service packages']);
        $this->assertSame('$499', $products['Whitepapers and PR']);
        $this->assertSame('$499', collect(config('content.plans'))->firstWhere('code', 'EU')['price']);   // Elite starts at $499 per 3 months; the tile says $999 yearly as on the live site
    }

    public function test_opportunity_cards_show_a_compact_investment_range_only_when_one_exists(): void
    {
        $country = Country::create(['name' => 'UAE', 'slug' => 'uae']);
        Opportunity::create(['title' => 'Cafe for sale', 'slug' => 'cafe', 'country_id' => $country->id, 'summary' => 's', 'investment_min' => 40000, 'investment_max' => 1200000]);
        Opportunity::create(['title' => 'Unpriced deal', 'slug' => 'unpriced', 'country_id' => $country->id, 'summary' => 's']);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Invest 40k to 1.2M', $html);
        $this->assertSame(1, substr_count($html, 'Invest '));   // no pill, and no "0 to 0", for the deal without a range
    }

    public function test_opportunity_page_shows_facts_and_related_deals_and_skips_a_missing_range(): void
    {
        $country = Country::create(['name' => 'UAE', 'slug' => 'uae']);
        $priced = Opportunity::create(['title' => 'Cafe for sale', 'slug' => 'cafe', 'country_id' => $country->id, 'summary' => 'A busy cafe', 'body' => 'Full details here', 'investment_min' => 40000, 'investment_max' => 1200000]);
        $unpriced = Opportunity::create(['title' => 'Unpriced deal', 'slug' => 'unpriced', 'country_id' => $country->id, 'summary' => 's']);

        $this->get('/opportunities/cafe')->assertOk()
            ->assertSee('40,000 to 1,200,000')
            ->assertSee('About this opportunity')
            ->assertSee('More opportunities')
            ->assertSee('Unpriced deal');

        $this->get('/opportunities/unpriced')->assertOk()
            ->assertDontSee('0 to 0')
            ->assertDontSee('Investment</dt>', false);
    }

    public function test_blog_cards_show_a_date_and_a_read_time_worked_out_from_the_text(): void
    {
        Post::create(['title' => 'Long read', 'slug' => 'long-read', 'kind' => 'blog', 'excerpt' => 'e', 'body' => str_repeat('word ', 1000), 'published_at' => now()->subDay()]);
        Post::create(['title' => 'Short note', 'slug' => 'short-note', 'kind' => 'blog', 'excerpt' => 'e', 'body' => 'just a few words', 'published_at' => now()->subHours(2)]);

        $this->get('/')->assertOk()->assertSee('5 min read')->assertSee('1 min read')->assertSee(now()->subDay()->format('j M Y'));
    }

    // ---- The home page must keep the live site's skeleton. The client asked for the same structure with a modern design. ----

    public function test_home_about_strip_is_just_the_headline_paragraph_and_four_field_search(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('#<section id="about-us".*?</section>#s', $html, $m);
        $strip = $m[0];

        $this->assertStringContainsString("World's first online business ecosystem", $strip);
        $this->assertStringContainsString('Read more', $strip);
        $this->assertSame(4, substr_count($strip, '<select'));                    // service type, industry, country, location
        $this->assertStringContainsString('Find service provider', $strip);
        $withoutHoverCards = preg_replace('#<a id="tile-tip-\d".*?</a>\s*</div>\s*</li>#s', '', $html);   // the product tiles' hover cards say who each product is for
        $withoutHoverCards = preg_replace('#<a [^>]*data-featured-product.*?</a>#s', '', $withoutHoverCards);   // so do the featured product adverts
        foreach (['Service spotlight', 'Watch the MAGAS video', 'clients in the MAGAS Network', 'Businesses', 'Professionals'] as $extra) {
            $this->assertStringNotContainsString($extra, $withoutHoverCards, "'$extra' is not part of the live site's skeleton");
        }
    }

    public function test_pick_a_product_has_eight_compact_tiles_in_the_live_order_in_one_row(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('#<section id="advertising".*?</section>#s', $html, $m);
        $tiles = $m[0];

        $this->assertSame(8, substr_count($tiles, '<li class="group relative flip-scene">'));
        $visible = preg_replace('#<a id="tile-tip-\d".*?</a>\s*</div>\s*</li>#s', '</li>', $tiles);      // the tiles as seen without hovering
        $visible = preg_replace('#<a [^>]*data-featured-product.*?</a>#s', '', $visible);              // and without the featured product advert under them
        $this->assertMatchesRegularExpression('#SMEs.*PRO(?:\'|&\#039;)s.*Opportunities.*Classifieds.*Whitepapers.*Blogs.*Service packages.*Elite Network#s', $tiles);
        $this->assertSame(3, preg_match_all('#badge-verified[^>]*>Free<#', $visible));   // PRO's, Classifieds, Blogs, as on the live site
        $this->assertStringNotContainsString('$', $visible, 'Prices show only in the hover cards, not on the tiles themselves');
        $this->assertStringContainsString('lg:grid-cols-8', $tiles);                                    // a single row on wide screens, as the client asked
        $this->assertStringContainsString('sm:grid-cols-4', $tiles);                                    // two rows of four on tablets, two across on phones
    }

    public function test_main_sections_have_centred_titles_with_an_underline(): void
    {
        $html = html_entity_decode($this->get('/')->assertOk()->getContent(), ENT_QUOTES);

        $this->assertSame(5, substr_count($html, 'mx-auto mt-3 block h-1 w-14 rounded-full bg-brand-500'));   // Pick, Procure, Featured, Opportunities and classifieds, Insights
        foreach (['Pick a product to advertise', 'Procure premium services', "Featured PRO's", 'Latest opportunities and classifieds', 'Insights'] as $title) {
            $this->assertStringContainsString($title, $html);
        }
    }

    public function test_every_row_has_its_view_more_button_underneath_and_its_post_button_on_top(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // Procure services, SMEs, PRO Premium, PRO Standard, Opportunities, Classifieds, Whitepapers, Videos, Blogs
        $this->assertSame(9, substr_count($html, '>View more<'));
        foreach (['List in SMEs', 'Post in Premium', 'Post in Standard', 'Upgrade to Premium', 'Post in Opportunities', 'Post in Classifieds', 'Post in Whitepapers and PR', 'Post in Blogs'] as $label) {
            $this->assertStringContainsString($label, $html, "Missing button: $label");
        }
        // The Elite Network section is logos and one button to join, so there is no "View all" anywhere on the page now.
        $this->assertSame(0, substr_count($html, '>View all<'));
        preg_match('#<section id="network".*?</section>#s', $html, $network);
        $this->assertStringContainsString('>Join the Elite Membership<', $network[0]);
    }

    public function test_pro_premium_row_comes_before_pro_standard_and_both_are_plain_rows(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertLessThan(strpos($html, 'PRO Standard</h3>'), strpos($html, 'PRO Premium</h3>'));
        $this->assertStringNotContainsString('Featured placement', $html);
        $this->assertStringNotContainsString('bg-brand-50/60', $html);       // no tinted panel around the Premium row
    }

    public function test_sme_row_is_a_carousel_with_arrows_beside_the_cards(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('#<section id="latest".*?</section>#s', $html, $m);

        $this->assertStringContainsString('aria-label="Scroll left"', $m[0]);
        $this->assertStringContainsString('aria-label="Scroll right"', $m[0]);
        $this->assertStringContainsString('absolute start-0 top-1/2', $m[0]);   // the arrows sit on the row's edges, not in a header
        $this->assertStringContainsString('List in SMEs', $m[0]);
    }

    public function test_home_body_has_the_enquiry_sectors_and_join_panels_after_the_main_sections(): void
    {
        Industry::create(['name' => 'Legal', 'slug' => 'legal']);
        $html = $this->get('/')->assertOk()->getContent();

        // The main sections come first in the page (good for search engines and phones); wide screens move the rails beside them.
        $this->assertLessThan(strpos($html, 'Send your enquiry'), strpos($html, 'Pick a product to advertise'));
        $this->assertLessThan(strpos($html, 'Sectors we specialise'), strpos($html, 'Recent'));

        preg_match('#<aside aria-label="Enquiry and sectors".*?</aside>#s', $html, $left);
        $this->assertStringContainsString('action="'.url('contact-us').'"', $left[0]);            // reuses the existing enquiry endpoint
        $this->assertStringContainsString('Sign up free', $left[0]);
        $this->assertStringContainsString('?industry=', $left[0]);                                // each sector links to the filtered listings

        $this->assertStringNotContainsString('aria-label="Banner ads"', $html);                  // the ad column was removed at the client's request
    }

    public function test_enquiry_from_the_home_page_rail_is_saved_as_a_lead(): void
    {
        $this->post('/contact-us', ['name' => 'Rail Visitor', 'email' => 'rail@example.com', 'message' => 'Hello from the home page'])->assertRedirect();

        $this->assertDatabaseHas('leads', ['email' => 'rail@example.com', 'source' => 'contact']);
    }
}
