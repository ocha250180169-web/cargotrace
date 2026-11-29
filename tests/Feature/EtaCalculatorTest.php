<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EtaCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_delay_is_eta_difference_from_expected_arrival_not_current_time(): void
    {
        $shipment = $this->makeShipment();
        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'status' => 'IN_TRANSIT',
            'event_time' => Carbon::parse('2026-11-23 09:00:00'),
            'estimated_arrival' => Carbon::parse('2026-11-23 18:30:00'),
            'description' => 'ETA revised due to route conditions.',
            'created_by' => $shipment->customer_id,
        ]);

        $result = app(EtaCalculator::class)->calculate($shipment);

        $this->assertTrue($result['delayed']);
        $this->assertSame(390, $result['delay_minutes']);
        $this->assertSame(6.5, $result['delay_hours']);
        $this->assertSame('MEDIUM', $result['severity']);
        $this->assertTrue(Shipment::query()->delayed()->whereKey($shipment->id)->exists());
    }

    public function test_delivery_event_time_is_used_to_calculate_actual_delay(): void
    {
        $shipment = $this->makeShipment();
        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'status' => 'DELIVERED',
            'event_time' => Carbon::parse('2026-11-24 18:00:00'),
            'description' => 'Delivered to destination.',
            'created_by' => $shipment->customer_id,
        ]);
        $shipment->update(['current_status' => 'DELIVERED']);

        $result = app(EtaCalculator::class)->calculate($shipment);

        $this->assertTrue($result['delayed']);
        $this->assertSame('HIGH', $result['severity']);
    }

    public function test_customer_can_render_global_route_and_eta_details(): void
    {
        $shipment = $this->makeShipment();

        $this->actingAs($shipment->customer)
            ->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee('Route Map')
            ->assertSee('Estimated Arrival')
            ->assertSee('Current Location');
    }

    private function makeShipment(): Shipment
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $carrier = Carrier::create(['name' => 'Test Carrier', 'code' => 'TEST']);
        $origin = Location::create(['name' => 'Origin', 'city' => 'Jakarta', 'country' => 'Indonesia']);
        $destination = Location::create(['name' => 'Destination', 'city' => 'Singapore', 'country' => 'Singapore']);

        return Shipment::create([
            'shipment_number' => 'CTTEST00001',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $destination->id,
            'cargo_type' => 'Test Cargo',
            'weight_kg' => 100,
            'expected_departure' => Carbon::parse('2026-11-22 09:00:00'),
            'expected_arrival' => Carbon::parse('2026-11-23 12:00:00'),
            'current_status' => 'IN_TRANSIT',
        ]);
    }
}
