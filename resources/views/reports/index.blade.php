@extends('layouts.app')
@section('title', 'Reports')
@section('heading', 'Reports')
@section('content')
@php($statusTotal = $statusBreakdown->sum('total'))
<section class="panel">
    <div class="panel-head">
        <div><h2>Logistics Report</h2><p class="muted">Shipment performance for the selected period</p></div>
        <form method="GET" action="{{ route('reports') }}" class="period-filter">
            <label for="report-period">Date range</label>
            <select id="report-period" name="period" onchange="this.form.submit()">
                <option value="7" @selected($periodDays === 7)>Last 7 Days</option>
                <option value="30" @selected($periodDays === 30)>Last 30 Days</option>
                <option value="90" @selected($periodDays === 90)>Last 90 Days</option>
            </select>
        </form>
    </div>
</section>

<section class="stats-grid dashboard-stat-grid" aria-label="Report statistics">
    <article class="stat-card dashboard-stat-card blue"><small>Total Shipments</small><strong>{{ number_format($total) }}</strong></article>
    <article class="stat-card dashboard-stat-card green"><small>Delivered</small><strong>{{ number_format($delivered) }}</strong></article>
    <article class="stat-card dashboard-stat-card orange"><small>Delayed</small><strong>{{ number_format($delayed) }}</strong></article>
    <article class="stat-card dashboard-stat-card purple"><small>Open Exceptions</small><strong>{{ number_format($exceptions) }}</strong></article>
</section>

<div class="dashboard-lower-grid">
    <section class="panel">
        <div class="panel-head"><div><h3>Shipment by Status</h3><p class="muted">Distribution of shipments in this period</p></div></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Status</th><th>Shipments</th><th>Share</th></tr></thead>
                <tbody>
                @foreach($statusBreakdown as $status)
                    @php($share = $statusTotal ? round(($status['total'] / $statusTotal) * 100) : 0)
                    <tr><td><span class="status {{ strtolower(str_replace(' ', '_', $status['label'])) }}">{{ $status['label'] }}</span></td><td>{{ $status['total'] }}</td><td>{{ $share }}%</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
    <section class="panel">
        <div class="panel-head"><div><h3>Shipment by Carrier</h3><p class="muted">Assignment totals in this period</p></div></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Carrier</th><th>Shipments</th></tr></thead>
                <tbody>
                @forelse($byCarrier as $carrier => $count)
                    <tr><td>{{ $carrier }}</td><td>{{ $count }}</td></tr>
                @empty
                    <tr><td colspan="2" class="empty"><span>No carrier data for this period.</span></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<section class="panel">
    <div class="panel-head"><div><h3>Shipment Details</h3><p class="muted">All shipments included in this report</p></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Shipment</th><th>Carrier</th><th>Route</th><th>Status</th><th>ETA</th></tr></thead>
            <tbody>
            @forelse($shipments as $shipment)
                <tr>
                    <td><a class="text-link" href="{{ route('shipments.show', $shipment) }}">{{ $shipment->shipment_number }}</a></td>
                    <td>{{ $shipment->carrier->name }}</td>
                    <td>{{ $shipment->origin->city }} → {{ $shipment->destination->city }}</td>
                    <td><span class="status {{ strtolower($shipment->current_status) }}">{{ str_replace('_', ' ', $shipment->current_status) }}</span></td>
                    <td>{{ $shipment->expected_arrival->format('d M Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty"><x-ship-illustration class="empty-ship" /><span>No shipments found for this period.</span></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
