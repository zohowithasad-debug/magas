<?php

namespace Tests\Feature;

use App\Models\Industry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeLayoutsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<int, string> */
    private function sectionIds(string $html): array
    {
        preg_match_all('#<section id="([A-Za-z-]+)"#', $html, $m);

        return $m[1];
    }

    public function test_both_layouts_exist_and_show_the_same_sections_in_the_same_order(): void
    {
        $wireframe = $this->get('/')->assertOk()->getContent();
        $classic = $this->get('/home-classic')->assertOk()->getContent();

        $ids = ['slider', 'about-us', 'advertising', 'professionalServices', 'latest', 'featured', 'classifieds', 'insights', 'blog', 'network'];
        $this->assertSame($ids, array_values(array_intersect($this->sectionIds($wireframe), [...$ids, 'newsletter'])));
        // Version A is the single column with no icons, so it keeps the newsletter as the last section.
        $this->assertSame([...$ids, 'newsletter'], array_values(array_intersect($this->sectionIds($classic), [...$ids, 'newsletter'])));
    }

    public function test_version_a_is_the_single_column_layout_without_side_columns(): void
    {
        $html = $this->get('/home-classic')->assertOk()->getContent();

        $this->assertStringNotContainsString('aria-label="Enquiry and sectors"', $html);
        $this->assertStringNotContainsString('Ad space', $html);
        $this->assertStringNotContainsString('xl:grid-cols-[minmax(0,1fr)_11rem]', $html);
        $this->assertStringContainsString('lg:grid-cols-8', $html);                  // the single row of eight tiles
        preg_match('#<section id="slider".*?class="(relative[^"]*)"#s', $html, $slider);
        $this->assertStringContainsString('mx-auto max-w-5xl', $slider[1]);           // the narrower centred slider it had
    }

    public function test_version_b_is_the_wireframe_with_a_stretched_slider_and_floating_left_icons_and_no_ad_column(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        preg_match('#<section id="slider".*?class="(relative[^"]*)"#s', $html, $slider);
        $this->assertStringNotContainsString('max-w-5xl', $slider[1]);                // stretches to the full width
        preg_match('#<aside aria-label="Enquiry and sectors"[^>]*>#', $html, $left);
        $this->assertStringContainsString('xl:fixed', $left[0]);                       // the left panels float at the screen edge
        $this->assertStringContainsString('xl:start-3', $left[0]);
        // The right-hand ad spaces are gone, so the main sections use the whole width.
        $this->assertStringNotContainsString('aria-label="Banner ads"', $html);
        $this->assertStringNotContainsString('Ad space', $html);
        $this->assertStringNotContainsString('xl:grid-cols-[minmax(0,1fr)_11rem]', $html);
    }

    public function test_the_left_panels_are_round_icons_on_wide_screens(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        preg_match('#<aside aria-label="Enquiry and sectors".*?</aside>#s', $html, $left);
        $this->assertSame(4, substr_count($left[0], 'xl:size-12'));                    // one round icon button each: enquiry, sectors, join, newsletter
        $this->assertSame(4, substr_count($left[0], 'xl:rounded-full'));
        $this->assertSame(4, substr_count($left[0], 'xl:sr-only'));                    // the title is kept for screen readers
        $this->assertSame(4, preg_match_all('#<svg[^>]*class="hidden size-5 text-brand-700 xl:block"#', $left[0]));
    }

    public function test_slider_is_a_little_shorter_in_version_b_only(): void
    {
        $b = $this->get('/')->assertOk()->getContent();
        $a = $this->get('/home-classic')->assertOk()->getContent();

        $this->assertStringContainsString('max-h-[22rem] object-cover', $b);
        $this->assertStringNotContainsString('max-h-[22rem]', $a);
    }

    public function test_header_menu_is_in_capitals_on_desktop_and_phones_without_changing_the_text(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        preg_match('#<nav class="hidden items-center gap-0.5 lg:flex" aria-label="Main">(.*?)</nav>#s', $html, $desktop);
        preg_match('#<nav id="mobile-nav".*?</nav>#s', $html, $mobile);

        $this->assertGreaterThanOrEqual(6, substr_count($desktop[1], 'uppercase'));      // top-level items and the dropdown links
        $this->assertStringContainsString('uppercase', $mobile[0]);
        $this->assertStringContainsString('>SMEs<', $html);                                // CSS capitals only: the words in the page are unchanged
    }

    public function test_left_panels_expand_on_hover_but_their_content_is_still_in_the_page(): void
    {
        Industry::create(['name' => 'Legal', 'slug' => 'legal']);
        $html = $this->get('/')->assertOk()->getContent();

        preg_match('#<aside aria-label="Enquiry and sectors".*?</aside>#s', $html, $left);
        $this->assertSame(4, substr_count($left[0], '@mouseenter="hover = true"'));   // enquiry, sectors, join, newsletter
        $this->assertSame(4, substr_count($left[0], 'aria-controls='));
        $this->assertSame(4, substr_count($left[0], ':inert="! open"'));              // hidden content cannot be tabbed into while collapsed
        $this->assertStringContainsString('(min-width: 1280px)', $left[0]);           // collapsing only happens on wide screens
        // Collapsed panels are hidden with CSS, so crawlers and screen readers still find the form and the sector links.
        $this->assertStringContainsString('Send enquiry', $left[0]);
        $this->assertStringContainsString('?industry=legal', $left[0]);
        $this->assertStringContainsString('Sign up free', $left[0]);
    }

    public function test_version_a_is_kept_out_of_search_and_points_at_the_real_home_page(): void
    {
        $classic = $this->get('/home-classic')->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="robots" content="noindex,follow">', $classic);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/').'">', $classic);

        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('noindex', $home);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/').'">', $home);

        $this->assertStringNotContainsString('home-classic', $this->get('/sitemap.xml')->assertOk()->getContent());
    }

    public function test_each_layout_links_to_the_other_so_they_can_be_compared(): void
    {
        $home = $this->get('/')->assertOk()->getContent();
        $classic = $this->get('/home-classic')->assertOk()->getContent();

        foreach ([$home, $classic] as $html) {
            preg_match('#<nav aria-label="Compare home page layouts".*?</nav>#s', $html, $nav);
            $this->assertStringContainsString(route('home.classic'), $nav[0]);
            $this->assertStringContainsString(route('home'), $nav[0]);
        }
        $this->assertMatchesRegularExpression('#href="'.preg_quote(route('home'), '#').'"\s+aria-current="page"#', $home);
        $this->assertMatchesRegularExpression('#href="'.preg_quote(route('home.classic'), '#').'"\s+aria-current="page"#', $classic);
    }

    public function test_the_classic_page_keeps_working_for_everything_the_home_page_loads(): void
    {
        $this->get('/home-classic')->assertOk()->assertSee('Pick a product to advertise')->assertSee('Jump to a section', false);
    }

    public function test_the_newsletter_is_a_floating_icon_in_version_b_and_still_a_section_in_version_a(): void
    {
        $b = $this->get('/')->assertOk()->getContent();
        $a = $this->get('/home-classic')->assertOk()->getContent();

        $this->assertStringNotContainsString('<section id="newsletter"', $b);                  // gone from the bottom of the page
        preg_match('#<aside aria-label="Enquiry and sectors".*?</aside>#s', $b, $left);
        $this->assertStringContainsString('id="rail-newsletter-title"', $left[0]);              // now the fourth floating icon
        $this->assertStringContainsString('action="'.url('newsletter').'"', $left[0]);
        $this->assertStringContainsString('Subscribe', $left[0]);
        $this->assertStringContainsString('<section id="newsletter"', $a);                     // version A has no icons, so it keeps the section
    }

    public function test_the_newsletter_icon_opens_by_itself_to_show_the_thanks_message(): void
    {
        $html = $this->withSession(['newsletter' => 'Thanks. You are subscribed.'])->get('/')->assertOk()->getContent();

        preg_match('#<section aria-labelledby="rail-newsletter-title".*?</section>#s', $html, $panel);
        $this->assertStringContainsString('Thanks. You are subscribed.', $panel[0]);
        $this->assertStringContainsString('pinned: true', $panel[0]);                           // opens on load, so the message is seen
        $this->assertStringContainsString('pinned: false', $this->get('/')->getContent());      // and stays closed on a normal visit
    }

    public function test_a_bad_newsletter_email_shows_in_the_newsletter_icon_and_not_in_the_enquiry_form(): void
    {
        $this->from('/')->post('/newsletter', ['email' => 'nope'])->assertRedirect('/');

        $html = $this->get('/')->assertOk()->getContent();
        preg_match('#<section aria-labelledby="rail-newsletter-title".*?</section>#s', $html, $newsletter);
        preg_match('#<section aria-labelledby="rail-enquiry-title".*?</section>#s', $html, $enquiry);

        $this->assertStringContainsString('field-message', $newsletter[0]);
        $this->assertStringContainsString('pinned: true', $newsletter[0]);
        $this->assertStringNotContainsString('Fix these and try again', $enquiry[0]);           // the two forms keep their errors apart
        $this->assertStringContainsString('pinned: false', $enquiry[0]);
    }

    public function test_a_sent_enquiry_opens_the_enquiry_icon_to_show_the_thanks_message(): void
    {
        $this->from('/')->post('/contact-us', ['name' => 'Sam', 'email' => 'sam@example.com', 'message' => 'Hello'])->assertRedirect('/');

        $html = $this->get('/')->assertOk()->getContent();
        preg_match('#<section aria-labelledby="rail-enquiry-title".*?</section>#s', $html, $enquiry);

        $this->assertStringContainsString('Thanks, we will get back to you shortly.', $enquiry[0]);
        $this->assertStringContainsString('pinned: true', $enquiry[0]);
    }

    public function test_the_product_tiles_are_one_row_of_eight_in_both_layouts(): void
    {
        foreach (['/', '/home-classic'] as $url) {
            preg_match('#<section id="advertising".*?</section>#s', $this->get($url)->assertOk()->getContent(), $m);
            $this->assertStringContainsString('lg:grid-cols-8', $m[0], $url);
            $this->assertSame(8, substr_count($m[0], '<li class="group relative flip-scene">'), $url);
        }
    }

    /** @return array<int, string> */
    private function hoverCards(): array
    {
        preg_match('#<section id="advertising".*?</section>#s', $this->get('/')->assertOk()->getContent(), $m);
        preg_match_all('#<a id="tile-tip-\d".*?</a>\s*</div>\s*</li>#s', $m[0], $cards);

        return $cards[0];
    }

    public function test_a_flipped_tile_is_still_a_link_to_the_same_landing_page(): void
    {
        preg_match('#<section id="advertising".*?</section>#s', $this->get('/')->assertOk()->getContent(), $section);
        preg_match_all('#<a href="([^"]+)" aria-describedby="tile-tip-(\d)"#', $section[0], $fronts, PREG_SET_ORDER);

        $this->assertCount(8, $fronts);
        foreach ($fronts as [, $href, $i]) {
            $this->assertStringContainsString('<a id="tile-tip-'.$i.'" href="'.$href.'"', $section[0]);   // the back face links where the front does
        }
        $this->assertStringContainsString('group-hover:pointer-events-auto', $section[0]);               // and takes clicks once the card has flipped
    }

    public function test_every_product_tile_has_a_hover_card_like_the_live_site(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('#<section id="advertising".*?</section>#s', $html, $section);

        $this->assertCount(8, $this->hoverCards());
        for ($i = 0; $i < 8; $i++) {
            $this->assertStringContainsString('aria-describedby="tile-tip-'.$i.'"', $section[0]);    // a screen reader reads the description when the tile is focused
        }
        $this->assertStringContainsString('group-hover:visible', $section[0]);                      // shown when the mouse is over the tile
        $this->assertStringContainsString('group-focus-within:visible', $section[0]);               // and when it is reached with the keyboard
        $this->assertStringContainsString('pointer-events-none', $section[0]);                      // the card never blocks the tiles beside it
    }

    public function test_hover_cards_use_the_live_sites_descriptions(): void
    {
        $text = implode(' ', $this->hoverCards());

        foreach ([
            'For Business Owners, Enterprises, SME to Showcase their Products and Services',
            'Suitable for all Professionals, Proprietors, Job Seekers, Freelancers &amp; Interns.',
            'For Business Owners, Enterprises, Franchisors to Branch Out, Sell off, Raise Capital, etc.',
            'Advertise your urgent business needs within MAGAS Community.',
            'For professionals, innovators, and PRs to publish content and reach audiences.',
            'Suitable for Business and Professional Blogs to promote your Products or Services',
            'Perfect for service providers: full-page listing, free edits, media posts.',
        ] as $description) {
            $this->assertStringContainsString($description, $text);
        }
    }

    public function test_hover_card_prices_come_from_the_product_data_and_free_products_say_free(): void
    {
        $cards = $this->hoverCards();
        $products = collect(config('content.products'))->keyBy('name');

        foreach ([0 => 'SMEs', 2 => 'Opportunities', 4 => 'Whitepapers and PR', 6 => 'Service packages'] as $i => $name) {
            $this->assertStringContainsString($products[$name]['price'], $cards[$i], "$name shows its price");
            $this->assertStringContainsString('half-yearly', $cards[$i]);
        }
        foreach ([1, 3, 5] as $i) {                                                                // PRO's, Classifieds, Blogs
            $this->assertMatchesRegularExpression('#badge-verified[^>]*>Free<#', $cards[$i]);
            $this->assertStringNotContainsString('$', str_replace('PRO Premium $99 p.y.', '', $cards[$i]));
        }
        $this->assertStringContainsString('PRO Premium $99 p.y.', $cards[1]);                       // the live site's extra line on the PRO card
        $this->assertStringNotContainsString('$', $cards[7]);                                       // Elite Network has no price on the card
        $this->assertStringContainsString('Subject to MAGAS evaluation and onboarding.', $cards[7]);
    }

    public function test_the_description_is_on_the_back_of_the_tile_it_belongs_to(): void
    {
        foreach ($this->hoverCards() as $card) {
            $this->assertStringContainsString('flip-back', $card);                                  // the back face of that same tile
            $this->assertStringContainsString('absolute inset-0', $card);                            // exactly covering it, never hanging below
        }
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('.flip-scene:hover .flip-card { transform: rotateY(180deg)', $css);
        $this->assertStringContainsString('.flip-card { transition: none; }', $css);                // reduced motion: no spin
    }

    public function test_the_tile_section_does_not_clip_its_hover_cards(): void
    {
        preg_match('#<section id="advertising"[^>]*class="([^"]*)"#', $this->get('/')->assertOk()->getContent(), $m);

        // content-visibility (the cv-auto class) would cut off anything hanging below the section.
        $this->assertStringNotContainsString('cv-auto', $m[1]);
    }
}
