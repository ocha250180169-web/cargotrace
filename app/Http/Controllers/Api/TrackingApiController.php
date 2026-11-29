<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\Request;

class TrackingApiController extends Controller
{
    public function index(Request $request, Shipment $shipment)
    {
        if ($request->user()->role === 'customer' && $shipment->customer_id !== $request->user()->id) abort(403);
        return response()->json(['data' => $shipment->trackingEvents()->with('location', 'creator')->get()]);
    }

    public function store(Request $request, Shipment $shipment, TrackingService $tracking)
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
        $event = $tracking->create($shipment, $data, $request->user(), $request);
        return response()->json(['data' => $event->load('location')], 201);
    }
}
