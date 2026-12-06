@php
    $editing = isset($shipment);
    $items = old('items', $editing ? $shipment->items->map->only(['id', 'description', 'quantity', 'weight_kg'])->all() : []);
    $transportMode = old('transport_mode', $shipment->transport_mode ?? 'SEA');
    $legs = old('legs', $editing && $transportMode === 'MIXED'
        ? $shipment->legs->map(fn ($leg) => [
            'origin_location_id' => $leg->origin_location_id,
            'destination_location_id' => $leg->destination_location_id,
            'transport_mode' => $leg->transport_mode,
        ])->all()
        : []);
    $dt = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d\TH:i') : '';
@endphp
<div class="form-grid">
    @unless ($editing)
        <div class="field"><label>{{ __('Shipment number') }}</label><input name="shipment_number" value="{{ old('shipment_number') }}" placeholder="SHP-2026-0100" required></div>
        <div class="field"><label>{{ __('Customer') }}</label>
            <select name="customer_id" required>@foreach ($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id') == $c->id)>{{ $c->name }} · {{ $c->email }}</option>@endforeach</select>
        </div>
    @endunless
    <div class="field"><label>{{ __('Carrier') }}</label>
        <select name="carrier_id" required>@foreach ($carriers as $c)<option value="{{ $c->id }}" @selected(old('carrier_id', $shipment->carrier_id ?? '') == $c->id)>{{ $c->name }}</option>@endforeach</select>
    </div>
    <div class="field"><label>{{ __('Cargo type') }}</label><input name="cargo_type" value="{{ old('cargo_type', $shipment->cargo_type ?? '') }}" required></div>
    <div class="field"><label>{{ __('Origin') }}</label>
        <select name="origin_location_id" required>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('origin_location_id', $shipment->origin_location_id ?? '') == $l->id)>{{ $l->name }} · {{ $l->city }}, {{ $l->country }}</option>@endforeach</select>
    </div>
    <div class="field"><label>{{ __('Destination') }}</label>
        <select name="destination_location_id" required>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('destination_location_id', $shipment->destination_location_id ?? '') == $l->id)>{{ $l->name }} · {{ $l->city }}, {{ $l->country }}</option>@endforeach</select>
    </div>
    <div class="field"><label>{{ __('Transport mode') }}</label>
        <select name="transport_mode" data-transport-mode required>
            @foreach (['SEA' => 'Sea freight', 'AIR' => 'Air freight', 'LAND' => 'Land freight', 'MIXED' => 'Multimodal (mixed)'] as $mode => $label)<option value="{{ $mode }}" @selected($transportMode === $mode)>{{ __($label) }}</option>@endforeach
        </select>
        <span class="hint">{{ __('Sea, air or land applies to the whole route. Multimodal lets you choose the mode for each leg.') }}</span>
    </div>
    <div class="field"><label>{{ __('Weight (kg)') }}</label><input type="number" step="0.01" min="0.01" name="weight_kg" value="{{ old('weight_kg', $shipment->weight_kg ?? '') }}" required></div>
    <div class="field"><label>{{ __('Volume (m³)') }}</label><input type="number" step="0.01" min="0" name="volume_cbm" value="{{ old('volume_cbm', $shipment->volume_cbm ?? '') }}"></div>
    <div class="field"><label>{{ __('Declared cargo value') }}</label><input type="number" step="0.01" min="0" name="declared_value" value="{{ old('declared_value', $shipment->declared_value ?? '') }}" placeholder="0"></div>
    <div class="field"><label>{{ __('Currency') }}</label>
        <select name="currency">
            @foreach (config('cargotrace.currencies') as $code)<option value="{{ $code }}" @selected(old('currency', $shipment->currency ?? config('cargotrace.default_currency')) === $code)>{{ $code }}</option>@endforeach
        </select>
        <span class="hint">{{ __('Informational only; CargoTrace does not process payments or convert currencies.') }}</span>
    </div>
    <div class="field"><label>{{ __('Expected departure') }}</label><input type="datetime-local" name="expected_departure_at" value="{{ old('expected_departure_at', $dt($shipment->expected_departure_at ?? null)) }}" required></div>
    <div class="field"><label>{{ __('Expected arrival') }}</label><input type="datetime-local" name="expected_arrival_at" value="{{ old('expected_arrival_at', $dt($shipment->expected_arrival_at ?? null)) }}" required></div>
    @if ($editing)
        <div class="field full"><label>{{ __('Latest ETA (estimated arrival)') }}</label>
            <input type="datetime-local" name="estimated_arrival_at" value="{{ old('estimated_arrival_at', $dt($shipment->estimated_arrival_at)) }}">
            <span class="hint">{{ __('If this is later than the expected arrival, the shipment is marked as delayed.') }}</span>
        </div>
    @endif
    <div class="field full"><label>{{ __('Description') }}</label><textarea name="description">{{ old('description', $shipment->description ?? '') }}</textarea></div>
