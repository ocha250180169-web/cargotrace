<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\Location;
use App\Models\ShipmentException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\ShipmentLifecycle;
use App\Services\ShipmentMapPresenter;
use App\Services\AuditLogger;
use App\Notifications\ShipmentUpdateNotification;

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

    public function store(Request $request, Shipment $shipment, ShipmentLifecycle $lifecycle, AuditLogger $audit)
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
        $last = $shipment->trackingEvents()->latest('event_time')->first();
        if ($last && now()->parse($data['event_time'])->lt($last->event_time)) {
            return back()->withErrors(['event_time'=>'Waktu event tidak boleh lebih lama dari event terakhir.']);
        }
        $data['created_by'] = Auth::id();
        if ($shipment->current_status !== $data['status']) {
            abort_unless($lifecycle->canTransition($shipment->current_status, $data['status']), 422, 'Status event tidak mengikuti lifecycle shipment.');
        }
        $event = $shipment->trackingEvents()->create($data);
        $shipment->update(['current_status'=>$data['status']]);
        $audit->log('tracking_event.created', $event, null, $event->toArray(), $request);
        $shipment->customer->notify(new ShipmentUpdateNotification($shipment, 'New tracking event: '.str_replace('_', ' ', $data['status']).'.'));

        if (!empty($data['estimated_arrival']) && now()->parse($data['estimated_arrival'])->gt($shipment->expected_arrival)) {
            ShipmentException::firstOrCreate(
                ['shipment_id'=>$shipment->id,'type'=>'WEATHER_DELAY','status'=>'OPEN'],
                ['severity'=>'MEDIUM','description'=>'ETA terbaru melewati expected arrival.','detected_at'=>now()]
            );
        }
        return back()->with('success','Tracking event berhasil ditambahkan.');
    }
}
