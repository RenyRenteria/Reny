<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeRouteContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_route_returns_public_landing_contract(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-analytics-screen="home"', false)
            ->assertSee('Reny Renteria', false)
            ->assertSee('Ver colección')
            ->assertSee('Ver toda la tienda')->assertSee(route('store'), false)
            ->assertDontSee('<iframe', false)
            ->assertSee('Royal Pass')
            ->assertSee(route('shows'), false)
            ->assertDontSee('Latest Singles')
            ->assertDontSee('home-singles', false)
            ->assertSee('href="'.route('royals').'"', false);
    }

    public function test_home_browser_title_is_reny_renteria_even_when_app_name_is_stale(): void
    {
        config()->set('app.name', 'Legacy Site Name');

        $this->get('/')
            ->assertOk()
            ->assertSee('<title>Reny Renteria</title>', false)
            ->assertDontSee('<title>Legacy Site Name</title>', false);
    }
}
