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

    public function test_version_b_is_the_wireframe_with_a_stretched_slider_floating_left_icons_and_a_right_column_that_stays_in_view(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        preg_match('#<section id="slider".*?class="(relative[^"]*)"#s', $html, $slider);
        $this->assertStringNotContainsString('max-w-5xl', $slider[1]);                // stretches to the full width
        $this->assertStringContainsString('xl:grid-cols-[minmax(0,1fr)_11rem]', $html);   // the middle and the banner column
        preg_match('#<aside aria-label="Enquiry and sectors"[^>]*>#', $html, $left);
        preg_match('#<aside aria-label="Banner ads"[^>]*>#', $html, $right);
        $this->assertStringContainsString('xl:fixed', $left[0]);                       // the left panels float at the screen edge
        $this->assertStringContainsString('xl:start-3', $left[0]);
        $this->assertStringContainsString('xl:sticky', $right[0]);                     // the right column stays while the middle moves
        $this->assertStringContainsString('xl:top-24', $right[0]);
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
            $this->assertSame(8, substr_count($m[0], '<li>'), $url);
        }
    }
}
