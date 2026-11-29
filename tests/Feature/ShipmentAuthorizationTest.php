<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_customer_cannot_create_shipment(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get('/shipments/create')
            ->assertForbidden();
    }

    public function test_admin_can_open_shipment_create_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/shipments/create')
            ->assertOk();
    }

    public function test_public_registration_creates_customer_account(): void
    {
        $this->post('/register', [
            'name' => 'New Global Customer',
            'email' => 'new-global-customer@example.test',
            'password' => 'secure-pass-123',
            'password_confirmation' => 'secure-pass-123',
        ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('users', [
            'email' => 'new-global-customer@example.test',
            'role' => 'customer',
        ]);
    }
}
