<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\NetworkMember;
use App\Models\ServicePackage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeServicesTest extends TestCase
{
    use RefreshDatabase;

    private function section(string $html, string $id): string
    {
        preg_match('#<section id="'.$id.'".*?</section>#s', $html, $m);

        return $m[0] ?? '';
    }

    // ---- no ad spaces anywhere ----

    public function test_there_are_no_ad_space_blocks_on_any_page(): void
    {
        foreach (['/', '/home-classic', '/about-us', '/sme', '/pro-premium', '/advertising-products', '/services-ala-cart'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('Ad space', $html, $url);
            $this->assertStringNotContainsString('aria-label="Banner ads"', $html, $url);
        }
    }

    // ---- links behind the icons, matching the live site ----

    public function test_each_product_icon_leads_to_its_landing_page(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('#<section id="advertising".*?</section>#s', $html, $m);
        preg_match_all('#<li class="group relative flip-scene">\s*<div class="flip-card[^"]*">\s*<a href="([^"]+)"#', $m[0], $links);

        $this->assertSame(
            [url('landing/sme'), url('landing/premium'), url('landing/opportunity'), url('landing/classifieds'), url('landing/whitepaper'), url('landing/blog'), url('services-packages'), url('magas-network#apply')],
            $links[1],
        );
    }

    public function test_premium_services_links_match_the_live_site(): void
    {
        ServicePackage::create(['name' => 'Accounting Package', 'slug' => 'accounting-package', 'tier' => 'package', 'price' => 499]);
        $section = $this->section($this->get('/')->assertOk()->getContent(), 'professionalServices');

        $this->assertStringContainsString('href="'.url('solutions').'"', $section);                                // API's and tools
        $this->assertStringContainsString('href="'.url('advertising-products#solutions').'"', $section);          // Advertising solutions
        foreach ([1 => 'Advisory', 2 => 'Corporate services', 3 => 'Capital', 4 => 'Technology'] as $type => $group) {
            $this->assertStringContainsString('href="'.url('services-ala-cart?type='.$type).'"', $section, "$group card");
        }
        $this->assertStringContainsString('href="'.url('services-packages/accounting-package').'"', $section);   // each package has its own page
    }

    public function test_view_more_leads_to_the_page_of_the_tab_you_are_on(): void
    {
        $section = $this->section($this->get('/')->assertOk()->getContent(), 'professionalServices');

        preg_match('#<a href="[^"]*" x-bind:href="([^"]+)" class="btn btn-secondary btn-sm">View more</a>#', $section, $viewMore);
        foreach (['solutions', 'advertising-products', 'services-ala-cart', 'services-packages'] as $path) {
            $this->assertStringContainsString($path, $viewMore[1], "View more for $path");
        }
        $this->assertStringContainsString('[tab]', $viewMore[1]);                                                   // picked by the tab you are on
        $this->assertSame(1, substr_count($section, '>View more<'));
    }

    // ---- Service a la carte ----

    public function test_home_a_la_carte_tab_shows_the_four_categories_with_their_services(): void
    {
        $section = $this->section($this->get('/')->assertOk()->getContent(), 'professionalServices');

        foreach (config('content.a_la_carte') as $group => $items) {
            $this->assertStringContainsString($group, $section);
            foreach ($items as $item) {
                $this->assertStringContainsString('>'.$item.'</button>', $section, "$item is selectable");
            }
        }
    }

    public function test_a_la_carte_page_opens_the_category_from_the_type_in_the_address(): void
    {
        foreach ([1 => 'Advisory', 2 => 'Corporate services', 3 => 'Capital', 4 => 'Technology'] as $type => $group) {
            $this->get('/services-ala-cart?type='.$type)->assertOk()->assertSee("tab: '".$group."'", false);
        }
        $this->get('/services-ala-cart')->assertOk()->assertSee("tab: 'Advisory'", false);
        $this->get('/services-ala-cart?type=99')->assertOk()->assertSee("tab: 'Technology'", false);          // out of range: the nearest category
        $this->get('/services-ala-cart?type=abc')->assertOk()->assertSee("tab: 'Advisory'", false);
    }

    public function test_picking_a_service_shows_inquire_now_and_it_opens_the_form_instead_of_redirecting(): void
    {
        $html = $this->get('/services-ala-cart')->assertOk()->getContent();

        $this->assertStringContainsString('Inquire now', $html);
        $this->assertStringContainsString("\$dispatch('open-inquiry', { service: selected.name })", $html);   // opens the form on this page
        preg_match('#<main.*?</main>#s', $html, $main);
        $this->assertStringNotContainsString('contact-us?service=', $main[0]);                                  // nothing on the page sends the visitor away
        $this->assertStringContainsString('id="service-detail"', $html);                                       // the picked service sits beside the list, ready to inquire
    }

    public function test_services_with_a_page_of_their_own_offer_learn_more(): void
    {
        $html = $this->get('/services-ala-cart')->assertOk()->getContent();

        $this->assertStringContainsString('href="'.url('accounting').'"', $html);                             // the Accounting group links to its page
        $this->assertStringContainsString('\u0022url\u0022:null', $html);                                               // e.g. Forensic Audit has none, so it only offers the inquiry
        $this->assertStringContainsString('Learn more', $html);
    }

    public function test_a_la_carte_page_shows_sub_categories_and_what_each_service_includes(): void
    {
        $html = $this->get('/services-ala-cart')->assertOk()->getContent();

        foreach (config('content.service_catalogue') as $category => $groups) {
            $this->assertStringContainsString('>'.$category.'</span>', $html);                 // the category card
            $this->assertStringContainsString(collect($groups)->flatten()->count().' services', $html);   // with its service count
            foreach ($groups as $heading => $items) {
                if ($heading !== '') {
                    $this->assertStringContainsString($heading, $html, "$heading sub-category is listed");
                }
                foreach ($items as $item) {
                    $this->assertStringContainsString(e($item), $html, "$item is listed");
                }
            }
        }
        // Services that have a breakdown on the live site show it when picked.
        $this->assertStringContainsString('Business Structuring', $html);
        $this->assertStringContainsString('Brand Positioning', $html);
        $this->assertStringContainsString('id="service-detail"', $html);
    }

    // ---- the Business inquiry form on the same page ----

    public function test_the_inquiry_form_is_on_every_public_page_ready_to_open(): void
    {
        foreach (['/', '/services-ala-cart', '/about-us'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('data-inquiry-modal', $html, $url);
            $this->assertStringContainsString('role="dialog" aria-modal="true"', $html, $url);
            $this->assertStringContainsString('Business inquiry', $html, $url);
            $this->assertStringContainsString('@open-inquiry.window', $html, $url);
        }
    }

    public function test_the_inquiry_form_sends_in_the_background_and_gets_json_back(): void
    {
        $this->postJson('/contact-us', ['name' => 'Sam', 'email' => 'sam@example.com', 'message' => 'I would like to inquire about: Accounting.'])
            ->assertOk()->assertExactJson(['message' => 'Thanks, we will get back to you shortly.']);

        $this->assertDatabaseHas('leads', ['email' => 'sam@example.com', 'source' => 'contact']);
        $this->assertSame(1, Lead::count());
    }

    public function test_a_bad_inquiry_comes_back_as_errors_for_the_form_to_show(): void
    {
        $this->postJson('/contact-us', ['name' => '', 'email' => 'nope', 'message' => ''])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'email', 'message']);

        $this->assertSame(0, Lead::count());
    }

    public function test_the_ordinary_contact_form_still_redirects_back_with_a_message(): void
    {
        $this->from('/contact-us')->post('/contact-us', ['name' => 'Sam', 'email' => 'sam@example.com', 'message' => 'Hello'])
            ->assertRedirect('/contact-us')->assertSessionHas('status');
    }

    // ---- the featured product advert ----

    public function test_a_featured_product_advert_sits_under_the_product_tiles(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $section = $this->section($html, 'advertising');

        $this->assertStringContainsString('data-featured-product', $section);
        $this->assertStringContainsString('Best selling services and products', $section);
        $this->assertStringContainsString('href="'.url('landing/sme').'" data-featured-product', $section);
        $this->assertStringContainsString('href="'.url('landing/premium').'" data-featured-product', $section);
        $this->assertStringContainsString('$199', $section);                                                   // the price comes from the product data
        $this->assertStringContainsString('Advertise now', $section);
    }

    public function test_which_product_is_featured_is_a_setting(): void
    {
        config(['magas.featured_product' => 'Blogs']);
        $section = $this->section($this->get('/')->assertOk()->getContent(), 'advertising');
        $this->assertMatchesRegularExpression('#href="'.preg_quote(url('landing/blog'), '#').'" data-featured-product#', $section);
        $this->assertStringContainsString('>Free<', $section);

        config(['magas.featured_product' => 'Nothing like this']);
        $this->assertStringNotContainsString('data-featured-product', $this->get('/')->assertOk()->getContent());
    }

    // ---- Landing pages, as on the live site ----

    public function test_every_landing_page_of_the_live_site_exists_with_its_own_content(): void
    {
        $expect = ['sme' => 'Get found by buyers in India and the Arabian Gulf', 'premium' => 'Your skills deserve more than visibility', 'opportunity' => 'right investors', 'classifieds' => 'job openings', 'whitepaper' => 'Publish your expertise', 'blog' => 'Publish your story'];
        foreach ($expect as $slug => $heading) {
            $html = $this->get('/landing/'.$slug)->assertOk()->getContent();
            $this->assertStringContainsString($heading, $html, $slug);
            $this->assertStringContainsString('data-landing-cta', $html, $slug);
            $this->assertStringContainsString('Frequently asked questions', $html, $slug);
        }
        $this->get('/landing/nothing-here')->assertNotFound();
    }

    public function test_landing_page_prices_match_the_live_site_and_the_period_picker_is_there(): void
    {
        foreach (['sme' => 199, 'premium' => 99, 'opportunity' => 299, 'whitepaper' => 499] as $slug => $price) {
            $html = $this->get('/landing/'.$slug)->assertOk()->getContent();
            $this->assertStringContainsString('base: '.$price, $html, $slug);
            $this->assertStringContainsString('save 20%', $html, $slug);
        }
        $this->assertStringNotContainsString('data-landing-price', $this->get('/landing/blog')->getContent());   // free products show no price
    }

    public function test_premium_landing_page_compares_standard_and_premium(): void
    {
        $html = $this->get('/landing/premium')->assertOk()->getContent();
        $this->assertStringContainsString('PRO Standard', $html);
        $this->assertStringContainsString('Direct (full name + contact)', $html);
        $this->assertStringContainsString('50 PRO Standard profile downloads free', $html);
    }

    // ---- Elite Network logos, as on the live site ----

    public function test_elite_logos_sit_centred_in_equal_boxes_like_the_live_site(): void
    {
        foreach (['cranmore', 'splendour', 'relactant'] as $i => $file) {
            NetworkMember::create(['name' => "Member $i", 'type' => 'client', 'sort' => $i, 'logo' => "images/network/$file.webp"]);
        }
        $network = $this->section($this->get('/')->assertOk()->getContent(), 'network');

        $this->assertSame(3, substr_count($network, '<li class="flex h-[6.25rem] w-[7.5rem] shrink-0'));         // 120 by 100 at the live site's scale
        $this->assertSame(3, substr_count($network, 'object-contain grayscale-[0.9]'));                       // fitted, never stretched, and softened until hovered
        $this->assertStringContainsString('hover:grayscale-0', $network);
        $this->assertStringContainsString('items-center justify-center', $network);                          // centred in the box
        $this->assertStringContainsString('aria-label="Scroll left"', $network);
        $this->assertStringContainsString('aria-label="Scroll right"', $network);
    }

    public function test_every_seeded_elite_member_gets_a_real_logo(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(0, NetworkMember::count());
        foreach (NetworkMember::all() as $member) {
            $this->assertNotNull($member->logoUrl(), $member->name.' has a logo file');
            $this->assertStringEndsWith('.webp', $member->logo);
        }
    }
}
