<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-29 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_admin_can_access_management_and_dashboard_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('No shipment data for this period yet.')
            ->assertSee('No tracking activity for this period yet.');
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/configuration')->assertOk();
        $this->actingAs($admin)->get('/admin/carriers')->assertOk();
        $this->actingAs($admin)->get('/admin/locations')->assertOk();
        $this->actingAs($admin)->get('/admin/audit-logs')->assertOk();
        $this->actingAs($admin)->get('/reports')->assertOk();
    }

    public function test_non_admin_cannot_access_administration_pages(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)->get('/admin/users')->assertForbidden();
        $this->actingAs($operator)->get('/admin/configuration')->assertForbidden();
        $this->actingAs($operator)->get('/admin/carriers')->assertForbidden();
        $this->actingAs($operator)->get('/admin/locations')->assertForbidden();
        $this->actingAs($operator)->get('/admin/audit-logs')->assertForbidden();
    }

    public function test_admin_role_change_is_recorded_in_audit_log(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($admin)
            ->patch('/admin/users/'.$customer->id.'/role', ['role' => 'operator'])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $customer->id, 'role' => 'operator']);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'user.role_changed',
            'entity_id' => $customer->id,
        ]);
    }

    public function test_customer_map_data_does_not_expose_another_customers_route(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $carrier = Carrier::create(['name' => 'Map Carrier', 'code' => 'MAP']);
        $origin = Location::create(['name' => 'Origin', 'city' => 'Jakarta', 'country' => 'Indonesia', 'latitude' => -6.1, 'longitude' => 106.8]);
        $destination = Location::create(['name' => 'Destination', 'city' => 'London', 'country' => 'United Kingdom', 'latitude' => 51.5, 'longitude' => -0.1]);
        Shipment::create([
            'shipment_number' => 'CTMAPOTHER01',
            'customer_id' => $otherCustomer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $destination->id,
            'cargo_type' => 'Cargo',
            'weight_kg' => 100,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(3),
            'current_status' => 'IN_TRANSIT',
        ]);

        $this->actingAs($customer)
            ->getJson('/dashboard/map-data')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_dashboard_period_filters_shipments_and_tracking_trend(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $carrier = Carrier::create(['name' => 'Period Carrier', 'code' => 'PER']);
        $origin = Location::create(['name' => 'Period Origin', 'city' => 'Jakarta', 'country' => 'Indonesia']);
        $destination = Location::create(['name' => 'Period Destination', 'city' => 'Singapore', 'country' => 'Singapore']);
        $shipmentData = [
            'customer_id' => $admin->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $destination->id,
            'cargo_type' => 'General cargo',
            'weight_kg' => 100,
            'expected_departure' => now()->subDay(),
            'expected_arrival' => now()->addDays(3),
            'current_status' => 'IN_TRANSIT',
        ];
        $recent = Shipment::create($shipmentData + ['shipment_number' => 'CTPERIODRECENT01']);
        $recent->forceFill(['created_at' => now()->subDays(2)])->saveQuietly();
        $previous = Shipment::create($shipmentData + ['shipment_number' => 'CTPERIODPREVIOUS01']);
        $previous->forceFill(['created_at' => now()->subDays(10)])->saveQuietly();
        $older = Shipment::create($shipmentData + ['shipment_number' => 'CTPERIODOLDER01']);
        $older->forceFill(['created_at' => now()->subDays(20)])->saveQuietly();
        TrackingEvent::create([
            'shipment_id' => $recent->id,
            'status' => 'IN_TRANSIT',
            'event_time' => now()->subDay(),
            'description' => 'In transit',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get('/dashboard?period=7')
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats) => $stats['total'] === 1)
            ->assertViewHas('stats', fn (array $stats) => $stats['changes']['total'] === 0.0)
            ->assertViewHas('shipmentTrend', fn ($trend) => $trend->sum('in_transit') === 1);
        $this->actingAs($admin)->get('/dashboard?period=30')
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats) => $stats['total'] === 3);
    }
}
