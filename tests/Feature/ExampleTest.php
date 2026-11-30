<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk()->assertSee('Global Shipment');
    }

    public function test_asset_urls_use_https_behind_the_railway_proxy(): void
    {
        $response = $this->withHeader('X-Forwarded-Proto', 'https')->get('/');

        $response->assertOk();

        $this->assertMatchesRegularExpression(
            '~href="https://[^"]+/css/cargotrace\.css"~',
            $response->getContent()
        );
        $this->assertMatchesRegularExpression(
            '~src="https://[^"]+/images/ship-hero\.jpg"~',
            $response->getContent()
        );
    }
}
