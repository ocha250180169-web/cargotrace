@extends('layouts.app')
@section('title', 'Configuration')
@section('heading', 'Global Logistics Configuration')
@section('content')
<div class="admin-grid">
    <section class="panel" id="carriers">
        <h3>Add Carrier</h3>
        <form method="POST" action="{{ route('admin.carriers.store') }}" class="form-grid admin-form">@csrf
            <label>Name<input name="name" required maxlength="255"></label>
            <label>Code<input name="code" required maxlength="50"></label>
            <label class="span-2">Contact email<input name="contact_email" type="email"></label>
            <div class="span-2"><button class="btn primary">Add Carrier</button></div>
        </form>
        <div class="table-wrap"><table><thead><tr><th>Carrier</th><th>Code</th><th>Contact</th></tr></thead><tbody>
            @forelse($carriers as $carrier)
                <tr><td>{{ $carrier->name }}</td><td>{{ $carrier->code }}</td><td>{{ $carrier->contact_email ?? '—' }}</td></tr>
            @empty
                <tr><td colspan="3" class="empty"><x-ship-illustration class="empty-ship" /><span>No carriers configured yet.</span></td></tr>
            @endforelse
        </tbody></table></div>
    </section>
    <section class="panel" id="locations">
        <h3>Add Location</h3>
        <form method="POST" action="{{ route('admin.locations.store') }}" class="form-grid admin-form">@csrf
            <label>Name<input name="name" required maxlength="255"></label>
            <label>City<input name="city" required maxlength="255"></label>
            <label>Country<input name="country" required maxlength="255"></label>
            <label>Latitude<input name="latitude" type="number" step="any" min="-90" max="90"></label>
            <label>Longitude<input name="longitude" type="number" step="any" min="-180" max="180"></label>
            <div class="span-2"><button class="btn primary">Add Location</button></div>
        </form>
        <div class="table-wrap"><table><thead><tr><th>Location</th><th>Country</th><th>Coordinates</th></tr></thead><tbody>
            @forelse($locations as $location)
                <tr><td>{{ $location->name }} · {{ $location->city }}</td><td>{{ $location->country }}</td><td>{{ $location->latitude ?? '—' }}, {{ $location->longitude ?? '—' }}</td></tr>
            @empty
                <tr><td colspan="3" class="empty"><x-ship-illustration class="empty-ship" /><span>No locations configured yet.</span></td></tr>
            @endforelse
        </tbody></table></div>
    </section>
</div>
@endsection
