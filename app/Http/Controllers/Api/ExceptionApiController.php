<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\Request;

class ExceptionApiController extends Controller
{
    public function index(Request $request, Shipment $shipment)
    {
        if ($request->user()->role === 'customer' && $shipment->customer_id !== $request->user()->id) abort(403);
        return response()->json(['data' => $shipment->exceptions()->latest()->paginate(15)]);
    }

    public function store(Request $request, Shipment $shipment, ExceptionService $exceptions)
    {
        abort_unless(in_array($request->user()->role, ['admin', 'operator'], true), 403);
        $data = $request->validate([
            'type' => 'required|in:CUSTOMS_HOLD,WEATHER_DELAY,PORT_CONGESTION,DAMAGED,MISROUTED,DOCUMENTATION_ISSUE',
            'severity' => 'required|in:LOW,MEDIUM,HIGH',
            'description' => 'required|string|max:1000',
        ]);
        $exception = $exceptions->create($shipment, $data, $request);
        return response()->json(['data' => $exception], 201);
    }

    public function update(Request $request, ShipmentException $exception, ExceptionService $exceptions)
    {
        abort_unless(in_array($request->user()->role, ['admin', 'operator'], true), 403);
        $data = $request->validate([
            'status' => 'required|in:OPEN,INVESTIGATING,RESOLVED',
            'severity' => 'sometimes|in:LOW,MEDIUM,HIGH',
            'description' => 'sometimes|string|max:1000',
        ]);
        return response()->json(['data' => $exceptions->update($exception, $data, $request)]);
    }
}
