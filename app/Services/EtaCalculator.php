<?php

namespace App\Services;

use App\Models\Shipment;

class EtaCalculator
{
    public function calculate(Shipment $shipment): array
    {
        $deliveryEvent = $shipment->trackingEvents()
            ->where('status', 'DELIVERED')
            ->latest('event_time')
            ->first();
        $latestEta = $shipment->trackingEvents()
            ->whereNotNull('estimated_arrival')
            ->latest('event_time')
            ->value('estimated_arrival');
        $eta = $deliveryEvent?->event_time
            ?? ($latestEta ? \Illuminate\Support\Carbon::parse($latestEta) : $shipment->expected_arrival);
        $delayMinutes = $eta && $eta->greaterThan($shipment->expected_arrival)
            ? (int) $shipment->expected_arrival->diffInMinutes($eta)
            : 0;
        $delayHours = round($delayMinutes / 60, 2);

        return [
            'eta' => $eta,
            'expected_arrival' => $shipment->expected_arrival,
            'delay_minutes' => $delayMinutes,
            'delay_hours' => $delayHours,
            'severity' => $this->severity($delayHours),
            'delayed' => $delayMinutes > 0,
        ];
    }

    public function severity(float $delayHours): string
    {
        if ($delayHours <= 0) return 'ON TIME';
        if ($delayHours <= (int) config('cargotrace.delay_thresholds.low_max_hours', 6)) return 'LOW';
        if ($delayHours <= (int) config('cargotrace.delay_thresholds.medium_max_hours', 24)) return 'MEDIUM';
        return 'HIGH';
    }
}
