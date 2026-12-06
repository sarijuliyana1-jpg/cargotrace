<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentLeg;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Tracking events are history: they are only ever appended, never overwritten. */
class TrackingService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly EtaService $eta,
    ) {}

    /**
     * Append an event to a shipment's timeline.
     *
     * @param  bool  $strict  false is used by internal callers (status changes, exceptions) that create their own events.
     */
    public function addEvent(Shipment $shipment, array $data, User $actor, bool $strict = true): TrackingEvent
    {
        $occurredAt = Carbon::parse($data['occurred_at'] ?? now());

        if ($strict) {
            $this->assertCanAppend($shipment, $occurredAt);
        }

        return DB::transaction(function () use ($shipment, $data, $actor, $occurredAt) {
            $location = isset($data['location_id']) ? Location::find($data['location_id']) : null;
            $leg = $this->resolveLeg($shipment, $data['shipment_leg_id'] ?? null);

            $event = $shipment->events()->create([
                'shipment_leg_id' => $leg->id,
                'transport_mode' => $leg->transport_mode,
                'event_type' => $data['event_type'] ?? 'LOCATION_UPDATE',
                // Lifecycle status is only changed through ShipmentService::changeStatus().
                'status' => $data['status'] ?? $shipment->current_status,
                'occurred_at' => $occurredAt,
                'location_id' => $location?->id,
                'latitude' => $data['latitude'] ?? $location?->latitude,
                'longitude' => $data['longitude'] ?? $location?->longitude,
                'description' => $data['description'] ?? null,
                'is_exception' => (bool) ($data['is_exception'] ?? false),
                'created_by' => $actor->id,
            ]);

            $this->audit->record('TRACKING_EVENT_ADDED', 'TrackingEvent', $event->id, [
                'shipment_id' => $shipment->id,
                'event_type' => $event->event_type,
            ], $actor);

            if (!empty($data['estimated_arrival_at'])) {
                $this->eta->updateEta($shipment, Carbon::parse($data['estimated_arrival_at']), $actor);
            }

            return $event;
        });
    }

    /** Latest valid event time of a shipment (null when there is no event yet). */
    public function latestEventTime(Shipment $shipment): ?Carbon
    {
        $latest = $shipment->events()->reorder('occurred_at', 'desc')->value('occurred_at');
        return $latest ? Carbon::parse($latest) : null;
    }

    private function assertCanAppend(Shipment $shipment, Carbon $occurredAt): void
    {
        if ($shipment->isDelivered()) {
            throw ValidationException::withMessages([
                'shipment' => __('This shipment is already DELIVERED, so no further tracking events can be added.'),
            ]);
        }

        if ($occurredAt->greaterThan(now()->addMinutes(5))) {
            throw ValidationException::withMessages([
                'occurred_at' => __('The event time cannot be in the future.'),
            ]);
        }

        $latest = $this->latestEventTime($shipment);
        if ($latest && $occurredAt->lessThan($latest)) {
            throw ValidationException::withMessages([
                'occurred_at' => __('The event time must not be earlier than the latest recorded event (:time).', ['time' => $latest->format('d M Y H:i')]),
            ]);
        }
    }

    private function resolveLeg(Shipment $shipment, mixed $legId): ShipmentLeg
    {
        if ($shipment->transport_mode !== Shipment::MODE_MIXED) {
            $leg = $shipment->legs()->first();
        } else {
            if ($legId === null) {
                $legId = $shipment->events()->reorder('occurred_at', 'desc')->orderByDesc('id')->value('shipment_leg_id');
            }

            $leg = $legId !== null
                ? $shipment->legs()->whereKey($legId)->first()
                : $shipment->legs()->first();
        }

        if (!$leg) {
            throw ValidationException::withMessages([
                'shipment_leg_id' => __('A valid shipment leg is required to record this event.'),
            ]);
        }

        return $leg;
    }
}
