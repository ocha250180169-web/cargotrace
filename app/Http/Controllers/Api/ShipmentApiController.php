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
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Carbon;

class ShipmentApiController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'from' => 'sometimes|date',
            'to' => 'sometimes|date|after_or_equal:from',
            'sort' => 'sometimes|in:shipment_number,expected_arrival,created_at,current_status',
            'direction' => 'sometimes|in:asc,desc',
        ]);
        $query = Shipment::with(['customer', 'carrier', 'origin', 'destination']);
        if ($request->user()->role === 'customer') {
            $query->where('customer_id', $request->user()->id);
        }
        if ($request->filled('status')) $query->where('current_status', $request->string('status'));
        if ($request->filled('carrier_id')) $query->where('carrier_id', $request->integer('carrier_id'));
        if ($request->filled('origin_id')) $query->where('origin_id', $request->integer('origin_id'));
        if ($request->filled('destination_id')) $query->where('destination_id', $request->integer('destination_id'));
        if ($request->filled('from')) $query->whereDate('created_at', '>=', $filters['from']);
        if ($request->filled('to')) $query->whereDate('created_at', '<=', $filters['to']);
        if ($request->filled('q')) {
            $q = $request->string('q');
            $query->where('shipment_number', 'like', "%{$q}%");
        }
        if ($request->boolean('delayed')) $query->delayed();
        $sort = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? 'desc';
        return response()->json($query->orderBy($sort, $direction)->paginate((int) $request->input('per_page', 15)));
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
        $shipment = DB::transaction(function () use ($data, $request) {
            $shipment = Shipment::create($data);
            app(AuditLogger::class)->log('shipment.created', $shipment, null, $shipment->toArray(), $request);
            return $shipment;
        });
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
            'origin_id' => 'sometimes|integer|exists:locations,id',
            'destination_id' => 'sometimes|integer|exists:locations,id',
            'cargo_type' => 'sometimes|string|max:100',
            'weight_kg' => 'sometimes|numeric|min:0.1',
            'volume_m3' => 'sometimes|nullable|numeric|min:0',
            'expected_departure' => 'sometimes|date',
            'expected_arrival' => 'sometimes|date',
            'status' => 'sometimes|in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,DELIVERED',
        ]);
        if (isset($data['origin_id'], $data['destination_id'])
            && (int) $data['origin_id'] === (int) $data['destination_id']) {
            throw ValidationException::withMessages(['destination_id' => ['The destination must differ from the origin.']]);
        }
        $updated = DB::transaction(function () use ($shipment, $data, $request, $lifecycle) {
            $shipment = Shipment::query()->lockForUpdate()->findOrFail($shipment->id);
            if (isset($data['origin_id']) && (int) $data['origin_id'] === (int) $shipment->destination_id
                && ! isset($data['destination_id'])) {
                throw ValidationException::withMessages(['origin_id' => ['The origin must differ from the destination.']]);
            }
            if (isset($data['destination_id']) && (int) $data['destination_id'] === (int) $shipment->origin_id
                && ! isset($data['origin_id'])) {
                throw ValidationException::withMessages(['destination_id' => ['The destination must differ from the origin.']]);
            }
            $departure = isset($data['expected_departure'])
                ? Carbon::parse($data['expected_departure'])
                : $shipment->expected_departure;
            $arrival = isset($data['expected_arrival'])
                ? Carbon::parse($data['expected_arrival'])
                : $shipment->expected_arrival;
            if ($arrival->lessThanOrEqualTo($departure)) {
                throw ValidationException::withMessages([
                    'expected_arrival' => ['Expected arrival must be after expected departure.'],
                ]);
            }
            $statusChanged = false;
            if (isset($data['status'])) {
                if ($shipment->current_status === 'DELIVERED') {
                    throw ValidationException::withMessages([
                        'status' => ['Delivered shipments cannot change status.'],
                    ]);
                }
                $status = $data['status'];
                if (! $lifecycle->canTransition($shipment->current_status, $status)) {
                    throw ValidationException::withMessages([
                        'status' => ['The requested status does not follow the shipment lifecycle.'],
                    ]);
                }
                $data['current_status'] = $status;
                unset($data['status']);
                $statusChanged = true;
            }
            $before = $shipment->getAttributes();
            $shipment->update($data);
            app(AuditLogger::class)->log('shipment.updated', $shipment, $before, $shipment->getAttributes(), $request);
            if ($statusChanged) {
                $shipment->customer->notify(new ShipmentUpdateNotification(
                    $shipment,
                    'Shipment status changed to '.str_replace('_', ' ', $shipment->current_status).'.'
                ));
            }
            return $shipment->fresh();
        });
        return response()->json(['data' => $updated]);
    }

    public function destroy(Request $request, Shipment $shipment)
    {
        abort_unless($request->user()->role === 'admin', 403);
        DB::transaction(function () use ($shipment, $request) {
            app(AuditLogger::class)->log('shipment.deleted', $shipment, [
                'shipment' => $shipment->toArray(),
                'items' => $shipment->items()->get()->toArray(),
            ], null, $request);
            $shipment->delete();
        });
        return response()->json(null, 204);
    }
}
