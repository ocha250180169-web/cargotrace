<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class ExceptionApiController extends Controller
{
    public function index(Request $request, Shipment $shipment)
    {
        if ($request->user()->role === 'customer' && $shipment->customer_id !== $request->user()->id) abort(403);
        return response()->json(['data' => $shipment->exceptions()->latest()->paginate(15)]);
    }

    public function store(Request $request, Shipment $shipment)
    {
        abort_unless(in_array($request->user()->role, ['admin', 'operator'], true), 403);
        $data = $request->validate([
            'type' => 'required|in:CUSTOMS_HOLD,WEATHER_DELAY,PORT_CONGESTION,DAMAGED,MISROUTED,DOCUMENTATION_ISSUE',
            'severity' => 'required|in:LOW,MEDIUM,HIGH',
            'description' => 'required|string|max:1000',
        ]);
        $data['detected_at'] = now();
        $data['status'] = 'OPEN';
        $exception = $shipment->exceptions()->create($data);
        app(AuditLogger::class)->log('exception.created', $exception, null, $exception->toArray(), $request);
        return response()->json(['data' => $exception], 201);
    }

    public function update(Request $request, ShipmentException $exception)
    {
        abort_unless(in_array($request->user()->role, ['admin', 'operator'], true), 403);
        $data = $request->validate([
            'status' => 'required|in:OPEN,INVESTIGATING,RESOLVED',
            'severity' => 'sometimes|in:LOW,MEDIUM,HIGH',
            'description' => 'sometimes|string|max:1000',
        ]);
        $before = $exception->getAttributes();
        $data['resolved_at'] = $data['status'] === 'RESOLVED' ? now() : null;
        $exception->update($data);
        app(AuditLogger::class)->log('exception.updated', $exception, $before, $exception->getAttributes(), $request);
        return response()->json(['data' => $exception->fresh()]);
    }
}
