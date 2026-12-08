@extends('layouts.app')
@section('title', 'Carriers')
@section('heading', 'Carriers')
@section('content')
<section class="panel">
    <div class="panel-head"><div><h2>Add Carrier</h2><p class="muted">Create a carrier available to shipment workflows.</p></div></div>
    <form method="POST" action="{{ route('admin.carriers.store') }}" class="form-grid admin-form">
        @csrf
        <label>Name<input name="name" value="{{ old('name') }}" required maxlength="255"></label>
        <label>Code<input name="code" value="{{ old('code') }}" required maxlength="50"></label>
        <label class="span-2">Contact email<input name="contact_email" value="{{ old('contact_email') }}" type="email"></label>
        <div class="span-2"><button class="btn primary" type="submit">Add Carrier</button></div>
    </form>
</section>
<section class="panel">
    <div class="panel-head"><div><h2>Carrier Directory</h2><p class="muted">{{ $carriers->count() }} configured carrier(s)</p></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Carrier</th><th>Code</th><th>Contact</th></tr></thead>
            <tbody>
            @forelse($carriers as $carrier)
                <tr><td>{{ $carrier->name }}</td><td>{{ $carrier->code }}</td><td>{{ $carrier->contact_email ?? '—' }}</td></tr>
            @empty
                <tr><td colspan="3" class="empty"><x-ship-illustration class="empty-ship" /><span>No carriers configured yet.</span></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
