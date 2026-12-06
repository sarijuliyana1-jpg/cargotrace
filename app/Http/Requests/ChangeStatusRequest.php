<?php

namespace App\Http\Requests;

use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates a shipment status change. */
class ChangeStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageTracking', $this->route('shipment'));
    }

    public function rules(): array
    {
        $shipment = $this->route('shipment');

        return [
            'status' => ['required', Rule::in(Shipment::STATUSES)],
            'occurred_at' => ['nullable', 'date'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'shipment_leg_id' => [
                $shipment->transport_mode === Shipment::MODE_MIXED ? 'required' : 'nullable',
                'integer',
                Rule::exists('shipment_legs', 'id')->where('shipment_id', $shipment->id),
            ],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
