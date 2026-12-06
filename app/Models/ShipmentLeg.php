<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One segment of a route; a multimodal shipment has several legs with different modes. */
class ShipmentLeg extends Model
{
    public const MODE_SEA = 'SEA';

    public const MODE_AIR = 'AIR';

    public const MODE_LAND = 'LAND';

    public const MODES = [self::MODE_SEA, self::MODE_AIR, self::MODE_LAND];

    protected $fillable = [
        'shipment_id', 'leg_number', 'origin_location_id', 'destination_location_id', 'transport_mode',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_location_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class);
    }
}
