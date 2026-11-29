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
use App\Services\ExternalDataService;
use App\Notifications\ShipmentUpdateNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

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
        $this->normalizeItems($request);
        $data = $request->validate([
            'customer_id'=>'required|exists:users,id','carrier_id'=>'required|exists:carriers,id',
            'origin_id'=>'required|exists:locations,id','destination_id'=>'required|exists:locations,id|different:origin_id',
            'cargo_type'=>'required|string|max:100','weight_kg'=>'required|numeric|min:0.1',
            'volume_m3'=>'nullable|numeric|min:0',
            'expected_departure'=>'required|date','expected_arrival'=>'required|date|after:expected_departure',
            'items'=>'nullable|array',
            'items.*.description'=>'required|string|max:255',
            'items.*.quantity'=>'required|integer|min:1',
            'items.*.weight_kg'=>'nullable|numeric|min:0.01',
        ]);
        $data['shipment_number'] = 'CT'.now()->format('ymd').strtoupper(Str::random(5));
        $data['current_status'] = 'CREATED';
        $items = $data['items'] ?? [];
        unset($data['items']);
        $shipment = DB::transaction(function () use ($data, $items, $request) {
            $shipment = Shipment::create($data);
            $shipment->items()->createMany($items);
            app(AuditLogger::class)->log('shipment.created', $shipment, null, [
                'shipment' => $shipment->toArray(),
                'items' => $shipment->items()->get()->toArray(),
            ], $request);

            return $shipment;
        });
        return redirect()->route('shipments.show',$shipment)->with('success','Shipment created successfully.');
    }

    public function edit(Shipment $shipment)
    {
        $this->staffOnly();
        $carriers = Carrier::orderBy('name')->get();
        $locations = Location::orderBy('name')->get();
        $shipment->load('items');
        return view('shipments.edit', compact('shipment', 'carriers', 'locations'));
    }

    public function update(Request $request, Shipment $shipment, AuditLogger $audit)
    {
        $this->staffOnly();
        $this->normalizeItems($request);
        $data = $request->validate([
            'carrier_id'=>'required|exists:carriers,id',
            'origin_id'=>'required|exists:locations,id',
            'destination_id'=>'required|exists:locations,id|different:origin_id',
            'cargo_type'=>'required|string|max:100',
            'weight_kg'=>'required|numeric|min:0.1',
            'volume_m3'=>'nullable|numeric|min:0',
            'expected_departure'=>'required|date',
            'expected_arrival'=>'required|date|after:expected_departure',
            'items'=>'nullable|array',
            'items.*.description'=>'required|string|max:255',
            'items.*.quantity'=>'required|integer|min:1',
            'items.*.weight_kg'=>'nullable|numeric|min:0.01',
        ]);
        $items = $data['items'] ?? [];
        unset($data['items']);
        DB::transaction(function () use ($shipment, $data, $items, $audit, $request) {
            $before = [
                'shipment' => $shipment->getAttributes(),
                'items' => $shipment->items()->get()->toArray(),
            ];
            $shipment->update($data);
            $shipment->items()->delete();
            $shipment->items()->createMany($items);
            $audit->log('shipment.updated', $shipment, $before, [
                'shipment' => $shipment->fresh()->getAttributes(),
                'items' => $shipment->items()->get()->toArray(),
            ], $request);
        });
        return redirect()->route('shipments.show', $shipment)->with('success', 'Shipment updated successfully.');
    }

    public function destroy(Request $request, Shipment $shipment, AuditLogger $audit)
    {
        abort_unless(Auth::user()->role === 'admin', 403);
        DB::transaction(function () use ($shipment, $audit, $request) {
            $audit->log('shipment.deleted', $shipment, [
                'shipment' => $shipment->toArray(),
                'items' => $shipment->items()->get()->toArray(),
            ], null, $request);
            $shipment->delete();
        });
        return redirect()->route('shipments.index')->with('success', 'Shipment deleted successfully.');
    }

    public function show(
        Shipment $shipment,
        EtaCalculator $etaCalculator,
        ShipmentMapPresenter $mapPresenter,
        ExternalDataService $externalData
    )
    {
        $this->authorizeShipment($shipment);
        $shipment->load(['customer','carrier','origin','destination','trackingEvents.location','exceptions','items']);
        $locations = Location::all();
        $eta = $etaCalculator->calculate($shipment);
        $trackingMapData = $mapPresenter->present($shipment);
        $currentEvent = $shipment->trackingEvents->reverse()->first(fn ($event) =>
            $event->location_id !== null || ($event->latitude !== null && $event->longitude !== null)
        );
        $currentLocation = $currentEvent?->location?->name
            ?? ($currentEvent ? $currentEvent->latitude.', '.$currentEvent->longitude : null);
        $weather = [
            'destination' => $this->cachedWeather($externalData, $shipment->destination->latitude, $shipment->destination->longitude),
            'current' => $currentEvent
                ? $this->cachedWeather(
                    $externalData,
                    $currentEvent->latitude ?? $currentEvent->location?->latitude,
                    $currentEvent->longitude ?? $currentEvent->location?->longitude
                )
                : null,
        ];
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
        return view('shipments.show', compact('shipment','locations','eta','currentLocation','timeline','nextStatus','trackingMapData','weather'));
    }

    public function updateStatus(Request $request, Shipment $shipment, ShipmentLifecycle $lifecycle, AuditLogger $audit)
    {
        $this->staffOnly();
        $request->validate(['status'=>'required|in:'.implode(',',$this->statuses)]);
        DB::transaction(function () use ($shipment, $request, $audit, $lifecycle) {
            $lockedShipment = Shipment::query()->lockForUpdate()->findOrFail($shipment->id);
            abort_if($lockedShipment->current_status === 'DELIVERED', 422, 'Delivered shipments cannot change status.');
            abort_unless($lifecycle->canTransition($lockedShipment->current_status, $request->status), 422, 'The requested status does not follow the shipment lifecycle.');
            $before = $lockedShipment->only(['current_status']);
            $lockedShipment->update(['current_status'=>$request->status]);
            $audit->log('shipment.status_changed', $lockedShipment, $before, $lockedShipment->only(['current_status']), $request);
            $lockedShipment->customer->notify(new ShipmentUpdateNotification(
                $lockedShipment,
                'Shipment status changed to '.str_replace('_', ' ', $lockedShipment->current_status).'.'
            ));
        });
        return back()->with('success','Shipment status updated.');
    }

    private function normalizeItems(Request $request): void
    {
        $input = $request->input('items');
        if ($input !== null && ! is_array($input)) {
            return;
        }
        $items = collect($request->input('items', []))
            ->filter(fn ($item) => is_array($item) && (filled($item['description'] ?? null)
                || filled($item['quantity'] ?? null)
                || filled($item['weight_kg'] ?? null)))
            ->values()
            ->all();
        $request->merge(['items' => $items]);
    }

    private function cachedWeather(ExternalDataService $service, $latitude, $longitude): ?array
    {
        if ($latitude === null || $longitude === null) {
            return null;
        }

        return Cache::remember(
            'cargotrace.weather.'.md5($latitude.','.$longitude),
            now()->addMinutes(30),
            fn () => $service->weather((float) $latitude, (float) $longitude)
        );
    }

    private function authorizeShipment(Shipment $shipment): void
    {
        abort_if(Auth::user()->role === 'customer' && $shipment->customer_id !== Auth::id(),403);
    }
}
