<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Validator;

trait ValidatesShipmentLegs
{
    protected function validateMixedLegChain(
        Validator $validator,
        mixed $legs,
        mixed $originId,
        mixed $destinationId,
    ): void {
        if (! is_array($legs) || $legs === []) {
            return;
        }

        $modes = [];
        foreach ($legs as $index => $leg) {
            if (! is_array($leg)) {
                return;
            }

            if (isset($leg['transport_mode'])) {
                $modes[] = $leg['transport_mode'];
            }

            if (isset($leg['origin_location_id'], $leg['destination_location_id'])
                && (int) $leg['origin_location_id'] === (int) $leg['destination_location_id']) {
                $validator->errors()->add("legs.{$index}.destination_location_id", __('A leg must have different origin and destination locations.'));
            }

            if ($index > 0) {
                $previous = $legs[$index - 1];
                if (is_array($previous)
                    && isset($previous['destination_location_id'], $leg['origin_location_id'])
                    && (int) $previous['destination_location_id'] !== (int) $leg['origin_location_id']) {
                    $validator->errors()->add("legs.{$index}.origin_location_id", __('Each leg must start where the previous leg ends.'));
                }
            }
        }

        $first = reset($legs);
        $last = end($legs);
        if (is_array($first) && isset($first['origin_location_id']) && $originId !== null
            && (int) $first['origin_location_id'] !== (int) $originId) {
            $validator->errors()->add('legs.0.origin_location_id', __('The first leg must start at the shipment origin.'));
        }
        if (is_array($last) && isset($last['destination_location_id']) && $destinationId !== null
            && (int) $last['destination_location_id'] !== (int) $destinationId) {
            $validator->errors()->add('legs.'.(count($legs) - 1).'.destination_location_id', __('The last leg must end at the shipment destination.'));
        }
        if (count(array_unique($modes)) < 2) {
            $validator->errors()->add('legs', __('A multimodal shipment must combine at least two different modes (SEA, AIR, LAND).'));
        }
    }
}
