<?php

namespace App\Http\Requests;

use App\Models\TrackingEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates a new tracking event. */
class StoreTrackingEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageTracking', $this->route('shipment'));
    }

    public function rules(): array
    {
        $shipment = $this->route('shipment');

        return [
            'event_type' => ['required', Rule::in(TrackingEvent::MANUAL_TYPES)],
            'occurred_at' => ['required', 'date'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'shipment_leg_id' => [
                $shipment->transport_mode === 'MIXED' ? 'required' : 'nullable',
                'integer',
                Rule::exists('shipment_legs', 'id')->where('shipment_id', $shipment->id),
            ],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'description' => ['required', 'string', 'max:1000'],
            'estimated_arrival_at' => ['nullable', 'date'],
        ];
    }
}
