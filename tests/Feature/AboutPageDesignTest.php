<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AboutPageDesignTest extends TestCase
{
    use RefreshDatabase;

    private function html(): string
    {
        return $this->get('/about-us')->assertOk()->getContent();
    }

    public function test_the_decorations_are_hidden_from_screen_readers_so_they_add_no_noise(): void
    {
        $html = $this->html();

        // The orbiting globe with its Leads, Services and Network chips, and the "not social media" sticker, are pure decoration.
        preg_match('#<div class="relative mx-auto hidden size-72[^"]*" aria-hidden="true">.*?</div>\s*</section>#s', $html, $hero);
        $this->assertStringContainsString('Leads', $hero[0]);
        $this->assertStringContainsString('Network', $hero[0]);
        preg_match('#<div class="hidden rotate-2[^"]*" aria-hidden="true">(.*?)</div>#s', $html, $sticker);
        $this->assertStringContainsString('#Servicemedia', $sticker[1]);
        $this->assertStringContainsString('line-through', $sticker[1]);                    // "Social media" is crossed out
    }

    public function test_the_tagline_still_reads_as_one_sentence_with_the_hashtag_highlighted(): void
    {
        $this->get('/about-us')->assertOk()->assertSee('It\'s not social media.')->assertSee('It\'s #Servicemedia.');
    }

    public function test_the_ecosystem_has_six_colour_coded_modules_around_an_orbiting_360_centre(): void
    {
        $html = $this->html();
        preg_match('#<section[^>]*aria-labelledby="eco-h".*?</section>#s', $html, $eco);

        $this->assertSame(6, substr_count($eco[0], 'panel panel-lift'));
        $this->assertStringContainsString('orbit-ring', $eco[0]);
        $this->assertStringContainsString('360°', $eco[0]);
        $this->assertMatchesRegularExpression('#role="img" aria-label="360 degree business ecosystem: #', $eco[0]);   // the centre is described once, for screen readers
    }

    public function test_the_comparison_keeps_its_table_structure_with_an_icon_on_every_row(): void
    {
        $html = $this->html();
        preg_match('#<div class="mt-8" role="table".*?</section>#s', $html, $table);

        $this->assertSame(8, substr_count($table[0], 'role="rowheader"'));
        $this->assertSame(8 * 2, substr_count($table[0], 'role="cell"'));                  // a MAGAS side and a social media side for each row
        $this->assertSame(2, substr_count($table[0], 'role="columnheader"'));
        $this->assertSame(8, substr_count($table[0], 'size-10 shrink-0'));                  // one icon circle per row
        $this->assertStringContainsString('from-brand-700 to-brand-500', $table[0]);          // the MAGAS side is the blue pill
    }

    public function test_motion_is_switched_off_for_visitors_who_ask_for_less_movement(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('.orbit-ring { animation:', $css);
        $this->assertMatchesRegularExpression('#prefers-reduced-motion: reduce\)\s*\{.*\.orbit-ring, \.orbit-ring-rev, \.float-y \{ animation: none; \}#s', $css);
    }
}
