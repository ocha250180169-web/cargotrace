<?php

namespace App\Http\Controllers;

use App\Models\ShipmentException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\ExceptionService;
use App\Models\Shipment;

class ExceptionController extends Controller
{
    public function index(Request $request)
    {
        $query = ShipmentException::with('shipment')->latest();
        if (Auth::user()->role === 'customer') {
            $query->whereHas('shipment',fn($q)=>$q->where('customer_id',Auth::id()));
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(fn ($exceptions) => $exceptions
                ->where('type', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhereHas('shipment', fn ($shipment) => $shipment->where('shipment_number', 'like', "%{$term}%")));
        }

        if (\in_array($request->input('severity'), ['LOW', 'MEDIUM', 'HIGH'], true)) {
            $query->where('severity', $request->input('severity'));
        }
        if (\in_array($request->input('status'), ['OPEN', 'INVESTIGATING', 'RESOLVED'], true)) {
            $query->where('status', $request->input('status'));
        }

        $exceptions = $query->paginate(12)->withQueryString();
        return view('exceptions.index',compact('exceptions'));
    }

    public function update(Request $request, ShipmentException $exception, ExceptionService $exceptions)
    {
        abort_unless(Auth::user()->isStaff(),403);
        $data = $request->validate(['status'=>'required|in:OPEN,INVESTIGATING,RESOLVED']);
        $exceptions->update($exception, $data, $request);
        return back()->with('success','Exception updated successfully.');
    }

    public function store(Request $request, Shipment $shipment, ExceptionService $exceptions)
    {
        abort_unless(Auth::user()->isStaff(), 403);
        $data = $request->validate([
            'type'=>'required|in:CUSTOMS_HOLD,WEATHER_DELAY,PORT_CONGESTION,DAMAGED,MISROUTED,DOCUMENTATION_ISSUE',
            'severity'=>'required|in:LOW,MEDIUM,HIGH',
            'description'=>'required|string|max:1000',
        ]);
        $exceptions->create($shipment, $data, $request);
        return back()->with('success', 'Exception created successfully.');
    }
}
