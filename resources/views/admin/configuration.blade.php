@extends('layouts.app')
@section('title', 'Configuration')
@section('heading', 'Global Logistics Configuration')
@section('content')
<section class="panel">
    <div class="panel-head"><div><h2>Group Scenario</h2><p class="muted">Scenario settings are configured through the environment.</p></div></div>
    <dl class="info-grid">
        <div><dt>Group</dt><dd>{{ config('cargotrace.scenario.group_name') }}</dd></div>
        <div><dt>Delay threshold</dt><dd>{{ config('cargotrace.scenario.delay_threshold_hours') }} hours</dd></div>
        <div><dt>Main route</dt><dd>{{ config('cargotrace.scenario.main_route') }}</dd></div>
        <div><dt>Main exception</dt><dd>{{ str_replace('_', ' ', config('cargotrace.scenario.main_exception')) }}</dd></div>
        <div><dt>KPI</dt><dd>{{ str_replace('_', ' ', config('cargotrace.scenario.kpi')) }}</dd></div>
    </dl>
</section>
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
            <label>City<input id="location-city" name="city" required maxlength="255"></label>
            <label>Country<input id="location-country" name="country" required maxlength="255"></label>
            <label>Latitude<input id="location-latitude" name="latitude" type="number" step="any" min="-90" max="90"></label>
            <label>Longitude<input id="location-longitude" name="longitude" type="number" step="any" min="-180" max="180"></label>
            <label class="span-2">Search location<input id="location-query" placeholder="City, country"></label>
            <div class="span-2"><button class="btn secondary" id="find-coordinates" type="button">Find coordinates</button><span id="geocode-status" class="muted" role="status"></span></div>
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
@push('scripts')
<script>
document.getElementById('find-coordinates').addEventListener('click', async () => {
    const status = document.getElementById('geocode-status');
    const query = document.getElementById('location-query').value.trim();
    if (!query) {
        status.textContent = 'Enter a city or place to search.';
        return;
    }
    status.textContent = 'Searching...';
    try {
        const url = new URL(@json(route('admin.geocode')), window.location.origin);
        url.searchParams.set('q', query);
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Coordinates could not be found.');
        document.getElementById('location-city').value = result.city;
        document.getElementById('location-country').value = result.country;
        document.getElementById('location-latitude').value = result.latitude;
        document.getElementById('location-longitude').value = result.longitude;
        status.textContent = 'Coordinates found.';
    } catch (error) {
        status.textContent = error.message || 'The geocoding service is temporarily unavailable.';
    }
});
</script>
@endpush
