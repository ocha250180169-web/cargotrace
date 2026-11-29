<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\AuditLogger;
use App\Services\ShipmentLifecycle;
use Illuminate\Http\Request;

class TrackingApiController extends Controller
{
    public function index(Request $request, Shipment $shipment)
    {
        if ($request->user()->role === 'customer' && $shipment->customer_id !== $request->user()->id) abort(403);
        return response()->json(['data' => $shipment->trackingEvents()->with('location', 'creator')->get()]);
    }

    public function store(Request $request, Shipment $shipment, ShipmentLifecycle $lifecycle)
    {
        abort_unless(in_array($request->user()->role, ['admin', 'operator'], true), 403);
        $data = $request->validate([
            'status' => 'required|in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,DELIVERED',
            'event_time' => 'required|date',
            'location_id' => 'nullable|exists:locations,id',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'description' => 'required|string|max:500',
            'estimated_arrival' => 'nullable|date',
        ]);
        $last = $shipment->trackingEvents()->latest('event_time')->first();
        if ($last && now()->parse($data['event_time'])->lt($last->event_time)) {
            return response()->json(['message' => 'Event time cannot precede the latest event.'], 422);
        }
        if ($shipment->current_status !== $data['status']) {
            abort_unless($lifecycle->canTransition($shipment->current_status, $data['status']), 422);
        }
        $data['created_by'] = $request->user()->id;
        $event = $shipment->trackingEvents()->create($data);
        $shipment->update(['current_status' => $data['status']]);
        app(AuditLogger::class)->log('tracking_event.created', $event, null, $event->toArray(), $request);
        return response()->json(['data' => $event->load('location')], 201);
    }
}