</div>

<div class="field full" data-leg-editor>
    <label>{{ __('Multimodal route legs') }}</label>
    <div class="leg-list" data-legs-list>
        @foreach ($legs as $i => $leg)
            <div class="leg-row" data-leg-row>
                <strong>{{ __('Leg') }} {{ $i + 1 }}</strong>
                <select name="legs[{{ $i }}][origin_location_id]" data-leg-origin aria-label="{{ __('Leg') }} {{ $i + 1 }}">
                    <option value="">{{ __('From location') }}</option>
                    @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(($leg['origin_location_id'] ?? '') == $l->id)>{{ $l->name }} · {{ $l->city }}</option>@endforeach
                </select>
                <select name="legs[{{ $i }}][destination_location_id]" data-leg-destination aria-label="{{ __('Leg') }} {{ $i + 1 }}">
                    <option value="">{{ __('To location') }}</option>
                    @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(($leg['destination_location_id'] ?? '') == $l->id)>{{ $l->name }} · {{ $l->city }}</option>@endforeach
                </select>
                <select name="legs[{{ $i }}][transport_mode]" aria-label="{{ __('Leg') }} {{ $i + 1 }}">
                    @foreach (['SEA' => 'Sea', 'AIR' => 'Air', 'LAND' => 'Land'] as $mode => $label)<option value="{{ $mode }}" @selected(($leg['transport_mode'] ?? 'SEA') === $mode)>{{ __($label) }}</option>@endforeach
                </select>
                <button type="button" class="text-action" data-remove-leg>{{ __('Remove') }}</button>
            </div>
        @endforeach
    </div>
    <template data-leg-template>
        <div class="leg-row" data-leg-row>
            <strong>{{ __('Leg') }}</strong>
            <select name="legs[__INDEX__][origin_location_id]" data-leg-origin aria-label="{{ __('Leg origin') }}">
                <option value="">{{ __('From location') }}</option>
                @foreach ($locations as $l)<option value="{{ $l->id }}">{{ $l->name }} · {{ $l->city }}</option>@endforeach
            </select>
            <select name="legs[__INDEX__][destination_location_id]" data-leg-destination aria-label="{{ __('Leg destination') }}">
                <option value="">{{ __('To location') }}</option>
                @foreach ($locations as $l)<option value="{{ $l->id }}">{{ $l->name }} · {{ $l->city }}</option>@endforeach
            </select>
            <select name="legs[__INDEX__][transport_mode]" aria-label="{{ __('Leg mode') }}">
                <option value="SEA">{{ __('Sea') }}</option><option value="AIR">{{ __('Air') }}</option><option value="LAND">{{ __('Land') }}</option>
            </select>
            <button type="button" class="text-action" data-remove-leg>{{ __('Remove') }}</button>
        </div>
    </template>
    <div><button type="button" class="btn secondary small" data-add-leg>{{ __('Add leg') }}</button></div>
    <span class="hint">{{ __('A multimodal route must connect the origin to the destination and combine at least two different modes.') }}</span>
</div>

<div class="field" data-items>
    <label>{{ __('Cargo items (optional)') }}</label>
    <div data-items-list>
        @foreach ($items as $i => $item)
            <div class="item-row">
                <input type="hidden" name="items[{{ $i }}][id]" value="{{ $item['id'] ?? '' }}">
                <input name="items[{{ $i }}][description]" value="{{ $item['description'] ?? '' }}" placeholder="{{ __('Description') }}">
                <input type="number" min="1" name="items[{{ $i }}][quantity]" value="{{ $item['quantity'] ?? '' }}" placeholder="{{ __('Qty') }}">
                <input type="number" step="0.01" min="0" name="items[{{ $i }}][weight_kg]" value="{{ $item['weight_kg'] ?? '' }}" placeholder="kg">
                <button type="button" class="text-action" data-remove-item>{{ __('Remove') }}</button>
            </div>
        @endforeach
    </div>
    <template>
        <div class="item-row">
            <input name="items[__INDEX__][description]" placeholder="{{ __('Description') }}">
            <input type="number" min="1" name="items[__INDEX__][quantity]" placeholder="{{ __('Qty') }}">
            <input type="number" step="0.01" min="0" name="items[__INDEX__][weight_kg]" placeholder="kg">
            <button type="button" class="text-action" data-remove-item>{{ __('Remove') }}</button>
        </div>
    </template>
    <div><button type="button" class="btn secondary small" data-add-item>＋ {{ __('Add item') }}</button></div>
</div>
