@extends('layouts.app')
@section('title', 'Exception Management')
@section('heading', 'Exception Management')
@section('content')
<section class="panel">
    <div class="panel-head">
        <div><h2>Shipment Exceptions</h2><p class="muted">Operational disruptions that need attention.</p></div>
    </div>
    <form class="exception-filters" method="GET" action="{{ route('exceptions.index') }}" role="search">
        <label class="sr-only" for="exception-search">Search exceptions</label>
        <input id="exception-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search shipment or exception...">
        <label class="sr-only" for="exception-severity">Filter by severity</label>
        <select id="exception-severity" name="severity">
            <option value="">All Severities</option>
            @foreach(['LOW', 'MEDIUM', 'HIGH'] as $severity)
                <option value="{{ $severity }}" @selected(request('severity') === $severity)>{{ ucfirst(strtolower($severity)) }}</option>
            @endforeach
        </select>
        <label class="sr-only" for="exception-status">Filter by status</label>
        <select id="exception-status" name="status">
            <option value="">All Statuses</option>
            @foreach(['OPEN', 'INVESTIGATING', 'RESOLVED'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(strtolower($status)) }}</option>
            @endforeach
        </select>
        <button class="btn primary" type="submit">Apply Filters</button>
        @if(request()->hasAny(['q', 'severity', 'status']))
            <a class="btn secondary" href="{{ route('exceptions.index') }}">Clear</a>
        @endif
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Shipment</th><th>Type</th><th>Severity</th><th>Description</th><th>Detected</th><th>Status</th>@if(auth()->user()->isStaff())<th>Update</th>@endif</tr></thead>
            <tbody>
            @forelse($exceptions as $exception)
                <tr>
                    <td><a class="text-link" href="{{ route('shipments.show', $exception->shipment) }}">{{ $exception->shipment->shipment_number }}</a></td>
                    <td>{{ str_replace('_', ' ', $exception->type) }}</td>
                    <td><span class="severity {{ strtolower($exception->severity) }}">{{ ucfirst(strtolower($exception->severity)) }}</span></td>
                    <td class="exception-description">{{ $exception->description }}</td>
                    <td>{{ $exception->detected_at->format('d M Y, H:i') }}</td>
                    <td><span class="status {{ strtolower($exception->status) }}">{{ ucfirst(strtolower($exception->status)) }}</span></td>
                    @if(auth()->user()->isStaff())
                        <td>
                            <form method="POST" action="{{ route('exceptions.update', $exception) }}" class="mini-form">
                                @csrf
                                @method('PATCH')
                                <select name="status" aria-label="Update status for {{ $exception->shipment->shipment_number }}">
                                    @foreach(['OPEN', 'INVESTIGATING', 'RESOLVED'] as $status)
                                        <option value="{{ $status }}" @selected($exception->status === $status)>{{ ucfirst(strtolower($status)) }}</option>
                                    @endforeach
                                </select>
                                <button class="btn tiny primary" type="submit">Save</button>
                            </form>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ auth()->user()->isStaff() ? 7 : 6 }}" class="empty"><x-ship-illustration class="empty-ship" /><span>No exceptions match these filters.</span></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $exceptions->links() }}</div>
</section>
@endsection
