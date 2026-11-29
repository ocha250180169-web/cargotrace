<?php

namespace Database\Seeders;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\ShipmentItem;
use App\Models\User;
use App\Notifications\ShipmentUpdateNotification;
use App\Services\ShipmentLifecycle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class DemoShipmentSeeder extends Seeder
{
    public function run(): void
    {
        $now = now()->startOfDay();
        $staff = User::whereIn('role', ['admin', 'operator'])->orderBy('id')->first()
            ?? User::firstOrCreate(
                ['email' => 'demo-operator@cargotrace.test'],
                ['name' => 'Demo Logistics Operator', 'password' => 'password', 'role' => 'operator']
            );
        $customers = collect(range(1, 5))->map(fn (int $number) => User::firstOrCreate(
            ['email' => sprintf('demo-customer-%02d@cargotrace.test', $number)],
            ['name' => sprintf('Demo Customer %02d', $number), 'password' => 'password', 'role' => 'customer']
        ));

        $carriers = collect([
            ['name' => 'CargoTrace Ocean Lines', 'code' => 'CT-OCEAN', 'contact_email' => 'ocean@example.test'],
            ['name' => 'CargoTrace Air Freight', 'code' => 'CT-AIR', 'contact_email' => 'air@example.test'],
            ['name' => 'CargoTrace Global Logistics', 'code' => 'CT-GLOBAL', 'contact_email' => 'global@example.test'],
            ['name' => 'CargoTrace Express', 'code' => 'CT-EXPRESS', 'contact_email' => 'express@example.test'],
        ])->map(fn (array $carrier) => Carrier::firstOrCreate(
            ['code' => $carrier['code']],
            ['name' => $carrier['name'], 'contact_email' => $carrier['contact_email']]
        ));

        $locations = collect([
            ['name' => 'Demo Jakarta Port', 'city' => 'Jakarta', 'country' => 'Indonesia', 'latitude' => -6.104, 'longitude' => 106.880],
            ['name' => 'Demo Singapore Port', 'city' => 'Singapore', 'country' => 'Singapore', 'latitude' => 1.264, 'longitude' => 103.840],
            ['name' => 'Demo Port of Rotterdam', 'city' => 'Rotterdam', 'country' => 'Netherlands', 'latitude' => 51.949, 'longitude' => 4.145],
            ['name' => 'Demo Port of Los Angeles', 'city' => 'Los Angeles', 'country' => 'United States', 'latitude' => 33.736, 'longitude' => -118.263],
            ['name' => 'Demo Jebel Ali Port', 'city' => 'Dubai', 'country' => 'United Arab Emirates', 'latitude' => 24.985, 'longitude' => 55.027],
            ['name' => 'Demo Port of Shanghai', 'city' => 'Shanghai', 'country' => 'China', 'latitude' => 31.230, 'longitude' => 121.474],
            ['name' => 'Demo Port of Hamburg', 'city' => 'Hamburg', 'country' => 'Germany', 'latitude' => 53.546, 'longitude' => 9.966],
            ['name' => 'Demo Port of Tokyo', 'city' => 'Tokyo', 'country' => 'Japan', 'latitude' => 35.616, 'longitude' => 139.767],
        ])->mapWithKeys(fn (array $location) => [
            $location['city'] => Location::firstOrCreate(['name' => $location['name']], $location),
        ]);

        $routes = [
            ['Jakarta', 'Singapore'],
            ['Singapore', 'Los Angeles'],
            ['Rotterdam', 'Los Angeles'],
            ['Shanghai', 'Rotterdam'],
            ['Tokyo', 'Dubai'],
            ['Los Angeles', 'Tokyo'],
            ['Dubai', 'Hamburg'],
            ['Hamburg', 'Jakarta'],
        ];
        $lifecycle = app(ShipmentLifecycle::class);
        $statuses = ShipmentLifecycle::STATUSES;

        for ($number = 1; $number <= 40; $number++) {
            $index = $number - 1;
            [$originCity, $destinationCity] = $routes[$index % count($routes)];
            $origin = $locations[$originCity];
            $destination = $locations[$destinationCity];
            $customer = $customers[$index % $customers->count()];
            $carrier = $carriers[$index % $carriers->count()];
            $ageDays = (($index * 17) % 90) + 1;
            $stageIndex = $index % count($statuses);
            $departure = $now->copy()->subDays($ageDays);
            $expectedArrival = $departure->copy()->addDays(16 + ($index % 12));
            $shipment = Shipment::firstOrCreate(
                ['shipment_number' => sprintf('CTDEMO%04d', $number)],
                [
                    'customer_id' => $customer->id,
                    'carrier_id' => $carrier->id,
                    'origin_id' => $origin->id,
                    'destination_id' => $destination->id,
                    'cargo_type' => ['Consumer electronics', 'Automotive parts', 'Medical supplies', 'Industrial machinery', 'Textiles'][$index % 5],
                    'weight_kg' => 420 + (($index * 613) % 12500),
                    'volume_m3' => 3.2 + (($index * 7) % 46),
                    'expected_departure' => $departure->copy()->addDay(),
                    'expected_arrival' => $expectedArrival,
                    'current_status' => 'CREATED',
                ]
            );
            $isNewShipment = $shipment->wasRecentlyCreated;
            if ($isNewShipment) {
                DB::table('shipments')->where('id', $shipment->id)->update([
                    'created_at' => $departure,
                    'updated_at' => $departure,
                ]);
            }
            foreach ([
                ['description' => 'Primary cargo unit', 'quantity' => 1, 'weight_kg' => 250 + ($index % 10) * 25],
                ['description' => 'Protective packaging', 'quantity' => 2, 'weight_kg' => 15 + ($index % 5) * 2],
            ] as $item) {
                ShipmentItem::firstOrCreate(
                    ['shipment_id' => $shipment->id, 'description' => $item['description']],
                    $item
                );
            }

            for ($step = 0; $step <= $stageIndex; $step++) {
                $status = $statuses[$step];
                $progress = $stageIndex === 0 ? 0 : $step / $stageIndex;
                $eventTime = $departure->copy()->addSeconds((int) floor(($ageDays * 86400) * $progress));
                $latitude = $origin->latitude + (($destination->latitude - $origin->latitude) * min($progress, 0.82));
                $longitude = $origin->longitude + (($destination->longitude - $origin->longitude) * min($progress, 0.82));
                $locationId = match ($status) {
                    'DELIVERED' => $destination->id,
                    'CREATED', 'BOOKED', 'PICKED_UP' => $origin->id,
                    default => null,
                };
                TrackingEvent::firstOrCreate(
                    ['shipment_id' => $shipment->id, 'status' => $status],
                    [
                        'event_time' => $eventTime,
                        'location_id' => $locationId,
                        'latitude' => $status === 'DELIVERED' ? $destination->latitude : $latitude,
                        'longitude' => $status === 'DELIVERED' ? $destination->longitude : $longitude,
                        'description' => $status === 'DELIVERED'
                            ? 'Shipment delivered to the destination.'
                            : ($status === 'IN_TRANSIT' ? 'Shipment is progressing along its international route.' : "Shipment status updated to {$status}."),
                        'created_by' => $staff->id,
                        'estimated_arrival' => $expectedArrival,
                    ]
                );

                if ($isNewShipment && $step > 0) {
                    $previousStatus = $statuses[$step - 1];
                    if (! $lifecycle->canTransition($previousStatus, $status)) {
                        throw new LogicException("Invalid demo shipment transition: {$previousStatus} to {$status}.");
                    }
                    $shipment->update(['current_status' => $status]);
                }
            }

            if ($index % 4 === 0) {
                $severity = ['LOW', 'MEDIUM', 'HIGH'][$index % 3];
                $exceptionStatus = ['OPEN', 'INVESTIGATING', 'RESOLVED'][$index % 3];
                ShipmentException::firstOrCreate(
                    ['shipment_id' => $shipment->id, 'type' => 'DEMO_ROUTE_DISRUPTION'],
                    [
                        'severity' => $severity,
                        'status' => $exceptionStatus,
                        'description' => 'Demo exception: logistics teams are reviewing a route update.',
                        'detected_at' => $departure->copy()->addDays(max(0, $ageDays - 2)),
                        'resolved_at' => $exceptionStatus === 'RESOLVED' ? $now->copy()->subDay() : null,
                    ]
                );
            }

            $notificationExists = DB::table('notifications')
                ->where('notifiable_type', User::class)
                ->where('notifiable_id', $customer->id)
                ->where('type', ShipmentUpdateNotification::class)
                ->get(['data'])
                ->contains(function (object $notification) use ($shipment): bool {
                    $data = json_decode($notification->data, true);

                    return ($data['shipment_id'] ?? null) === $shipment->id;
                });

            if (! $notificationExists) {
                $customer->notify(new ShipmentUpdateNotification(
                    $shipment,
                    'Demo shipment status update: '.str_replace('_', ' ', $shipment->current_status).'.'
                ));
            }
        }
    }
}
