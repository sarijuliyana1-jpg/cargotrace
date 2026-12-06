<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A place: port, airport, warehouse, border or customs point. */
class Location extends Model
{
    public const TYPES = ['PORT', 'AIRPORT', 'WAREHOUSE', 'BORDER', 'CUSTOMS', 'OTHER'];

    protected $fillable = ['name', 'city', 'country', 'address', 'latitude', 'longitude', 'type'];

    protected function casts(): array
    {
        return ['latitude' => 'decimal:7', 'longitude' => 'decimal:7'];
    }

    public function originShipments(): HasMany { return $this->hasMany(Shipment::class, 'origin_location_id'); }
    public function destinationShipments(): HasMany { return $this->hasMany(Shipment::class, 'destination_location_id'); }
    public function trackingEvents(): HasMany { return $this->hasMany(TrackingEvent::class); }
    public function hasCoordinates(): bool { return $this->latitude !== null && $this->longitude !== null; }
}
