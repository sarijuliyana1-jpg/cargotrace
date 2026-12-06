<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One cargo line inside a shipment. */
class ShipmentItem extends Model
{
    protected $fillable = ['shipment_id', 'description', 'quantity', 'weight_kg'];
    protected function casts(): array { return ['quantity' => 'integer', 'weight_kg' => 'decimal:2']; }
    public function shipment() { return $this->belongsTo(Shipment::class); }
}
