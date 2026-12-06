<?php

namespace App\Http\Resources;

use App\Services\EtaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $eta = app(EtaService::class)->assess($this->resource);

        return [
            'id' => $this->id,
            'shipment_number' => $this->shipment_number,
            'status' => $this->current_status,
            'transport_mode' => $this->transport_mode,
            'customer' => $this->whenLoaded('customer', fn () => ['id' => $this->customer->id, 'name' => $this->customer->name]),
            'carrier' => new CarrierResource($this->whenLoaded('carrier')),
            'origin' => new LocationResource($this->whenLoaded('origin')),
            'destination' => new LocationResource($this->whenLoaded('destination')),
            'cargo_type' => $this->cargo_type,
            'description' => $this->description,
            'weight_kg' => (float) $this->weight_kg,
            'volume_cbm' => $this->volume_cbm !== null ? (float) $this->volume_cbm : null,
            'declared_value' => $this->declared_value !== null ? (float) $this->declared_value : null,
            'currency' => $this->currency,
            'expected_departure_at' => $this->expected_departure_at?->toIso8601String(),
            'expected_arrival_at' => $this->expected_arrival_at?->toIso8601String(),
            'estimated_arrival_at' => $this->estimated_arrival_at?->toIso8601String(),
            'delay' => [
                'is_delayed' => $eta['is_delayed'],
                'delay_hours' => $eta['delay_hours'],
                'delay_minutes' => $eta['delay_minutes'],
                'delay_label' => $eta['delay_label'],
                'severity' => $eta['severity'],
                'threshold_hours' => $eta['threshold_hours'],
                'exceeds_threshold' => $eta['exceeds_threshold'],
                'reason' => $eta['reason'],
            ],
            'items' => $this->whenLoaded('items', fn () => $this->items->map->only(['id', 'description', 'quantity', 'weight_kg'])),
            'legs' => $this->whenLoaded('legs', fn () => $this->legs->map(fn ($leg) => [
                'id' => $leg->id,
                'leg_number' => $leg->leg_number,
                'transport_mode' => $leg->transport_mode,
                'origin' => new LocationResource($leg->origin),
                'destination' => new LocationResource($leg->destination),
            ])),
            'tracking_events' => TrackingEventResource::collection($this->whenLoaded('events')),
            'exceptions' => ExceptionResource::collection($this->whenLoaded('exceptions')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
