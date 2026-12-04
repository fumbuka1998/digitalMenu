<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_landing_page_is_available_to_guests(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('A calmer');
        $response->assertSee('service floor.');
        $response->assertDontSee('Restaurant operations platform');
        $response->assertDontSee('One workspace for every shift');
        $response->assertDontSee('Scan. Order. Serve.');
    }

    public function test_home_alias_is_available_to_guests(): void
    {
        $response = $this->get('/home');

        $response->assertOk();
        $response->assertSee('TamuTap');
        $response->assertDontSee('One workspace for every shift');
    }
}
