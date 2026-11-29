<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiShipmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_user_must_be_authenticated(): void
    {
        $this->getJson('/api/shipments')->assertUnauthorized();
        $this->getJson('/api/shipments')->assertJsonStructure(['message', 'errors']);
    }

    public function test_customer_is_restricted_to_owned_shipments(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $carrier = Carrier::create(['name' => 'Test Carrier', 'code' => 'TEST']);
        $origin = Location::create(['name' => 'Origin', 'city' => 'Jakarta', 'country' => 'Indonesia']);
        $destination = Location::create(['name' => 'Destination', 'city' => 'London', 'country' => 'United Kingdom']);
        Shipment::create([
            'shipment_number' => 'CTOTHER00001',
            'customer_id' => $otherCustomer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $destination->id,
            'cargo_type' => 'Cargo',
            'weight_kg' => 100,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(3),
            'current_status' => 'CREATED',
        ]);
        Sanctum::actingAs($customer);

        $this->getJson('/api/shipments')
            ->assertOk()
            ->assertJsonStructure(['data', 'links'])
            ->assertJsonCount(0, 'data');
    }

    public function test_api_registration_creates_customer_role_and_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'New Customer',
            'email' => 'new-customer@example.test',
            'password' => 'password123',
        ]);

        $response->assertCreated()->assertJsonStructure(['token', 'user' => ['id', 'role']]);
        $this->assertDatabaseHas('users', ['email' => 'new-customer@example.test', 'role' => 'customer']);
    }

    public function test_invalid_api_login_returns_validation_error(): void
    {
        $this->postJson('/api/login', [
            'email' => 'missing@example.test',
            'password' => 'wrong-password',
        ])->assertUnprocessable();
    }

    public function test_shipment_api_validates_required_fields(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        Sanctum::actingAs($operator);

        $this->postJson('/api/shipments', [])
            ->assertUnprocessable();
    }

    public function test_api_errors_use_a_consistent_json_envelope_without_debug_details(): void
    {
        config(['app.debug' => false]);
        Route::get('/api/test-failure', fn () => throw new \RuntimeException('Internal diagnostic detail.'));

        $this->get('/api/missing-resource')
            ->assertNotFound()
            ->assertJsonStructure(['message', 'errors']);
        $this->get('/api/test-failure')
            ->assertServerError()
            ->assertJson([
                'message' => 'An unexpected error occurred.',
                'errors' => [],
            ])
            ->assertDontSee('Internal diagnostic detail.');
    }
}
