@extends('layouts.app')
@section('title', 'Shipment Detail')
@section('heading', 'Shipment Detail')
@section('content')
<section class="panel shipment-overview">
    <div class="shipment-overview-header">
        <div class="shipment-detail-photo">
            <img src="{{ asset('images/ship-hero.jpg') }}" alt="" loading="lazy" aria-hidden="true">
            <span class="shipment-photo-caption">GLOBAL SHIPMENT<br>VISIBILITY</span>
        </div>
        <div class="shipment-overview-content">
            <div class="detail-top">
                <div>
                    <span class="eyebrow">SHIPMENT REFERENCE</span>
                    <h2>{{ $shipment->shipment_number }}</h2>
                    <span class="status {{ strtolower($shipment->current_status) }}">{{ str_replace('_', ' ', $shipment->current_status) }}</span>
                </div>
                <div>
                    @if(auth()->user()->isStaff())
                        <a class="btn secondary" href="{{ route('shipments.edit', $shipment) }}">Edit Shipment</a>
                    @endif
                    <a class="btn secondary" href="{{ route('shipments.index') }}">Back to shipments</a>
                    @if(auth()->user()->role === 'admin')
                        <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" onsubmit="return confirm('Delete this shipment permanently?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn danger" type="submit">Delete Shipment</button>
                        </form>
                    @endif
                </div>
            </div>
            <div class="shipment-route">
                <div><small>Origin</small><strong>{{ $shipment->origin->name }}</strong><span>{{ $shipment->origin->city }}, {{ $shipment->origin->country }}</span></div>
                <span class="route-connector" aria-hidden="true">→</span>
                <div><small>Destination</small><strong>{{ $shipment->destination->name }}</strong><span>{{ $shipment->destination->city }}, {{ $shipment->destination->country }}</span></div>
            </div>
        </div>
    </div>
    <div class="shipment-facts">
        <div><small>Customer</small><b>{{ $shipment->customer->name }}</b></div>
        <div><small>Carrier</small><b>{{ $shipment->carrier->name }}</b></div>
        <div><small>Weight</small><b>{{ number_format($shipment->weight_kg, 2) }} kg</b></div>
        <div><small>Estimated Arrival</small><b>{{ $eta['eta']?->format('d M Y, H:i') ?? 'Not available' }}</b></div>
    </div>
</section>

<section class="panel">
    <div class="panel-head"><div><h2>Shipment Items</h2><p class="muted">Cargo item details</p></div></div>
    <div class="table-wrap">
        <table><thead><tr><th>Description</th><th>Quantity</th><th>Weight</th></tr></thead><tbody>
            @forelse($shipment->items as $item)
                <tr><td>{{ $item->description }}</td><td>{{ $item->quantity }}</td><td>{{ $item->weight_kg !== null ? number_format($item->weight_kg, 2).' kg' : 'Not specified' }}</td></tr>
            @empty
                <tr><td colspan="3" class="empty">No items have been added to this shipment.</td></tr>
            @endforelse
        </tbody></table>
    </div>
</section>

<section class="panel">
    <div class="panel-head"><div><h2>Weather at destination</h2><p class="muted">Contextual information only - not a delay prediction</p></div></div>
    @if($weather['destination'])
        @if($weather['destination']['ok'])
            <p>{{ $weather['destination']['data']['current']['temperature_2m'] ?? 'Not available' }} °C current temperature at {{ $shipment->destination->city }}, {{ $shipment->destination->country }}.</p>
        @else
            <p class="muted">Weather information is temporarily unavailable. Please try again later.</p>
        @endif
    @else
        <p class="muted">Weather information is unavailable because destination coordinates have not been recorded.</p>
    @endif
    @if($weather['current'])
        <h3>Weather at current location</h3>
        @if($weather['current']['ok'])
            <p>{{ $weather['current']['data']['current']['temperature_2m'] ?? 'Not available' }} °C current temperature at the latest reported location.</p>
        @else
            <p class="muted">Current location weather is temporarily unavailable. Please try again later.</p>
        @endif
        <p class="muted">Contextual information only - not a delay prediction</p>
    @endif
</section>

<nav class="detail-tabs" aria-label="Shipment details">
    <a href="#shipment-timeline">Timeline</a>
    <a href="#shipment-map-section">Map</a>
    <a href="#shipment-documents">Documents</a>
</nav>

<section class="detail-grid">
    <section class="panel" id="shipment-timeline">
        <div class="panel-head"><div><h2>Tracking Timeline</h2><p class="muted">Shipment events and operational exceptions</p></div></div>
        <div class="timeline">
            @forelse($timeline as $item)
                <article class="timeline-item">
                    <span class="timeline-dot {{ $item['type'] === 'exception' ? 'exception-dot' : '' }}"></span>
                    <div>
                        @if($item['type'] === 'tracking')
                            @php($event = $item['record'])
                            <b>{{ str_replace('_', ' ', $event->status) }}</b>
                            <small>{{ $event->event_time->format('d M Y, H:i') }} · {{ $event->location?->name ?? 'Location update' }}</small>
                            <p>{{ $event->description }}</p>
                        @else
                            @php($exception = $item['record'])
                            <b>EXCEPTION · {{ str_replace('_', ' ', $exception->type) }}</b>
                            <small>{{ $exception->detected_at->format('d M Y, H:i') }} · {{ ucfirst(strtolower($exception->severity)) }} · {{ ucfirst(strtolower($exception->status)) }}</small>
                            <p>{{ $exception->description }}</p>
                        @endif
                    </div>
                </article>
            @empty
                <div class="empty"><x-ship-illustration class="empty-ship" /><span>No tracking events or exceptions have been recorded.</span></div>
            @endforelse
        </div>
    </section>
    <section class="panel shipment-information">
        <div class="panel-head"><div><h2>Shipment Information</h2><p class="muted">Route and delivery details</p></div></div>
        <dl class="info-grid">
            <div><dt>Cargo Type</dt><dd>{{ $shipment->cargo_type }}</dd></div>
            <div><dt>Volume</dt><dd>{{ $shipment->volume_m3 ? number_format($shipment->volume_m3, 3).' m³' : 'Not specified' }}</dd></div>
            <div><dt>Expected Departure</dt><dd>{{ $shipment->expected_departure->format('d M Y, H:i') }}</dd></div>
            <div><dt>Expected Arrival</dt><dd>{{ $shipment->expected_arrival->format('d M Y, H:i') }}</dd></div>
            <div><dt>Current Location</dt><dd>{{ $currentLocation ?? 'Not reported' }}</dd></div>
            <div><dt>Delay</dt><dd>{{ $eta['delayed'] ? number_format($eta['delay_hours'], 2).' hours · '.ucfirst(strtolower($eta['severity'])) : 'On time' }}</dd></div>
        </dl>
        @if(auth()->user()->isStaff() && $nextStatus)
            <form class="inline-form" method="POST" action="{{ route('shipments.status', $shipment) }}">
                @csrf
                @method('PATCH')
                <label>Next status
                    <select name="status" required><option value="{{ $nextStatus }}">{{ str_replace('_', ' ', $nextStatus) }}</option></select>
                </label>
                <button class="btn primary" type="submit">Update Status</button>
            </form>
        @endif
    </section>
</section>

@if(auth()->user()->isStaff() && $shipment->current_status !== 'DELIVERED')
    <section class="panel">
        <div class="panel-head"><div><h2>Add Tracking Event</h2><p class="muted">Record a real shipment update.</p></div></div>
        <form method="POST" action="{{ route('tracking.store', $shipment) }}" class="form-grid">
            @csrf
            <label>Status
                <select name="status" required>@foreach(['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'] as $status)<option value="{{ $status }}" @selected($shipment->current_status === $status)>{{ str_replace('_', ' ', $status) }}</option>@endforeach</select>
            </label>
            <label>Event Time<input type="datetime-local" name="event_time" value="{{ now()->format('Y-m-d\TH:i') }}" required></label>
            <label>Location
                <select name="location_id"><option value="">Select location</option>@foreach($locations as $location)<option value="{{ $location->id }}">{{ $location->name }}, {{ $location->country }}</option>@endforeach</select>
            </label>
            <label>Estimated Arrival<input type="datetime-local" name="estimated_arrival"></label>
            <label>Latitude<input type="number" step="any" name="latitude" placeholder="-6.200000"></label>
            <label>Longitude<input type="number" step="any" name="longitude" placeholder="106.816666"></label>
            <label class="span-2">Description<input name="description" required maxlength="500" placeholder="Enter tracking update..."></label>
            <div class="span-2"><button class="btn primary" type="submit">＋ Add Tracking Event</button></div>
        </form>
    </section>
@endif

@if(auth()->user()->isStaff())
    <section class="panel">
        <div class="panel-head"><div><h2>Create Exception</h2><p class="muted">Record an operational exception selected by staff.</p></div></div>
        <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="form-grid">
            @csrf
            <label>Type
                <select name="type" required>
                    @foreach(['CUSTOMS_HOLD', 'WEATHER_DELAY', 'PORT_CONGESTION', 'DAMAGED', 'MISROUTED', 'DOCUMENTATION_ISSUE'] as $type)
                        <option value="{{ $type }}" @selected(old('type') === $type)>{{ str_replace('_', ' ', $type) }}</option>
                    @endforeach
                </select>
            </label>
            <label>Severity<select name="severity" required>@foreach(['LOW', 'MEDIUM', 'HIGH'] as $severity)<option value="{{ $severity }}" @selected(old('severity', 'LOW') === $severity)>{{ $severity }}</option>@endforeach</select></label>
            <label class="span-2">Description<textarea name="description" maxlength="1000" required>{{ old('description') }}</textarea></label>
            <div class="span-2"><button class="btn primary" type="submit">Create Exception</button></div>
        </form>
    </section>
@endif

<section class="panel" id="shipment-map-section">
    <div class="panel-head"><div><h2>Route Map</h2><p class="muted">Recorded origin, tracking points, and destination</p></div></div>
    <div id="shipment-map" class="map shipment-detail-map"></div>
</section>
<section class="panel documents-panel" id="shipment-documents">
    <div class="panel-head"><div><h2>Documents</h2><p class="muted">Shipment documents associated with this route</p></div></div>
    <div class="empty"><x-ship-illustration class="empty-ship" /><span>No documents have been added to this shipment.</span></div>
</section>
@endsection
@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/cargotrace-map.js') }}"></script>
<script>
const shipmentRoute = @json($trackingMapData);
const map = L.map('shipment-map', { minZoom: 2 }).setView([20, 0], 2);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors', maxZoom: 19 }).addTo(map);
window.CargoTraceMap.renderShipment(map, shipmentRoute);
</script>
@endpush
