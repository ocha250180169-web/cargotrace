@php
    $itemRows = old('items', $editing
        ? $shipment->items->map(fn ($item) => ['description' => $item->description, 'quantity' => $item->quantity, 'weight_kg' => $item->weight_kg])->all()
        : []);
    if (count($itemRows) === 0) {
        $itemRows = [['description' => '', 'quantity' => '', 'weight_kg' => '']];
    }
@endphp
<form class="panel form-panel" method="POST" action="{{ $editing ? route('shipments.update', $shipment) : route('shipments.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="panel-head"><div><h3>Shipment Information</h3><p class="muted">Enter cargo details and the international route.</p></div></div>
    <div class="form-grid">
        @unless($editing)
            <label>Customer<select name="customer_id" required><option value="">Select customer</option>@foreach($customers as $customer)<option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }}</option>@endforeach</select></label>
        @endunless
        <label>Carrier<select name="carrier_id" required><option value="">Select carrier</option>@foreach($carriers as $carrier)<option value="{{ $carrier->id }}" @selected(old('carrier_id', $shipment->carrier_id ?? '') == $carrier->id)>{{ $carrier->name }}</option>@endforeach</select></label>
        <label>Origin<select name="origin_id" required><option value="">Select origin</option>@foreach($locations as $location)<option value="{{ $location->id }}" @selected(old('origin_id', $shipment->origin_id ?? '') == $location->id)>{{ $location->name }} — {{ $location->city }}, {{ $location->country }}</option>@endforeach</select></label>
        <label>Destination<select name="destination_id" required><option value="">Select destination</option>@foreach($locations as $location)<option value="{{ $location->id }}" @selected(old('destination_id', $shipment->destination_id ?? '') == $location->id)>{{ $location->name }} — {{ $location->city }}, {{ $location->country }}</option>@endforeach</select></label>
        <label>Cargo Type<input name="cargo_type" value="{{ old('cargo_type', $shipment->cargo_type ?? '') }}" placeholder="e.g. Industrial machinery" required maxlength="100"></label>
        <label>Weight (kg)<input type="number" step="0.01" min="0.1" name="weight_kg" value="{{ old('weight_kg', $shipment->weight_kg ?? '') }}" required></label>
        <label>Volume (m³)<input type="number" step="0.001" min="0" name="volume_m3" value="{{ old('volume_m3', $shipment->volume_m3 ?? '') }}"></label>
        <label>Expected Departure<input type="datetime-local" name="expected_departure" value="{{ old('expected_departure', isset($shipment) ? $shipment->expected_departure->format('Y-m-d\TH:i') : '') }}" required></label>
        <label>Expected Arrival<input type="datetime-local" name="expected_arrival" value="{{ old('expected_arrival', isset($shipment) ? $shipment->expected_arrival->format('Y-m-d\TH:i') : '') }}" required></label>
    </div>
    <div class="panel-head"><div><h3>Shipment Items</h3><p class="muted">Add cargo items with quantity and individual weight.</p></div></div>
    <div id="shipment-items">
        @foreach($itemRows as $index => $item)
            <div class="form-grid shipment-item-row">
                <label>Description<input name="items[{{ $index }}][description]" value="{{ $item['description'] ?? '' }}" maxlength="255"></label>
                <label>Quantity<input type="number" min="1" name="items[{{ $index }}][quantity]" value="{{ $item['quantity'] ?? '' }}"></label>
                <label>Weight (kg)<input type="number" min="0.01" step="0.01" name="items[{{ $index }}][weight_kg]" value="{{ $item['weight_kg'] ?? '' }}"></label>
                <button class="btn secondary remove-item" type="button">Remove item</button>
            </div>
        @endforeach
    </div>
    <button class="btn secondary" id="add-shipment-item" type="button">Add item</button>
    <template id="shipment-item-template">
        <div class="form-grid shipment-item-row">
            <label>Description<input data-field="description" maxlength="255"></label>
            <label>Quantity<input data-field="quantity" type="number" min="1"></label>
            <label>Weight (kg)<input data-field="weight_kg" type="number" min="0.01" step="0.01"></label>
            <button class="btn secondary remove-item" type="button">Remove item</button>
        </div>
    </template>
    <div class="form-actions"><a class="btn secondary" href="{{ $editing ? route('shipments.show', $shipment) : route('shipments.index') }}">Cancel</a><button class="btn primary" type="submit">{{ $editing ? 'Save Changes' : 'Save Shipment' }}</button></div>
</form>
@push('scripts')
<script>
const itemContainer = document.getElementById('shipment-items');
let itemIndex = {{ count($itemRows) }};
document.getElementById('add-shipment-item').addEventListener('click', () => {
    const row = document.getElementById('shipment-item-template').content.firstElementChild.cloneNode(true);
    row.querySelectorAll('[data-field]').forEach(input => {
        input.name = `items[${itemIndex}][${input.dataset.field}]`;
    });
    itemContainer.append(row);
    itemIndex++;
});
itemContainer.addEventListener('click', event => {
    if (event.target.closest('.remove-item')) event.target.closest('.shipment-item-row').remove();
});
</script>
@endpush
