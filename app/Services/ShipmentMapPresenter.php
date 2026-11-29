<?php

namespace App\Services;

use App\Models\Shipment;

class ShipmentMapPresenter
{
    public function present(Shipment $shipment): array
    {
        $trackingPoints = $shipment->trackingEvents->map(fn ($event) => [
            'name' => $event->location?->name ?? 'Tracking point',
            'lat' => $event->latitude ?? $event->location?->latitude,
            'lng' => $event->longitude ?? $event->location?->longitude,
            'status' => $event->status,
            'time' => $event->event_time?->toIso8601String(),
        ])->filter(fn ($point) => $point['lat'] !== null && $point['lng'] !== null)->values();

        return [
            'shipment_number' => $shipment->shipment_number,
            'status' => $shipment->current_status,
            'origin' => [
                'name' => $shipment->origin->name,
                'lat' => $shipment->origin->latitude,
                'lng' => $shipment->origin->longitude,
                'status' => 'ORIGIN',
            ],
            'destination' => [
                'name' => $shipment->destination->name,
                'lat' => $shipment->destination->latitude,
                'lng' => $shipment->destination->longitude,
                'status' => 'DESTINATION',
            ],
            'tracking_points' => $trackingPoints,
            'current' => $trackingPoints->reverse()->first(),
        ];
    }
}
