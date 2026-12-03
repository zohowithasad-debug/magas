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

        $ids = ['slider', 'about-us', 'advertising', 'professionalServices', 'latest', 'featured', 'classifieds', 'insights', 'blog', 'network', 'newsletter'];
        $this->assertSame($ids, array_values(array_intersect($this->sectionIds($wireframe), $ids)));
        $this->assertSame($ids, array_values(array_intersect($this->sectionIds($classic), $ids)));
    }

    public function test_version_a_is_the_single_column_layout_without_side_columns(): void
    {
        $html = $this->get('/home-classic')->assertOk()->getContent();

        $this->assertStringNotContainsString('aria-label="Enquiry and sectors"', $html);
        $this->assertStringNotContainsString('Banner ad space', $html);
        $this->assertStringNotContainsString('xl:grid-cols-[14rem', $html);
        $this->assertStringContainsString('lg:grid-cols-8', $html);                  // the single row of eight tiles
        preg_match('#<section id="slider".*?class="(relative[^"]*)"#s', $html, $slider);
        $this->assertStringContainsString('mx-auto max-w-5xl', $slider[1]);           // the narrower centred slider it had
    }

    public function test_version_b_is_the_wireframe_with_a_stretched_slider_and_side_columns_that_stay_in_view(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        preg_match('#<section id="slider".*?class="(relative[^"]*)"#s', $html, $slider);
        $this->assertStringNotContainsString('max-w-5xl', $slider[1]);                // stretches to the full width
        $this->assertStringContainsString('xl:grid-cols-[14rem_minmax(0,1fr)_11rem]', $html);
        preg_match('#<aside aria-label="Enquiry and sectors"[^>]*>#', $html, $left);
        preg_match('#<aside aria-label="Banner ads"[^>]*>#', $html, $right);
        foreach ([$left[0], $right[0]] as $aside) {
            $this->assertStringContainsString('xl:sticky', $aside);                   // only the middle column moves
            $this->assertStringContainsString('xl:top-24', $aside);
        }
    }

    public function test_left_panels_expand_on_hover_but_their_content_is_still_in_the_page(): void
    {
        Industry::create(['name' => 'Legal', 'slug' => 'legal']);
        $html = $this->get('/')->assertOk()->getContent();

        preg_match('#<aside aria-label="Enquiry and sectors".*?</aside>#s', $html, $left);
        $this->assertSame(3, substr_count($left[0], '@mouseenter="hover = true"'));   // enquiry, sectors, join
        $this->assertSame(3, substr_count($left[0], 'aria-controls='));
        $this->assertSame(3, substr_count($left[0], ':inert="! open"'));              // hidden content cannot be tabbed into while collapsed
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
}
