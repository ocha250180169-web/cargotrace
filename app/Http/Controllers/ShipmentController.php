<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\User;
use App\Models\Carrier;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Services\ShipmentLifecycle;
use App\Services\ShipmentMapPresenter;
use App\Services\AuditLogger;
use App\Services\EtaCalculator;
use App\Notifications\ShipmentUpdateNotification;

class ShipmentController extends Controller
{
    private array $statuses = ['CREATED','BOOKED','PICKED_UP','IN_TRANSIT','DELIVERED'];

    private function staffOnly(): void
    {
        abort_unless(Auth::user()->isStaff(), 403, 'Akses hanya untuk admin/operator.');
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Shipment::with(['customer','carrier','origin','destination']);
        if ($user->role === 'customer') $query->where('customer_id',$user->id);
        if ($request->filled('q')) {
            $term = $request->q;
            $query->where(fn($q) => $q->where('shipment_number','like',"%$term%")
                ->orWhereHas('customer',fn($c)=>$c->where('name','like',"%$term%")));
        }
        if ($request->filled('status')) $query->where('current_status',$request->status);
        if ($request->filled('carrier_id')) $query->where('carrier_id', $request->carrier_id);
        if ($request->filled('origin_id')) $query->where('origin_id', $request->origin_id);
        if ($request->filled('destination_id')) $query->where('destination_id', $request->destination_id);
        if ($request->filled('from')) $query->whereDate('created_at', '>=', $request->from);
        if ($request->filled('to')) $query->whereDate('created_at', '<=', $request->to);
        if ($request->boolean('delayed')) $query->delayed();
        $allowedSorts = ['shipment_number', 'expected_arrival', 'created_at', 'current_status'];
        $sort = in_array($request->sort, $allowedSorts, true) ? $request->sort : 'created_at';
        $direction = $request->direction === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sort, $direction);
        $shipments = $query->paginate(10)->withQueryString();
        $filters = [
            'carriers' => Carrier::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ];
        return view('shipments.index', compact('shipments') + $filters);
    }

    public function create()
    {
        $this->staffOnly();
        $customers = User::where('role','customer')->orderBy('name')->get();
        $carriers = Carrier::orderBy('name')->get();
        $locations = Location::orderBy('name')->get();
        return view('shipments.create', compact('customers','carriers','locations'));
    }

    public function store(Request $request)
    {
        $this->staffOnly();
        $data = $request->validate([
            'customer_id'=>'required|exists:users,id','carrier_id'=>'required|exists:carriers,id',
            'origin_id'=>'required|exists:locations,id','destination_id'=>'required|exists:locations,id|different:origin_id',
            'cargo_type'=>'required|string|max:100','weight_kg'=>'required|numeric|min:0.1',
            'volume_m3'=>'nullable|numeric|min:0',
            'expected_departure'=>'required|date','expected_arrival'=>'required|date|after:expected_departure',
        ]);
        $data['shipment_number'] = 'CT'.now()->format('ymd').strtoupper(Str::random(5));
        $data['current_status'] = 'CREATED';
        $shipment = Shipment::create($data);
        app(AuditLogger::class)->log('shipment.created', $shipment, null, $shipment->toArray(), $request);
        return redirect()->route('shipments.show',$shipment)->with('success','Shipment berhasil dibuat.');
    }

    public function show(Shipment $shipment, EtaCalculator $etaCalculator, ShipmentMapPresenter $mapPresenter)
    {
        $this->authorizeShipment($shipment);
        $shipment->load(['customer','carrier','origin','destination','trackingEvents.location','exceptions']);
        $locations = Location::all();
        $eta = $etaCalculator->calculate($shipment);
        $trackingMapData = $mapPresenter->present($shipment);
        $currentEvent = $shipment->trackingEvents->reverse()->first(fn ($event) =>
            $event->location_id !== null || ($event->latitude !== null && $event->longitude !== null)
        );
        $currentLocation = $currentEvent?->location?->name
            ?? ($currentEvent ? $currentEvent->latitude.', '.$currentEvent->longitude : null);
        $timeline = $shipment->trackingEvents->map(fn ($event) => [
            'type' => 'tracking',
            'time' => $event->event_time,
            'record' => $event,
        ])->concat($shipment->exceptions->map(fn ($exception) => [
            'type' => 'exception',
            'time' => $exception->detected_at,
            'record' => $exception,
        ]))->sortBy('time')->values();
        $currentIndex = array_search($shipment->current_status, ShipmentLifecycle::STATUSES, true);
        $nextStatus = $currentIndex === false ? null : (ShipmentLifecycle::STATUSES[$currentIndex + 1] ?? null);
        return view('shipments.show', compact('shipment','locations','eta','currentLocation','timeline','nextStatus','trackingMapData'));
    }

    public function updateStatus(Request $request, Shipment $shipment, ShipmentLifecycle $lifecycle, AuditLogger $audit)
    {
        $this->staffOnly();
        $request->validate(['status'=>'required|in:'.implode(',',$this->statuses)]);
        abort_unless($lifecycle->canTransition($shipment->current_status, $request->status), 422, 'Status harus mengikuti urutan lifecycle.');
        $before = $shipment->only(['current_status']);
        $shipment->update(['current_status'=>$request->status]);
        $audit->log('shipment.status_changed', $shipment, $before, $shipment->only(['current_status']), $request);
        $shipment->customer->notify(new ShipmentUpdateNotification($shipment, 'Shipment status changed to '.str_replace('_', ' ', $shipment->current_status).'.'));
        return back()->with('success','Status shipment diperbarui.');
    }

    private function authorizeShipment(Shipment $shipment): void
    {
        abort_if(Auth::user()->role === 'customer' && $shipment->customer_id !== Auth::id(),403);
    }
}
