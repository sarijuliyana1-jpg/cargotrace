<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

/** The main record: one shipment with its status, schedule, value and relations. */
class Shipment extends Model
{
    public const MODE_SEA = 'SEA';
    public const MODE_AIR = 'AIR';
    public const MODE_LAND = 'LAND';
    public const MODE_MIXED = 'MIXED';
    public const TRANSPORT_MODES = [self::MODE_SEA, self::MODE_AIR, self::MODE_LAND, self::MODE_MIXED];

    public const STATUS_CREATED = 'CREATED';
    public const STATUS_BOOKED = 'BOOKED';
    public const STATUS_PICKED_UP = 'PICKED_UP';
    public const STATUS_IN_TRANSIT = 'IN_TRANSIT';
    public const STATUS_DELIVERED = 'DELIVERED';

    public const STATUSES = [
        self::STATUS_CREATED, self::STATUS_BOOKED, self::STATUS_PICKED_UP,
        self::STATUS_IN_TRANSIT, self::STATUS_DELIVERED,
    ];

    protected $fillable = [
        'shipment_number', 'customer_id', 'carrier_id', 'origin_location_id', 'destination_location_id',
        'cargo_type', 'description', 'weight_kg', 'volume_cbm', 'declared_value', 'currency', 'expected_departure_at',
        'expected_arrival_at', 'estimated_arrival_at', 'current_status', 'created_by', 'transport_mode',
    ];

    protected function casts(): array
    {
        return [
            'expected_departure_at' => 'datetime',
            'expected_arrival_at' => 'datetime',
            'estimated_arrival_at' => 'datetime',
            'weight_kg' => 'decimal:2',
            'volume_cbm' => 'decimal:2',
            'declared_value' => 'decimal:2',
        ];
    }

    // ---------- Relationships ----------
    public function customer(): BelongsTo { return $this->belongsTo(User::class, 'customer_id'); }
    public function carrier(): BelongsTo { return $this->belongsTo(Carrier::class); }
    public function origin(): BelongsTo { return $this->belongsTo(Location::class, 'origin_location_id'); }
    public function destination(): BelongsTo { return $this->belongsTo(Location::class, 'destination_location_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function events(): HasMany { return $this->hasMany(TrackingEvent::class)->orderBy('occurred_at')->orderBy('id'); }
    public function exceptions(): HasMany { return $this->hasMany(ShipmentException::class)->latest('detected_at'); }
    public function items(): HasMany { return $this->hasMany(ShipmentItem::class); }
    public function legs(): HasMany { return $this->hasMany(ShipmentLeg::class)->orderBy('leg_number'); }
    public function latestEvent(): HasOne { return $this->hasOne(TrackingEvent::class)->latestOfMany(['occurred_at', 'id']); }

    // ---------- Scopes ----------
    /** Customers only see their own shipments; staff see everything. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isCustomer() ? $query->where('shipments.customer_id', $user->id) : $query;
    }

    /** ETA is later than the expected arrival (the brief's basic "delayed" rule). */
    public function scopeLate(Builder $query): Builder
    {
        return $query->whereNotNull('shipments.estimated_arrival_at')
            ->whereColumn('shipments.estimated_arrival_at', '>', 'shipments.expected_arrival_at');
    }

    /** Late by MORE than the configured threshold (hours). */
    public function scopeLateBeyond(Builder $query, int $hours): Builder
    {
        $minutes = DB::connection()->getDriverName() === 'sqlite'
            ? '(julianday(shipments.estimated_arrival_at) - julianday(shipments.expected_arrival_at)) * 1440'
            : 'TIMESTAMPDIFF(MINUTE, shipments.expected_arrival_at, shipments.estimated_arrival_at)';

        return $query->whereNotNull('shipments.estimated_arrival_at')
            ->whereRaw("$minutes > ?", [$hours * 60]);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('shipments.current_status', '!=', self::STATUS_DELIVERED);
    }

    // ---------- Helpers ----------
    public function isDelivered(): bool { return $this->current_status === self::STATUS_DELIVERED; }

    /** Declared cargo value with its currency, formatted for the current language ("—" when not stated). */
    public function formattedValue(): string
    {
        return \App\Support\Money::format($this->declared_value, $this->currency);
    }

    /** Current location = location of the newest valid tracking event. */
    public function currentLocation(): ?Location
    {
        $event = $this->events()->whereNotNull('location_id')->reorder('occurred_at', 'desc')->orderByDesc('id')->first();
        return $event?->location;
    }
}
