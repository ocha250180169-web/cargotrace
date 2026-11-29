<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\ShipmentMapPresenter;
use App\Services\TrackingService;

class TrackingController extends Controller
{
    public function index(Request $request, ShipmentMapPresenter $mapPresenter)
    {
        $query = Shipment::with(['customer','carrier','origin','destination','trackingEvents.location'])
            ->whereNotIn('current_status', ['DELIVERED'])
            ->latest();

        if (Auth::user()->role === 'customer') {
            $query->where('customer_id', Auth::id());
        }

        if ($request->filled('q')) {
            $term = $request->q;
            $query->where(fn ($q) => $q->where('shipment_number', 'like', "%{$term}%")
                ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', "%{$term}%")));
        }

        $shipments = $query->paginate(8)->withQueryString();

        $mapShipments = (clone $query)
            ->limit(100)
            ->get()
            ->map(fn ($shipment) => $mapPresenter->present($shipment))
            ->values();

        return view('tracking.index', compact('shipments', 'mapShipments'));
    }

    public function store(Request $request, Shipment $shipment, TrackingService $tracking)
    {
        abort_unless(Auth::user()->isStaff(),403);
        $data = $request->validate([
            'status'=>'required|in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,DELIVERED',
            'event_time'=>'required|date',
            'location_id'=>'nullable|exists:locations,id',
            'description'=>'required|string|max:500',
            'latitude'=>'nullable|numeric|between:-90,90',
            'longitude'=>'nullable|numeric|between:-180,180',
            'estimated_arrival'=>'nullable|date',
        ]);
        $tracking->create($shipment, $data, Auth::user(), $request);
        return back()->with('success','Tracking event added successfully.');
    }
}
