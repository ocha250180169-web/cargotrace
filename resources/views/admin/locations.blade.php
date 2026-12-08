@extends('layouts.app')
@section('title', 'Locations')
@section('heading', 'Locations')
@section('content')
<section class="panel">
    <div class="panel-head"><div><h2>Add Location</h2><p class="muted">Create an origin or destination location.</p></div></div>
    <form method="POST" action="{{ route('admin.locations.store') }}" class="form-grid admin-form">
        @csrf
        <label>Name<input name="name" value="{{ old('name') }}" required maxlength="255"></label>
        <label>City<input id="location-city" name="city" value="{{ old('city') }}" required maxlength="255"></label>
        <label>Country<input id="location-country" name="country" value="{{ old('country') }}" required maxlength="255"></label>
        <label>Latitude<input id="location-latitude" name="latitude" value="{{ old('latitude') }}" type="number" step="any" min="-90" max="90"></label>
        <label>Longitude<input id="location-longitude" name="longitude" value="{{ old('longitude') }}" type="number" step="any" min="-180" max="180"></label>
        <label class="span-2">Search location<input id="location-query" placeholder="City, country"></label>
        <div class="span-2"><button class="btn secondary" id="find-coordinates" type="button">Find coordinates</button><span id="geocode-status" class="muted" role="status"></span></div>
        <div class="span-2"><button class="btn primary" type="submit">Add Location</button></div>
    </form>
</section>
<section class="panel">
    <div class="panel-head"><div><h2>Location Directory</h2><p class="muted">{{ $locations->count() }} configured location(s)</p></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Location</th><th>Country</th><th>Coordinates</th></tr></thead>
            <tbody>
            @forelse($locations as $location)
                <tr><td>{{ $location->name }} · {{ $location->city }}</td><td>{{ $location->country }}</td><td>{{ $location->latitude ?? '—' }}, {{ $location->longitude ?? '—' }}</td></tr>
            @empty
                <tr><td colspan="3" class="empty"><x-ship-illustration class="empty-ship" /><span>No locations configured yet.</span></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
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
