<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_landing_page_is_persian_rtl_and_uses_built_local_assets(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('<html lang="fa" dir="rtl">', false)
            ->assertSee('آکادمی نان و کیک طوبا')
            ->assertSee('/build/assets/app-', false)
            ->assertDontSee('fonts.bunny.net')
            ->assertDontSee('fonts.googleapis.com');
    }
}
