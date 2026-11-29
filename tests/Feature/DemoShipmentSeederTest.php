<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use Database\Seeders\DemoShipmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Services\ShipmentLifecycle;
use Tests\TestCase;

class DemoShipmentSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_shipment_seeder_creates_lifecycle_data_and_is_idempotent(): void
    {
        $this->seed(DemoShipmentSeeder::class);

        $shipments = Shipment::where('shipment_number', 'like', 'CTDEMO%')->get();
        $shipmentIds = $shipments->pluck('id');

        $this->assertCount(40, $shipments);
        $this->assertEqualsCanonicalizing(
            ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'],
            $shipments->pluck('current_status')->unique()->all()
        );
        $oldestShipmentAge = $shipments->min('created_at')->copy()->startOfDay()->diffInDays(now()->startOfDay());
        $this->assertGreaterThanOrEqual(80, $oldestShipmentAge);
        $this->assertLessThanOrEqual(90, $oldestShipmentAge);
        $this->assertSame(10, DB::table('shipment_exceptions')->whereIn('shipment_id', $shipmentIds)->count());
        $this->assertEqualsCanonicalizing(
            ['LOW', 'MEDIUM', 'HIGH'],
            DB::table('shipment_exceptions')->whereIn('shipment_id', $shipmentIds)->distinct()->pluck('severity')->all()
        );
        $this->assertEqualsCanonicalizing(
            ['OPEN', 'INVESTIGATING', 'RESOLVED'],
            DB::table('shipment_exceptions')->whereIn('shipment_id', $shipmentIds)->distinct()->pluck('status')->all()
        );
        $this->assertSame(40, DB::table('notifications')->count());
        $this->assertGreaterThan(
            0,
            TrackingEvent::whereIn('shipment_id', $shipmentIds)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->count()
        );
        foreach ($shipments as $shipment) {
            $events = TrackingEvent::where('shipment_id', $shipment->id)->orderBy('event_time')->get();
            $eventTimes = $events->pluck('event_time')->map(fn ($eventTime) => $eventTime->timestamp);

            $this->assertSame(
                array_slice(ShipmentLifecycle::STATUSES, 0, $events->count()),
                $events->pluck('status')->all()
            );
            $this->assertSame($eventTimes->count(), $eventTimes->unique()->count());
            $this->assertSame($eventTimes->sort()->values()->all(), $eventTimes->values()->all());
        }

        $counts = [
            'shipments' => Shipment::count(),
            'events' => TrackingEvent::count(),
            'exceptions' => DB::table('shipment_exceptions')->count(),
            'notifications' => DB::table('notifications')->count(),
        ];

        $this->seed(DemoShipmentSeeder::class);

        $this->assertSame($counts, [
            'shipments' => Shipment::count(),
            'events' => TrackingEvent::count(),
            'exceptions' => DB::table('shipment_exceptions')->count(),
            'notifications' => DB::table('notifications')->count(),
        ]);
    }
}
