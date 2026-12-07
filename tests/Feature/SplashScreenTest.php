<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SplashScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_carry_a_first_visit_and_refresh_splash_that_is_hidden_from_screen_readers(): void
    {
        $this->get('/about-us')->assertOk()
            ->assertSee('<div id="splash" class="splash" aria-hidden="true">', false)
            ->assertSee("sessionStorage.getItem('magas-splash')", false)
            ->assertSee("entry.type !== 'reload'", false);
    }
}
