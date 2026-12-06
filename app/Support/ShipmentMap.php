<?php

namespace App\Support;

use App\Models\Shipment;
use Illuminate\Support\Collection;

/** Builds the coordinates that the Leaflet maps draw (single shipment and the dashboard overview). */
class ShipmentMap
{
    /** Points for the Leaflet map: origin, every tracking point that has coordinates, destination. */
    public static function points(Shipment $shipment): array
    {
        $points = [];

        if ($shipment->origin->hasCoordinates()) {
            $points[] = [
                'kind' => 'origin', 'name' => $shipment->origin->name,
                'lat' => (float) $shipment->origin->latitude, 'lng' => (float) $shipment->origin->longitude,
                'location_type' => $shipment->origin->type,
                'status' => 'Origin', 'time' => $shipment->expected_departure_at->format('d M Y H:i') . ' (expected departure)',
                'location' => $shipment->origin->city . ', ' . $shipment->origin->country,
            ];
        }

        foreach ($shipment->events as $event) {
            $lat = $event->latitude ?? $event->location?->latitude;
            $lng = $event->longitude ?? $event->location?->longitude;
            if ($lat === null || $lng === null) continue;

            $points[] = [
                'kind' => $event->is_exception ? 'exception' : 'tracking',
                'name' => $event->location?->name ?? 'Tracking point',
                'lat' => (float) $lat, 'lng' => (float) $lng,
                'location_type' => $event->location?->type,
                'status' => $event->is_exception ? 'EXCEPTION' : $event->status,
                'time' => $event->occurred_at->format('d M Y H:i'),
                'location' => $event->location ? $event->location->city . ', ' . $event->location->country : 'Coordinates only',
            ];
        }

        if ($shipment->destination->hasCoordinates()) {
            $points[] = [
                'kind' => 'destination', 'name' => $shipment->destination->name,
                'lat' => (float) $shipment->destination->latitude, 'lng' => (float) $shipment->destination->longitude,
                'location_type' => $shipment->destination->type,
                'status' => 'Destination', 'time' => $shipment->expected_arrival_at->format('d M Y H:i') . ' (expected arrival)',
                'location' => $shipment->destination->city . ', ' . $shipment->destination->country,
            ];
        }

        return $points;
    }

    /**
     * Data for the dashboard map: one entry per shipment with its route legs, current position and links.
     * Shipments without coordinates on both ends are skipped because they cannot be drawn.
     */
    public static function overview(Collection $shipments): array
    {
        return $shipments->map(function (Shipment $s) {
            $place = fn ($l) => ['name' => $l->name, 'city' => $l->city, 'lat' => (float) $l->latitude, 'lng' => (float) $l->longitude];

            if (! $s->origin->hasCoordinates() || ! $s->destination->hasCoordinates()) {
                return null;
            }

            $legs = $s->legs->filter(fn ($l) => $l->origin->hasCoordinates() && $l->destination->hasCoordinates())
                ->map(fn ($l) => [
                    'from' => [(float) $l->origin->latitude, (float) $l->origin->longitude],
                    'to' => [(float) $l->destination->latitude, (float) $l->destination->longitude],
                    'mode' => $l->transport_mode,
                ])->values()->all();

            if (! $legs) {
                $legs = [[
                    'from' => [(float) $s->origin->latitude, (float) $s->origin->longitude],
                    'to' => [(float) $s->destination->latitude, (float) $s->destination->longitude],
                    'mode' => $s->transport_mode === Shipment::MODE_MIXED ? 'SEA' : $s->transport_mode,
                ]];
            }

            $last = $s->events->first(fn ($e) => ($e->latitude ?? $e->location?->latitude) !== null);

            return [
                'id' => $s->id,
                'number' => $s->shipment_number,
                'status' => $s->current_status,
                'mode' => $s->transport_mode,
                'delayed' => $s->estimated_arrival_at && $s->estimated_arrival_at->gt($s->expected_arrival_at),
                'eta' => $s->estimated_arrival_at?->translatedFormat('d M Y H:i'),
                'track_url' => route('tracking.index', ['q' => $s->shipment_number]),
                'details_url' => route('shipments.show', $s),
                'origin' => $place($s->origin),
                'destination' => $place($s->destination),
                'legs' => $legs,
                'position' => $last ? [(float) ($last->latitude ?? $last->location->latitude), (float) ($last->longitude ?? $last->location->longitude)] : null,
            ];
        })->filter()->values()->all();
    }
}
