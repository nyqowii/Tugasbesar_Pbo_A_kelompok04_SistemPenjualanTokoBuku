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

        $response->assertOk()
            ->assertJsonStructure(['nama', 'versi', 'modul']);
    }

    public function test_unknown_route_returns_json_404(): void
    {
        $this->get('/route-yang-tidak-ada')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }
}
