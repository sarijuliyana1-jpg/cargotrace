<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One entry of the shipment timeline (never edited, only added). */
class TrackingEvent extends Model
{
    public const TYPES = [
        'STATUS_UPDATE', 'LOCATION_UPDATE', 'DEPARTURE', 'ARRIVAL', 'CUSTOMS_CLEARANCE', 'TRANSSHIPMENT', 'NOTE', 'EXCEPTION',
    ];

    /** Event types an operator may add by hand. STATUS_UPDATE and EXCEPTION are created by their own business services. */
    public const MANUAL_TYPES = ['LOCATION_UPDATE', 'DEPARTURE', 'ARRIVAL', 'CUSTOMS_CLEARANCE', 'TRANSSHIPMENT', 'NOTE'];

    protected $fillable = [
        'shipment_id', 'shipment_leg_id', 'transport_mode', 'event_type', 'status', 'occurred_at', 'location_id',
        'latitude', 'longitude', 'description', 'created_by', 'is_exception',
    ];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'latitude' => 'decimal:7', 'longitude' => 'decimal:7', 'is_exception' => 'boolean'];
    }

    public function shipment(): BelongsTo { return $this->belongsTo(Shipment::class); }
    public function location(): BelongsTo { return $this->belongsTo(Location::class); }
    public function shipmentLeg(): BelongsTo { return $this->belongsTo(ShipmentLeg::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
