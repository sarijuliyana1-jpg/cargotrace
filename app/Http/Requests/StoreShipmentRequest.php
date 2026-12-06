<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesShipmentLegs;
use App\Models\Shipment;
use App\Models\ShipmentLeg;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Validates a new shipment (fields, route legs, value and currency). */
class StoreShipmentRequest extends FormRequest
{
    use ValidatesShipmentLegs;

    public function authorize(): bool
    {
        return $this->user()->can('create', Shipment::class);
    }

    public function rules(): array
    {
        return [
            'shipment_number' => ['required', 'string', 'max:60', 'unique:shipments,shipment_number'],
            'customer_id' => ['required', Rule::exists('users', 'id')->where('role', User::ROLE_CUSTOMER)],
            'carrier_id' => ['required', Rule::exists('carriers', 'id')->where('is_active', true)],
            'origin_location_id' => ['required', 'exists:locations,id'],
            'destination_location_id' => ['required', 'exists:locations,id', 'different:origin_location_id'],
            'transport_mode' => ['sometimes', Rule::in(Shipment::TRANSPORT_MODES)],
            'legs' => ['required_if:transport_mode,MIXED', 'array', 'min:2', 'max:20'],
            'legs.*.origin_location_id' => ['required', 'exists:locations,id'],
            'legs.*.destination_location_id' => ['required', 'exists:locations,id'],
            'legs.*.transport_mode' => ['required', Rule::in(ShipmentLeg::MODES)],
            'cargo_type' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'weight_kg' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'volume_cbm' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'declared_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'currency' => ['nullable', 'string', Rule::in(config('cargotrace.currencies'))],
            'expected_departure_at' => ['required', 'date'],
            'expected_arrival_at' => ['required', 'date', 'after:expected_departure_at'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.description' => ['nullable', 'required_with:items.*.quantity,items.*.weight_kg', 'string', 'max:200'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($this->input('transport_mode', Shipment::MODE_SEA) !== Shipment::MODE_MIXED) {
                return;
            }

            $this->validateMixedLegChain(
                $validator,
                $this->input('legs'),
                $this->input('origin_location_id'),
                $this->input('destination_location_id'),
            );
        }];
    }
}
