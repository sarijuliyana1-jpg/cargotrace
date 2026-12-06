<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentLeg;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Core shipment rules: search/filter, create, update, delete and the validated status flow CREATED -> ... -> DELIVERED. */
class ShipmentService
{
    /** Valid lifecycle: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED (terminal). */
    public const TRANSITIONS = [
        Shipment::STATUS_CREATED => [Shipment::STATUS_BOOKED],
        Shipment::STATUS_BOOKED => [Shipment::STATUS_PICKED_UP],
        Shipment::STATUS_PICKED_UP => [Shipment::STATUS_IN_TRANSIT],
        Shipment::STATUS_IN_TRANSIT => [Shipment::STATUS_DELIVERED],
        Shipment::STATUS_DELIVERED => [],
    ];

    private const SORTABLE = ['shipment_number', 'expected_departure_at', 'expected_arrival_at', 'current_status', 'created_at'];

    public function __construct(
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
        private readonly TrackingService $tracking,
        private readonly EtaService $eta,
        private readonly SettingService $settings,
    ) {}

    public function allowedTransitions(string $status): array
    {
        return self::TRANSITIONS[$status] ?? [];
    }

    /** Server-side search / filter / sort used by both the web UI and the REST API. */
    public function search(User $user, array $f): Builder
    {
        $q = Shipment::query()->visibleTo($user)->with([
            'customer', 'carrier', 'origin', 'destination', 'legs.origin', 'legs.destination',
        ]);

        if (!empty($f['search'])) {
            $term = '%' . $f['search'] . '%';
            $q->where(fn ($w) => $w->where('shipment_number', 'like', $term)
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term)));
        }
        if (!empty($f['status'])) $q->where('current_status', $f['status']);
        if (!empty($f['carrier_id'])) $q->where('carrier_id', $f['carrier_id']);
        if (!empty($f['transport_mode'])) $q->where('transport_mode', $f['transport_mode']);
        if (!empty($f['origin_location_id'])) $q->where('origin_location_id', $f['origin_location_id']);
        if (!empty($f['destination_location_id'])) $q->where('destination_location_id', $f['destination_location_id']);
        if (!empty($f['from'])) $q->whereDate('expected_arrival_at', '>=', $f['from']);
        if (!empty($f['to'])) $q->whereDate('expected_arrival_at', '<=', $f['to']);

        match ($f['delay'] ?? null) {
            'late' => $q->late(),
            'over_threshold' => $q->lateBeyond($this->settings->delayThresholdHours()),
            'on_time' => $q->where(fn ($w) => $w->whereNull('estimated_arrival_at')
                ->orWhereColumn('estimated_arrival_at', '<=', 'expected_arrival_at')),
            default => null,
        };

        $sort = in_array($f['sort'] ?? null, self::SORTABLE, true) ? $f['sort'] : 'created_at';
        $dir = ($f['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return $q->orderBy($sort, $dir)->orderByDesc('id');
    }

    public function create(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            $items = $data['items'] ?? [];
            $mode = $data['transport_mode'] ?? Shipment::MODE_SEA;
            $legs = $data['legs'] ?? null;
            unset($data['items'], $data['legs']);
            $data['transport_mode'] = $mode;

            $shipment = Shipment::create($data + ['current_status' => Shipment::STATUS_CREATED, 'created_by' => $actor->id]);
            $this->syncLegs($shipment, $mode, $legs);
            $this->syncItems($shipment, $items);

            $origin = Location::find($shipment->origin_location_id);
            $this->tracking->addEvent($shipment, [
                'event_type' => 'STATUS_UPDATE',
                'status' => Shipment::STATUS_CREATED,
                'occurred_at' => now(),
                'location_id' => $origin?->id,
                'description' => __('Shipment created.'),
            ], $actor, strict: false);

            $this->audit->record('SHIPMENT_CREATED', 'Shipment', $shipment->id, ['shipment_number' => $shipment->shipment_number], $actor);
            $this->notifications->forShipment($shipment, "New shipment {$shipment->shipment_number}", 'A new shipment has been registered for you.', $actor);

            return $shipment;
        });
    }

    public function update(Shipment $shipment, array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $items = $data['items'] ?? null;
            $mode = $data['transport_mode'] ?? $shipment->transport_mode;
            $legs = $data['legs'] ?? null;
            $syncLegs = array_key_exists('transport_mode', $data)
                || array_key_exists('legs', $data)
                || array_key_exists('origin_location_id', $data)
                || array_key_exists('destination_location_id', $data);
            $hasEta = array_key_exists('estimated_arrival_at', $data);
            $eta = $hasEta && $data['estimated_arrival_at'] ? Carbon::parse($data['estimated_arrival_at']) : null;
            unset($data['items'], $data['legs'], $data['estimated_arrival_at']);

            $shipment->fill($data);
            $changes = $shipment->getDirty();
            $shipment->save();

            if ($syncLegs) {
                if ($mode === Shipment::MODE_MIXED && $legs === null) {
                    $legs = $shipment->legs()->get()->map(fn (ShipmentLeg $leg) => [
                        'origin_location_id' => $leg->origin_location_id,
                        'destination_location_id' => $leg->destination_location_id,
                        'transport_mode' => $leg->transport_mode,
                    ])->all();
                }
                $this->syncLegs($shipment, $mode, $legs);
            }

            if ($items !== null) $this->syncItems($shipment, $items);

            if ($changes) {
                $this->audit->record('SHIPMENT_UPDATED', 'Shipment', $shipment->id, array_keys($changes), $actor);
            }

            if ($hasEta && optional($shipment->estimated_arrival_at)->toDateTimeString() !== $eta?->toDateTimeString()) {
                $this->eta->updateEta($shipment, $eta, $actor);
            }

            return $shipment->fresh();
        });
    }

    public function delete(Shipment $shipment, User $actor): void
    {
        $this->audit->record('SHIPMENT_DELETED', 'Shipment', $shipment->id, ['shipment_number' => $shipment->shipment_number], $actor);
        $shipment->delete();
    }

    /**
     * Move a shipment to its next status. The transition is validated here in the backend,
     * so a crafted request can never skip a stage or reopen a DELIVERED shipment.
     */
    public function changeStatus(Shipment $shipment, string $next, User $actor, array $meta = []): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $next, $actor, $meta) {
            $shipment = Shipment::whereKey($shipment->getKey())->lockForUpdate()->firstOrFail();

            if (!in_array($next, Shipment::STATUSES, true)) {
                throw ValidationException::withMessages(['status' => __('Unknown status :status.', ['status' => $next])]);
            }
            if ($shipment->isDelivered()) {
                throw ValidationException::withMessages(['status' => __('DELIVERED is a terminal status and cannot be changed.')]);
            }

            $allowed = $this->allowedTransitions($shipment->current_status);
            if (!in_array($next, $allowed, true)) {
                throw ValidationException::withMessages([
                    'status' => __('Invalid transition :from -> :to. Allowed next status: :allowed.', ['from' => $shipment->current_status, 'to' => $next, 'allowed' => implode(', ', $allowed)]),
                ]);
            }

            $occurredAt = Carbon::parse($meta['occurred_at'] ?? now());
            if ($occurredAt->greaterThan(now()->addMinutes(5))) {
                throw ValidationException::withMessages([
                    'occurred_at' => __('The event time cannot be in the future.'),
                ]);
            }

            $latest = $this->tracking->latestEventTime($shipment);
            if ($latest && $occurredAt->lessThan($latest)) {
                throw ValidationException::withMessages([
                    'occurred_at' => __('The event time must not be earlier than the latest recorded event (:time).', ['time' => $latest->format('d M Y H:i')]),
                ]);
            }

            $previous = $shipment->current_status;
            $shipment->update(['current_status' => $next]);

            // Delivery closes the shipment: the actual arrival time replaces the estimate (used for on-time KPI).
            if ($next === Shipment::STATUS_DELIVERED) {
                $shipment->update(['estimated_arrival_at' => $occurredAt]);
            }

            $locationId = $meta['location_id']
                ?? ($next === Shipment::STATUS_DELIVERED ? $shipment->destination_location_id : null);

            $event = $this->tracking->addEvent($shipment, [
                'event_type' => 'STATUS_UPDATE',
                'status' => $next,
                'occurred_at' => $occurredAt,
                'location_id' => $locationId,
                'shipment_leg_id' => $meta['shipment_leg_id'] ?? null,
                'latitude' => $meta['latitude'] ?? null,
                'longitude' => $meta['longitude'] ?? null,
                'description' => $meta['description'] ?? "Shipment status changed from {$previous} to {$next}.",
            ], $actor, strict: false);

            $this->audit->record('STATUS_CHANGED', 'Shipment', $shipment->id, ['from' => $previous, 'to' => $next], $actor);
            $this->notifications->forShipment($shipment, "Shipment {$shipment->shipment_number}: {$next}", "Status changed from {$previous} to {$next}.", $actor);

            return $event;
        });
    }

    private function syncItems(Shipment $shipment, array $items): void
    {
        DB::transaction(function () use ($shipment, $items) {
            $keptIds = [];

            foreach ($items as $item) {
                if (blank($item['description'] ?? null)) {
                    continue;
                }

                $attributes = [
                    'description' => $item['description'],
                    'quantity' => $item['quantity'] ?? 1,
                    'weight_kg' => $item['weight_kg'] ?? null,
                ];

                $existing = !empty($item['id'])
                    ? $shipment->items()->whereKey($item['id'])->first()
                    : null;

                if ($existing) {
                    $existing->update($attributes);
                    $keptIds[] = $existing->id;
                } else {
                    $keptIds[] = $shipment->items()->create($attributes)->id;
                }
            }

            $query = $shipment->items();
            if ($keptIds !== []) {
                $query->whereNotIn('id', $keptIds);
            }
            $query->delete();
        });
    }

    private function syncLegs(Shipment $shipment, string $mode, ?array $legs): void
    {
        if (!in_array($mode, Shipment::TRANSPORT_MODES, true)) {
            throw ValidationException::withMessages(['transport_mode' => __('The transport mode must be SEA, AIR, LAND, or MIXED.')]);
        }

        if ($mode !== Shipment::MODE_MIXED) {
            $legs = [[
                'origin_location_id' => $shipment->origin_location_id,
                'destination_location_id' => $shipment->destination_location_id,
                'transport_mode' => $mode,
            ]];
        } else {
            $this->assertValidMixedLegs($shipment, $legs ?? []);
        }

        $keptIds = [];
        foreach ($legs ?? [] as $index => $leg) {
            $record = $shipment->legs()->updateOrCreate(
                ['leg_number' => $index + 1],
                [
                    'origin_location_id' => $leg['origin_location_id'],
                    'destination_location_id' => $leg['destination_location_id'],
                    'transport_mode' => $leg['transport_mode'],
                ],
            );
            $keptIds[] = $record->id;
        }

        $query = $shipment->legs();
        if ($keptIds !== []) {
            $query->whereNotIn('id', $keptIds);
        }
        $query->delete();
    }

    private function assertValidMixedLegs(Shipment $shipment, array $legs): void
    {
        if (count($legs) < 2) {
            throw ValidationException::withMessages(['legs' => __('A mixed shipment requires at least two legs.')]);
        }

        $legs = array_values($legs);
        $modes = [];
        foreach ($legs as $index => $leg) {
            if (!isset($leg['origin_location_id'], $leg['destination_location_id'])) {
                throw ValidationException::withMessages(["legs.{$index}" => __('Each leg requires an origin and destination.')]);
            }
            if (!in_array($leg['transport_mode'] ?? null, ShipmentLeg::MODES, true)) {
                throw ValidationException::withMessages(["legs.{$index}.transport_mode" => __('The leg mode must be SEA, AIR, or LAND.')]);
            }
            if ((int) $leg['origin_location_id'] === (int) $leg['destination_location_id']) {
                throw ValidationException::withMessages(["legs.{$index}.destination_location_id" => __('A leg must have different origin and destination locations.')]);
            }
            $modes[] = $leg['transport_mode'];

            if ($index > 0 && (int) $legs[$index - 1]['destination_location_id'] !== (int) $leg['origin_location_id']) {
                throw ValidationException::withMessages(["legs.{$index}.origin_location_id" => __('Each leg must start where the previous leg ends.')]);
            }
        }

        if ((int) $legs[0]['origin_location_id'] !== (int) $shipment->origin_location_id
            || (int) $legs[count($legs) - 1]['destination_location_id'] !== (int) $shipment->destination_location_id) {
            throw ValidationException::withMessages(['legs' => __('The leg route must connect the shipment origin to its destination.')]);
        }

        if (count(array_unique($modes)) < 2) {
            throw ValidationException::withMessages(['legs' => __('A multimodal shipment must combine at least two different modes (SEA, AIR, LAND).')]);
        }
    }
}
