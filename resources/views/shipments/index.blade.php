@extends('layouts.app')
@section('title', 'Shipment Management')
@section('heading', 'Shipment Management')
@section('content')
<section class="panel shipment-management">
    <div class="panel-head">
        <div><h2>All Shipments</h2><p class="muted">{{ number_format($shipments->total()) }} shipments across the network</p></div>
        @if(auth()->user()->isStaff())
            <a class="btn primary" href="{{ route('shipments.create') }}">＋ Create Shipment</a>
        @endif
    </div>
    <form class="filters shipment-filters" method="GET" action="{{ route('shipments.index') }}">
        <label class="sr-only" for="shipment-list-search">Search shipments</label>
        <input id="shipment-list-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search shipment number or customer...">
        <label class="sr-only" for="shipment-status-filter">Filter by status</label>
        <select id="shipment-status-filter" name="status">
            <option value="">All Statuses</option>
            @foreach(['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ str_replace('_', ' ', $status) }}</option>
            @endforeach
        </select>
        <label class="sr-only" for="shipment-carrier-filter">Filter by carrier</label>
        <select id="shipment-carrier-filter" name="carrier_id">
            <option value="">All Carriers</option>
            @foreach($carriers as $carrier)
                <option value="{{ $carrier->id }}" @selected((string) request('carrier_id') === (string) $carrier->id)>{{ $carrier->name }}</option>
            @endforeach
        </select>
        <select name="origin_id" aria-label="Filter by origin">
            <option value="">All Origins</option>
            @foreach($locations as $location)
                <option value="{{ $location->id }}" @selected((string) request('origin_id') === (string) $location->id)>{{ $location->name }}</option>
            @endforeach
        </select>
        <select name="destination_id" aria-label="Filter by destination">
            <option value="">All Destinations</option>
            @foreach($locations as $location)
                <option value="{{ $location->id }}" @selected((string) request('destination_id') === (string) $location->id)>{{ $location->name }}</option>
            @endforeach
        </select>
        <label class="date-filter">From<input type="date" name="from" value="{{ request('from') }}"></label>
        <label class="date-filter">To<input type="date" name="to" value="{{ request('to') }}"></label>
        <label class="delayed-filter"><input type="checkbox" name="delayed" value="1" @checked(request()->boolean('delayed'))> Delayed only</label>
        <button class="btn primary" type="submit">Filter</button>
        @if(request()->hasAny(['q', 'status', 'carrier_id', 'origin_id', 'destination_id', 'from', 'to', 'delayed']))
            <a class="btn secondary" href="{{ route('shipments.index') }}">Clear</a>
        @endif
    </form>
    <div class="table-wrap">
        <table class="shipment-table">
            <thead><tr><th>Shipment Number</th><th>Customer</th><th>Carrier</th><th>Origin → Destination</th><th>Status</th><th>Expected Arrival</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($shipments as $shipment)
                <tr>
                    <td><span class="shipment-number-with-icon"><x-ship-illustration class="shipment-row-ship" /><b>{{ $shipment->shipment_number }}</b></span></td>
                    <td>{{ $shipment->customer->name }}</td>
                    <td>{{ $shipment->carrier->name }}</td>
                    <td>{{ $shipment->origin->city }} → {{ $shipment->destination->city }}</td>
                    <td><span class="status {{ strtolower($shipment->current_status) }}">{{ str_replace('_', ' ', $shipment->current_status) }}</span></td>
                    <td>{{ $shipment->expected_arrival->format('d M Y, H:i') }}</td>
                    <td><a class="btn tiny secondary" href="{{ route('shipments.show', $shipment) }}">Details</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty"><x-ship-illustration class="empty-ship" /><span>No shipments match these filters.</span></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $shipments->links() }}</div>
</section>
@endsection
