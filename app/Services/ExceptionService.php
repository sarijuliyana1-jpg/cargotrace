<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Opens exceptions and moves them OPEN -> INVESTIGATING -> RESOLVED (RESOLVED is final). */
class ExceptionService
{
    /** OPEN <-> INVESTIGATING, and either can become RESOLVED (terminal). */
    public const TRANSITIONS = [
        'OPEN' => ['INVESTIGATING', 'RESOLVED'],
        'INVESTIGATING' => ['OPEN', 'RESOLVED'],
        'RESOLVED' => [],
    ];

    public function __construct(
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
        private readonly TrackingService $tracking,
    ) {}

    public function open(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        if ($shipment->isDelivered()) {
            throw ValidationException::withMessages([
                'shipment' => __('This shipment is already DELIVERED, so no new exceptions can be reported.'),
            ]);
        }

        return DB::transaction(function () use ($shipment, $data, $actor) {
            $exception = $shipment->exceptions()->create([
                'type' => $data['type'],
                'severity' => $data['severity'],
                'description' => $data['description'],
                'status' => 'OPEN',
                'detected_at' => now(),
                'created_by' => $actor->id,
            ]);

            $this->timelineEvent($shipment, $exception, 'Exception reported: ' . str_replace('_', ' ', $exception->type) . " ({$exception->severity}). {$exception->description}", $actor);

            $this->audit->record('EXCEPTION_CREATED', 'ShipmentException', $exception->id, [
                'shipment_id' => $shipment->id, 'type' => $exception->type, 'severity' => $exception->severity,
            ], $actor);

            $this->notifications->forShipment(
                $shipment,
                "Exception on {$shipment->shipment_number}: " . str_replace('_', ' ', $exception->type),
                "Severity {$exception->severity}. {$exception->description}",
                $actor,
            );

            return $exception;
        });
    }

    public function changeStatus(ShipmentException $exception, string $next, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($exception, $next, $actor) {
            $allowed = self::TRANSITIONS[$exception->status] ?? [];

            if (!in_array($next, $allowed, true)) {
                throw ValidationException::withMessages([
                    'status' => $exception->isResolved()
                        ? __('A RESOLVED exception cannot be reopened.')
                        : __('Invalid transition :from -> :to.', ['from' => $exception->status, 'to' => $next]),
                ]);
            }

            $previous = $exception->status;
            $exception->update([
                'status' => $next,
                'resolved_at' => $next === 'RESOLVED' ? now() : null,
            ]);

            $shipment = $exception->shipment;

            if ($next === 'RESOLVED') {
                $this->timelineEvent($shipment, $exception, 'Exception resolved: ' . str_replace('_', ' ', $exception->type) . '.', $actor);
            }

            $this->audit->record('EXCEPTION_UPDATED', 'ShipmentException', $exception->id, ['from' => $previous, 'to' => $next], $actor);
            $this->notifications->forShipment(
                $shipment,
                "Exception update on {$shipment->shipment_number}",
                str_replace('_', ' ', $exception->type) . " is now {$next}.",
                $actor,
            );

            return $exception->fresh();
        });
    }

    /** Exception events appear on the timeline, flagged so the UI can tell them apart from normal events. */
    private function timelineEvent(Shipment $shipment, ShipmentException $exception, string $text, User $actor): void
    {
        $latest = $this->tracking->latestEventTime($shipment);
        $when = $latest && $latest->greaterThan(now()) ? $latest : now();

        $this->tracking->addEvent($shipment, [
            'event_type' => 'EXCEPTION',
            'status' => $shipment->current_status,
            'occurred_at' => $when,
            'location_id' => $shipment->currentLocation()?->id,
            'description' => $text,
            'is_exception' => true,
        ], $actor, strict: false);
    }
}
