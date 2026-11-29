@extends('layouts.app')
@section('title', 'Shipment Tracking')
@section('heading', 'Shipment Tracking')
@section('content')
@php
    $trackedShipment = request()->filled('q') ? $shipments->first() : null;
    $selectedShipment = $trackedShipment ?? $shipments->first();
    $selectedMapShipment = $selectedShipment
        ? $mapShipments->firstWhere('shipment_number', $selectedShipment->shipment_number)
        : null;
    $progressStatuses = ['BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
@endphp
<section class="panel tracking-lookup">
    <div>
        <h2>Track a shipment</h2>
        <p class="muted">Enter a shipment number to view its latest progress and route.</p>
    </div>
    <form class="tracking-search" method="GET" action="{{ route('tracking.index') }}">
        <label class="sr-only" for="shipment-search">Shipment number</label>
        <input id="shipment-search" name="q" value="{{ request('q') }}" placeholder="Enter shipment number..." required>
        <button class="btn primary" type="submit">Track Shipment</button>
    </form>
</section>

@if($trackedShipment)
    @php($currentStep = array_search($trackedShipment->current_status, $progressStatuses, true))
    <section class="panel tracked-summary">
        <div class="tracked-summary-head">
            <div>
                <span class="eyebrow">SHIPMENT REFERENCE</span>
                <h2>{{ $trackedShipment->shipment_number }}</h2>
                <p class="muted">{{ $trackedShipment->origin->city }} → {{ $trackedShipment->destination->city }}</p>
            </div>
            <span class="status {{ strtolower($trackedShipment->current_status) }}">{{ str_replace('_', ' ', $trackedShipment->current_status) }}</span>
        </div>
        <div class="tracking-progress" aria-label="Shipment progress">
            @foreach($progressStatuses as $stepIndex => $step)
                @php($isComplete = $trackedShipment->current_status === 'DELIVERED' || ($currentStep !== false && $currentStep > $stepIndex))
                @php($isCurrent = $currentStep === $stepIndex && $trackedShipment->current_status !== 'DELIVERED')
                <div class="progress-step {{ $isComplete ? 'complete' : '' }} {{ $isCurrent ? 'current' : '' }}">
                    <span class="progress-marker" aria-hidden="true">{{ $isComplete ? '✓' : $stepIndex + 1 }}</span>
                    <span>{{ $step === 'PICKED_UP' ? 'Picked Up' : ($step === 'IN_TRANSIT' ? 'In Transit' : ($step === 'DELIVERED' && $trackedShipment->current_status !== 'DELIVERED' ? 'Arriving Soon' : ucfirst(strtolower($step)))) }}</span>
                </div>
            @endforeach
        </div>
        <div class="tracked-timeline">
            <div class="panel-head"><div><h3>Shipment Timeline</h3><p class="muted">Updates recorded for this shipment</p></div></div>
            @forelse($trackedShipment->trackingEvents->reverse() as $event)
                <article class="timeline-item">
                    <span class="timeline-dot"></span>
                    <div>
                        <b>{{ str_replace('_', ' ', $event->status) }}</b>
                        <small>{{ $event->event_time->format('d M Y, H:i') }} · {{ $event->location?->name ?? 'Location update' }}</small>
                        <p>{{ $event->description }}</p>
                    </div>
                </article>
            @empty
                <div class="empty"><x-ship-illustration class="empty-ship" /><span>No tracking events have been recorded yet.</span></div>
            @endforelse
        </div>
    </section>
@elseif(request()->filled('q'))
    <div class="alert error" role="status">No active shipment matched that search. Check the shipment number and try again.</div>
@endif

<div class="tracking-layout">
    <section class="panel tracking-map-panel">
        <div class="panel-head">
            <div><h3>Tracking Map</h3><p class="muted">Route and latest position for the selected shipment</p></div>
            <span class="live-badge"><i></i> Shipment routes</span>
        </div>
        <div id="tracking-map" class="map tracking-map" role="img" aria-label="Map of shipment routes"></div>
    </section>
    <aside class="panel tracking-list">
        <div class="panel-head">
            <div><h3>Shipment Info</h3><p class="muted">{{ $selectedShipment ? $selectedShipment->shipment_number : 'Select a shipment' }}</p></div>
        </div>
        @if($selectedShipment)
            @php($selectedLatest = $selectedShipment->trackingEvents->last())
            <div class="tracking-info-card">
                <span class="status {{ strtolower($selectedShipment->current_status) }}">{{ str_replace('_', ' ', $selectedShipment->current_status) }}</span>
                <div class="tracking-info-route">
                    <span><small>Origin</small><b>{{ $selectedShipment->origin->city }}</b></span>
                    <span aria-hidden="true">→</span>
                    <span><small>Destination</small><b>{{ $selectedShipment->destination->city }}</b></span>
                </div>
                <dl>
                    <div><dt>Latest location</dt><dd>{{ $selectedLatest?->location?->name ?? 'Awaiting first update' }}</dd></div>
                    <div><dt>Expected arrival</dt><dd>{{ $selectedShipment->expected_arrival->format('d M Y') }}</dd></div>
                    <div><dt>Carrier</dt><dd>{{ $selectedShipment->carrier->name }}</dd></div>
                </dl>
            </div>
        @else
            <div class="empty"><x-ship-illustration class="empty-ship" /><span>No active shipments are available to map.</span></div>
        @endif
        <div class="panel-head tracking-list-heading"><div><h3>Active Shipments</h3><p class="muted">{{ $shipments->total() }} shipments</p></div></div>
        <div class="tracking-items">
            @forelse($shipments as $shipment)
                @php($latest = $shipment->trackingEvents->last())
                <a class="tracking-item {{ $selectedShipment && $selectedShipment->is($shipment) ? 'selected' : '' }}" href="{{ route('tracking.index', ['q' => $shipment->shipment_number]) }}">
                    <div>
                        <b>{{ $shipment->shipment_number }}</b>
                        <span class="status {{ strtolower($shipment->current_status) }}">{{ str_replace('_', ' ', $shipment->current_status) }}</span>
                    </div>
                    <small>{{ $shipment->origin->city }} → {{ $shipment->destination->city }}</small>
                    <small>{{ $latest?->location?->name ?? 'Latest location pending' }}</small>
                    <em>ETA · {{ $shipment->expected_arrival->format('d M Y') }}</em>
                </a>
            @empty
                <div class="empty"><x-ship-illustration class="empty-ship" /><span>No active shipments found.</span></div>
            @endforelse
        </div>
        <div class="pagination">{{ $shipments->links() }}</div>
    </aside>
</div>
@endsection
@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/cargotrace-map.js') }}"></script>
<script>
const shipment = @json($selectedMapShipment);
const map = L.map('tracking-map', { minZoom: 2 }).setView([20, 0], 2);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: 19
}).addTo(map);
window.CargoTraceMap.renderShipment(map, shipment);
</script>
@endpush
