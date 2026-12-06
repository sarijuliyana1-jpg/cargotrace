<?php

namespace Tests\Support;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;

/** Small helpers to build the data every test needs. */
trait CreatesCargoData
{
    protected function makeUser(string $role = User::ROLE_CUSTOMER, array $attrs = []): User
    {
        $user = User::factory()->make($attrs);
        $user->role = $role;
        $user->save();

        return $user;
    }

    protected function admin(): User { return $this->makeUser(User::ROLE_ADMIN); }
    protected function operator(): User { return $this->makeUser(User::ROLE_OPERATOR); }
    protected function customer(): User { return $this->makeUser(User::ROLE_CUSTOMER); }

    protected function carrier(array $attrs = []): Carrier
    {
        return Carrier::create($attrs + ['name' => 'FastShip', 'code' => 'FS' . random_int(100, 99999), 'is_active' => true]);
    }

    protected function location(string $name = 'Port A', array $attrs = []): Location
    {
        return Location::create($attrs + [
            'name' => $name, 'city' => $name . ' City', 'country' => 'Testland', 'type' => 'PORT',
            'latitude' => 1.2644, 'longitude' => 103.82,
        ]);
    }

    protected function shipment(?User $customer = null, array $attrs = []): Shipment
    {
        $customer ??= $this->customer();

        $shipment = Shipment::forceCreate($attrs + [
            'shipment_number' => 'SHP-' . random_int(1000, 999999),
            'customer_id' => $customer->id,
            'carrier_id' => $this->carrier()->id,
            'origin_location_id' => $this->location('Origin ' . random_int(1, 99999))->id,
            'destination_location_id' => $this->location('Dest ' . random_int(1, 99999))->id,
            'cargo_type' => 'General cargo',
            'weight_kg' => 100,
            'volume_cbm' => 2,
            'expected_departure_at' => now()->subDays(2),
            'expected_arrival_at' => now()->addDays(10),
            'current_status' => Shipment::STATUS_CREATED,
            'transport_mode' => Shipment::MODE_SEA,
        ]);

        $shipment->legs()->create([
            'leg_number' => 1,
            'origin_location_id' => $shipment->origin_location_id,
            'destination_location_id' => $shipment->destination_location_id,
            'transport_mode' => $shipment->transport_mode === Shipment::MODE_AIR ? Shipment::MODE_AIR : Shipment::MODE_SEA,
        ]);

        return $shipment;
    }

    /** A valid payload for creating a shipment through the web form or the API. */
    protected function shipmentPayload(User $customer, array $overrides = []): array
    {
        return $overrides + [
            'shipment_number' => 'SHP-NEW-' . random_int(1000, 99999),
            'customer_id' => $customer->id,
            'carrier_id' => $this->carrier()->id,
            'origin_location_id' => $this->location('From ' . random_int(1, 99999))->id,
            'destination_location_id' => $this->location('To ' . random_int(1, 99999))->id,
            'cargo_type' => 'Electronics',
            'weight_kg' => 250.5,
            'volume_cbm' => 3.2,
            'expected_departure_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'expected_arrival_at' => now()->addDays(12)->format('Y-m-d H:i:s'),
        ];
    }
}
