<?php

namespace Tests\Feature;

use App\Models\{Lead, NetworkMember};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaqNetworkTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_faq_question_has_one_of_the_known_categories(): void
    {
        $known = ['About MAGAS', 'Plans and payments', 'Earn and work with us', 'Services'];
        $faq = config('content.faq');

        $this->assertCount(27, $faq);
        foreach ($faq as $item) {
            $this->assertContains($item['cat'], $known, "Question has no valid category: {$item['q']}");
            $this->assertNotSame('', $item['a']);
        }
        $this->assertCount(4, collect($faq)->pluck('cat')->unique());
    }

    public function test_faq_page_lists_every_question_with_search_categories_and_valid_structured_data(): void
    {
        $html = $this->get('/Faq')->assertOk()->assertSee('Search questions and answers')->assertSee('Expand all')->assertSee('Collapse all')->getContent();

        foreach (['About MAGAS', 'Plans and payments', 'Earn and work with us', 'Services'] as $cat) {
            $this->assertStringContainsString("@click=\"cat = '$cat'\"", $html, "Missing category chip: $cat");
        }
        $this->assertSame(27, substr_count($html, 'aria-controls="a-'));

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $schema = json_decode($m[1], true);
        $this->assertSame('FAQPage', $schema['@type']);
        $this->assertCount(27, $schema['mainEntity']);
        $this->assertSame('Question', $schema['mainEntity'][0]['@type']);
        $this->assertNotEmpty($schema['mainEntity'][0]['acceptedAnswer']['text']);
    }

    public function test_downloads_page_offers_a_request_until_the_file_exists_then_a_download(): void
    {
        $slug = 'standard-flyer';
        $file = public_path("downloads/$slug.pdf");
        @unlink($file);

        $this->get('/downloads')->assertOk()->assertSee('MAGAS standard flyer')->assertSee('Request this document')->assertDontSee("downloads/$slug.pdf");
        $this->assertCount(9, config('content.downloads'));

        file_put_contents($file, str_repeat('x', 2048));
        try {
            $this->get('/downloads')->assertOk()->assertSee("downloads/$slug.pdf", false)->assertSee('Download PDF')->assertSee('2 KB');
        } finally {
            @unlink($file);
        }
    }

    public function test_network_page_shows_clients_with_counts_and_an_empty_partners_tab(): void
    {
        NetworkMember::create(['name' => 'Acme Trading', 'type' => 'client']);
        NetworkMember::create(['name' => 'Bolt Partners', 'type' => 'partner']);

        $this->get('/magas-network')->assertOk()->assertSee('Acme Trading')->assertDontSee('Bolt Partners')->assertSee('Clients (1)')->assertSee('Partners (1)');
        $this->get('/magas-network?tab=partners')->assertOk()->assertSee('Bolt Partners')->assertDontSee('Acme Trading');
    }

    public function test_network_partners_tab_has_a_helpful_empty_state(): void
    {
        $this->get('/magas-network?tab=partners')->assertOk()->assertSee('Partner listings are coming soon')->assertSee('Apply to be listed');
    }

    public function test_network_search_filters_by_name_and_offers_a_way_back(): void
    {
        NetworkMember::create(['name' => 'Cranmore', 'type' => 'client']);
        NetworkMember::create(['name' => 'Splendour', 'type' => 'client']);

        $this->get('/magas-network?q=cran')->assertOk()->assertSee('Cranmore')->assertDontSee('Splendour');
        $this->get('/magas-network?q=nobody')->assertOk()->assertSee('No one matches that name')->assertSee('Show everyone');
    }

    public function test_network_directory_paginates_and_escapes_names(): void
    {
        foreach (range(1, 20) as $i) {
            NetworkMember::create(['name' => "Member $i", 'type' => 'client', 'sort' => $i]);
        }
        NetworkMember::create(['name' => '<script>alert(1)</script>', 'type' => 'client', 'sort' => 99]);

        $this->get('/magas-network')->assertOk()->assertSee('Member 18')->assertDontSee('Member 19');
        $this->get('/magas-network?page=2')->assertOk()->assertSee('Member 19');
        $this->get('/magas-network?page=2')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_member_websites_open_safely_and_members_without_one_are_not_links(): void
    {
        NetworkMember::create(['name' => 'Linked Co', 'type' => 'client', 'website' => 'https://linked.example']);
        NetworkMember::create(['name' => 'Plain Co', 'type' => 'client']);

        $html = $this->get('/magas-network')->getContent();
        $this->assertStringContainsString('href="https://linked.example" target="_blank" rel="noopener nofollow"', $html);
        $this->assertStringNotContainsString('href=""', $html);
    }

    public function test_apply_buttons_prefill_the_role_and_unknown_roles_are_ignored(): void
    {
        $this->get('/magas-network?role=channel')->assertOk()->assertSee('I would like to apply as a Channel Partner.');
        $this->get('/magas-network?role=associate')->assertOk()->assertSee('I would like to apply as a Associate Partner.');
        $this->get('/magas-network?role=hacker')->assertOk()->assertDontSee('I would like to apply as a');
    }

    public function test_partner_application_is_saved_with_the_partner_source(): void
    {
        $this->post('/contact-us', ['name' => 'Sam', 'email' => 's@example.com', 'message' => 'I would like to apply as a Channel Partner.', 'source' => 'partner'])->assertSessionHas('status');

        $this->assertSame('partner', Lead::first()->source);
    }

    public function test_network_page_links_testimonials_and_both_programmes(): void
    {
        $this->get('/magas-network')->assertOk()
            ->assertSee('Associate Partner')->assertSee('Channel Partner')
            ->assertSee('Pause testimonials')->assertSee('aria-roledescription="carousel"', false)
            ->assertSee('Evaluation and onboarding');
    }
}
