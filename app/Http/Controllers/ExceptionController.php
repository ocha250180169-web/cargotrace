<?php

namespace App\Http\Controllers;

use App\Models\ShipmentException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\AuditLogger;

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

    public function update(Request $request, ShipmentException $exception, AuditLogger $audit)
    {
        abort_unless(Auth::user()->isStaff(),403);
        $data = $request->validate(['status'=>'required|in:OPEN,INVESTIGATING,RESOLVED']);
        $data['resolved_at'] = $data['status'] === 'RESOLVED' ? now() : null;
        $before = $exception->only(['status', 'resolved_at']);
        $exception->update($data);
        $audit->log('exception.status_changed', $exception, $before, $exception->only(['status', 'resolved_at']), $request);
        return back()->with('success','Exception diperbarui.');
    }
}
