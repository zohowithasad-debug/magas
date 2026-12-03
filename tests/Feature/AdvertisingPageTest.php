<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdvertisingPageTest extends TestCase
{
    use RefreshDatabase;

    private function html(): string
    {
        return $this->get('/advertising-products')->assertOk()->getContent();
    }

    public function test_every_section_is_its_own_panel_with_an_id_the_floating_menu_can_jump_to(): void
    {
        $html = $this->html();

        foreach (['plans', 'included', 'how', 'solutions', 'members', 'faq'] as $id) {
            $this->assertMatchesRegularExpression('#<section id="'.$id.'"[^>]*class="[^"]*rounded-panel#', $html, "Section $id is not its own panel");
            $this->assertStringContainsString('href="#'.$id.'"', $html, "The floating menu has no link to $id");
        }
        $this->assertStringContainsString('aria-label="Jump to a section"', $html);
    }

    public function test_panels_alternate_between_tinted_and_outlined_so_neighbours_never_look_alike(): void
    {
        $html = $this->html();
        preg_match_all('#<section id="(plans|included|how|solutions|members|faq)"[^>]*class="([^"]*)"#', $html, $m);

        $tones = array_map(fn ($class) => str_contains($class, 'bg-ink-50') ? 'tinted' : 'outlined', $m[2]);

        $this->assertSame(['plans', 'included', 'how', 'solutions', 'members', 'faq'], $m[1]);
        $this->assertSame(['tinted', 'outlined', 'tinted', 'outlined', 'tinted', 'outlined'], $tones);
    }

    public function test_plan_names_and_prices_stay_in_view_while_the_rows_scroll(): void
    {
        $html = $this->html();

        preg_match('#<div class="([^"]*)" role="table"#', $html, $table);
        $this->assertStringContainsString('overflow-clip', $table[1]);                   // clip, not hidden: "hidden" would stop the header sticking
        $this->assertStringNotContainsString('overflow-hidden', $table[1]);
        preg_match('#<div class="([^"]*)" role="row">\s*<div class="hidden p-5 md:block" role="columnheader">#', $html, $header);
        $this->assertStringContainsString('sticky', $header[1]);
    }

    public function test_each_plan_can_be_chosen_straight_under_its_price_and_again_under_the_table(): void
    {
        $html = $this->html();

        // Premium and Elite each have "Buy this plan" twice: in the row under the header (hidden on phones) and under the table.
        $this->assertSame(4, substr_count($html, 'Buy this plan'));
        // Standard has "Get started for free" in both places too.
        $this->assertSame(2, substr_count($html, 'Get started for free'));
        $this->assertStringContainsString('md:grid" role="row"', $html);                  // the early row is hidden below the md breakpoint
    }

    public function test_the_page_content_is_unchanged(): void
    {
        $this->get('/advertising-products')->assertOk()
            ->assertSee('Advertise on MAGAS')->assertSee('Standard user')->assertSee('Premium user')->assertSee('Elite user')
            ->assertSee('How it works')->assertSee('Procure advertising solutions')->assertSee('What members say')->assertSee('Frequently asked questions')
            ->assertSee('Not sure which plan fits?');
    }
}
