<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\AuditLogger;
use App\Services\ShipmentLifecycle;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Services\EtaCalculator;
use App\Notifications\ShipmentUpdateNotification;

class ShipmentApiController extends Controller
{
    public function index(Request $request)
    {
        $query = Shipment::with(['customer', 'carrier', 'origin', 'destination']);
        if ($request->user()->role === 'customer') {
            $query->where('customer_id', $request->user()->id);
        }
        if ($request->filled('status')) $query->where('current_status', $request->string('status'));
        if ($request->filled('carrier_id')) $query->where('carrier_id', $request->integer('carrier_id'));
        if ($request->filled('q')) {
            $q = $request->string('q');
            $query->where('shipment_number', 'like', "%{$q}%");
        }
        if ($request->boolean('delayed')) $query->delayed();
        return response()->json($query->latest()->paginate((int) $request->input('per_page', 15)));
    }

    public function store(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['admin', 'operator'], true), 403);
        $data = $request->validate([
            'customer_id' => 'required|exists:users,id',
            'carrier_id' => 'required|exists:carriers,id',
            'origin_id' => 'required|exists:locations,id',
            'destination_id' => 'required|exists:locations,id|different:origin_id',
            'cargo_type' => 'required|string|max:100',
            'weight_kg' => 'required|numeric|min:0.1',
            'volume_m3' => 'nullable|numeric|min:0',
            'expected_departure' => 'required|date',
            'expected_arrival' => 'required|date|after:expected_departure',
        ]);
        $data['shipment_number'] = 'CT' . now()->format('ymd') . strtoupper(Str::random(5));
        $data['current_status'] = 'CREATED';
        $shipment = Shipment::create($data);
        app(AuditLogger::class)->log('shipment.created', $shipment, null, $shipment->toArray(), $request);
        return response()->json(['data' => $shipment->load(['customer', 'carrier', 'origin', 'destination'])], 201);
    }

    public function show(Request $request, Shipment $shipment, EtaCalculator $etaCalculator)
    {
        if ($request->user()->role === 'customer' && $shipment->customer_id !== $request->user()->id) abort(403);
        $shipment->load(['customer', 'carrier', 'origin', 'destination', 'trackingEvents.location', 'exceptions']);
        return response()->json(['data' => $shipment, 'eta' => $etaCalculator->calculate($shipment)]);
    }

    public function update(Request $request, Shipment $shipment, ShipmentLifecycle $lifecycle)
    {
        abort_unless(in_array($request->user()->role, ['admin', 'operator'], true), 403);
        $data = $request->validate([
            'carrier_id' => 'sometimes|exists:carriers,id',
            'origin_id' => 'sometimes|exists:locations,id',
            'destination_id' => 'sometimes|exists:locations,id|different:origin_id',
            'cargo_type' => 'sometimes|string|max:100',
            'weight_kg' => 'sometimes|numeric|min:0.1',
            'volume_m3' => 'sometimes|nullable|numeric|min:0',
            'expected_departure' => 'sometimes|date',
            'expected_arrival' => 'sometimes|date',
            'status' => 'sometimes|in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,DELIVERED',
        ]);
        $before = $shipment->getAttributes();
        if (isset($data['status'])) {
            $status = $data['status'];
            abort_unless($lifecycle->canTransition($shipment->current_status, $status), 422);
            $data['current_status'] = $status;
            unset($data['status']);
        }
        $shipment->update($data);
        app(AuditLogger::class)->log('shipment.updated', $shipment, $before, $shipment->getAttributes(), $request);
        if ($shipment->wasChanged('current_status')) {
            $shipment->customer->notify(new ShipmentUpdateNotification($shipment, 'Shipment status changed to '.str_replace('_', ' ', $shipment->current_status).'.'));
        }
        return response()->json(['data' => $shipment->fresh()]);
    }

    public function destroy(Request $request, Shipment $shipment)
    {
        abort_unless($request->user()->role === 'admin', 403);
        app(AuditLogger::class)->log('shipment.deleted', $shipment, $shipment->toArray(), null, $request);
        $shipment->delete();
        return response()->json(null, 204);
    }
}
