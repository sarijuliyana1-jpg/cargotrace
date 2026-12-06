<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrackingEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_id' => $this->shipment_id,
            'event_type' => $this->event_type,
            'transport_mode' => $this->transport_mode,
            'shipment_leg_id' => $this->shipment_leg_id,
            'shipment_leg' => $this->whenLoaded('shipmentLeg', fn () => $this->shipmentLeg ? [
                'id' => $this->shipmentLeg->id,
                'leg_number' => $this->shipmentLeg->leg_number,
                'transport_mode' => $this->shipmentLeg->transport_mode,
            ] : null),
            'status' => $this->status,
            'is_exception' => $this->is_exception,
            'occurred_at' => $this->occurred_at?->toIso8601String(),
            'location' => new LocationResource($this->whenLoaded('location')),
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'description' => $this->description,
            'created_by' => $this->created_by,
        ];
    }
}
