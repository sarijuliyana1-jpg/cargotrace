<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesShipmentLegs;
use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\ShipmentLeg;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** PUT = full update (web form). PATCH = partial update: only the sent fields are validated and changed. */
class UpdateShipmentRequest extends FormRequest
{
    use ValidatesShipmentLegs;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('shipment'));
    }

    public function rules(): array
    {
        $rules = [
            'carrier_id' => [
                'required',
                Rule::exists('carriers', 'id'),
                function ($attribute, $value, $fail) {
                    $shipment = $this->route('shipment');
                    if ($shipment && (int) $value === (int) $shipment->carrier_id) {
                        return;
                    }

                    if (! Carrier::whereKey($value)->where('is_active', true)->exists()) {
                        $fail(__('The selected carrier is inactive.'));
                    }
                },
            ],
            'origin_location_id' => ['required', 'exists:locations,id'],
            'destination_location_id' => ['required', 'exists:locations,id'],
            'transport_mode' => ['sometimes', Rule::in(Shipment::TRANSPORT_MODES)],
            'legs' => ['sometimes', 'required_if:transport_mode,MIXED', 'array', 'min:2', 'max:20'],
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
            'expected_arrival_at' => ['required', 'date'],
            'estimated_arrival_at' => ['nullable', 'date'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.description' => ['nullable', 'required_with:items.*.quantity,items.*.weight_kg', 'string', 'max:200'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ];

        if ($this->isMethod('PATCH')) {
            foreach ($rules as $field => $rule) {
                $rules[$field] = array_merge(['sometimes'], array_values(array_filter($rule, fn ($item) => $item !== 'required')));
            }
        }

        return $rules;
    }

    public function validated($key = null, $default = null): mixed
    {
        $data = parent::validated($key, $default);

        // PUT is a full update from the web form: omitting all item rows means clearing existing items.
        if ($key === null && $this->isMethod('PUT') && ! array_key_exists('items', $data)) {
            $data['items'] = [];
        }

        return $data;
    }

    /** Cross-field rules are checked against the merged (existing + submitted) values. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $shipment = $this->route('shipment');
            $origin = $this->input('origin_location_id', $shipment->origin_location_id);
            $destination = $this->input('destination_location_id', $shipment->destination_location_id);
            $departure = $this->input('expected_departure_at', $shipment->expected_departure_at);
            $arrival = $this->input('expected_arrival_at', $shipment->expected_arrival_at);

            if ((int) $origin === (int) $destination) {
                $validator->errors()->add('destination_location_id', __('The destination must be different from the origin.'));
            }
            if ($departure && $arrival && strtotime((string) $arrival) <= strtotime((string) $departure)) {
                $validator->errors()->add('expected_arrival_at', __('The expected arrival must be after the expected departure.'));
            }

            $mode = $this->input('transport_mode', $shipment->transport_mode);
            if ($mode === Shipment::MODE_MIXED) {
                $legs = $this->input('legs');
                if ($legs === null && $shipment->transport_mode === Shipment::MODE_MIXED) {
                    $legs = $shipment->legs()->get()->map(fn (ShipmentLeg $leg) => [
                        'origin_location_id' => $leg->origin_location_id,
                        'destination_location_id' => $leg->destination_location_id,
                        'transport_mode' => $leg->transport_mode,
                    ])->all();
                }

                $this->validateMixedLegChain($validator, $legs, $origin, $destination);
            }
        }];
    }
}
