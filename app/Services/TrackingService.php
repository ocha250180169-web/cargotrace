<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Notifications\ShipmentUpdateNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        private readonly ShipmentLifecycle $lifecycle,
        private readonly AuditLogger $audit,
        private readonly EtaCalculator $etaCalculator
    ) {
    }

    public function create(Shipment $shipment, array $data, User $actor, Request $request): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor, $request) {
            $shipment = Shipment::query()->lockForUpdate()->findOrFail($shipment->id);

            if ($shipment->current_status === 'DELIVERED') {
                throw ValidationException::withMessages([
                    'status' => ['Delivered shipments cannot receive tracking events or status changes.'],
                ]);
            }

            $last = $shipment->trackingEvents()->latest('event_time')->first();
            $eventTime = Carbon::parse($data['event_time']);
            if ($last && $eventTime->lt($last->event_time)) {
                throw ValidationException::withMessages([
                    'event_time' => ['Event time cannot precede the latest tracking event.'],
                ]);
            }

            if ($shipment->current_status !== $data['status']
                && ! $this->lifecycle->canTransition($shipment->current_status, $data['status'])) {
                throw ValidationException::withMessages([
                    'status' => ['The requested status does not follow the shipment lifecycle.'],
                ]);
            }

            $data['created_by'] = $actor->id;
            $event = $shipment->trackingEvents()->create($data);
            $shipment->update(['current_status' => $data['status']]);
            $this->audit->log('tracking_event.created', $event, null, $event->toArray(), $request);

            $message = 'New tracking event: '.str_replace('_', ' ', $data['status']).'.';
            if (! empty($data['estimated_arrival'])
                && Carbon::parse($data['estimated_arrival'])->gt($shipment->expected_arrival)) {
                $eta = $this->etaCalculator->calculate($shipment);
                $message = 'Shipment delay update: estimated delay severity is '.$eta['severity'].'.';
            }
            $shipment->customer->notify(new ShipmentUpdateNotification($shipment, $message));

            return $event;
        });
    }
}
