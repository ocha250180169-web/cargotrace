@extends('layouts.app')@section('title','Create Shipment')@section('heading','Create Shipment')
@section('content')
<form class="panel form-panel" method="POST" action="{{ route('shipments.store') }}">@csrf
<div class="panel-head"><div><h3>Shipment Information</h3><p class="muted">Enter cargo details and the international route.</p></div></div>
<div class="form-grid">
<label>Customer<select name="customer_id" required><option value="">Select customer</option>@foreach($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id')==$c->id)>{{ $c->name }}</option>@endforeach</select></label>
<label>Carrier<select name="carrier_id" required><option value="">Select carrier</option>@foreach($carriers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label>
<label>Origin<select name="origin_id" required><option value="">Select origin</option>@foreach($locations as $l)<option value="{{ $l->id }}">{{ $l->name }} — {{ $l->city }}, {{ $l->country }}</option>@endforeach</select></label>
<label>Destination<select name="destination_id" required><option value="">Select destination</option>@foreach($locations as $l)<option value="{{ $l->id }}">{{ $l->name }} — {{ $l->city }}, {{ $l->country }}</option>@endforeach</select></label>
<label>Cargo Type<input name="cargo_type" value="{{ old('cargo_type') }}" placeholder="e.g. Industrial machinery" required></label>
<label>Weight (kg)<input type="number" step="0.01" min="0.1" name="weight_kg" value="{{ old('weight_kg') }}" required></label>
<label>Volume (m³)<input type="number" step="0.001" min="0" name="volume_m3" value="{{ old('volume_m3') }}"></label>
<label>Expected Departure<input type="datetime-local" name="expected_departure" required></label>
<label>Expected Arrival<input type="datetime-local" name="expected_arrival" required></label>
</div><div class="form-actions"><a class="btn secondary" href="{{ route('shipments.index') }}">Cancel</a><button class="btn primary">Save Shipment</button></div></form>
@endsection
