<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentLeg;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Synthetic but consistent demo data for the "Group A" scenario (Southeast Asia -> Europe).
 * The seeder is idempotent: running it twice does not create duplicates.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(SettingService::class)->set('delay_threshold_hours', config('cargotrace.delay_threshold_hours'));

        // ---------- Users (demo password: "password") ----------
        $this->user('Admin CargoTrace', 'admin@gmail.com', User::ROLE_ADMIN, 'admin123');
        $operator = $this->user('Operator Logistik', 'operator@gmail.com', User::ROLE_OPERATOR, 'operator123');
        $customers = [
            $this->user('PT Maju Jaya', 'customer@gmail.com', User::ROLE_CUSTOMER, '123456'),
            $this->user('CV Sinar Dunia', 'customer2@gmail.com', User::ROLE_CUSTOMER, '234567'),
        ];

        // ---------- Carriers ----------
        $carriers = [];
        foreach ([
            'fastship' => ['FSH', 'FastShip', 'ops@fastship.test'],
            'oceanlink' => ['OCL', 'OceanLink', 'ops@oceanlink.test'],
            'asiacargo' => ['ACL', 'AsiaCargo Lines', 'ops@asiacargo.test'],
        ] as $key => [$code, $name, $email]) {
            $carriers[$key] = Carrier::firstOrCreate(['code' => $code], ['name' => $name, 'contact_email' => $email, 'is_active' => true]);
        }

        // ---------- Locations (Southeast Asia -> Europe corridor) ----------
        $places = [];
        foreach ([
            'jakarta' => ['Tanjung Priok Port', 'Jakarta', 'Indonesia', -6.1046, 106.8800],
            'singapore' => ['Port of Singapore', 'Singapore', 'Singapore', 1.2644, 103.8222],
            'klang' => ['Port Klang', 'Klang', 'Malaysia', 3.0000, 101.3900],
            'colombo' => ['Port of Colombo', 'Colombo', 'Sri Lanka', 6.9497, 79.8428],
            'portsaid' => ['Port Said East', 'Port Said', 'Egypt', 31.2653, 32.3019],
            'rotterdam' => ['Port of Rotterdam', 'Rotterdam', 'Netherlands', 51.9496, 4.1427],
            'hamburg' => ['Port of Hamburg', 'Hamburg', 'Germany', 53.5461, 9.9661],
        ] as $key => [$name, $city, $country, $lat, $lng]) {
            $places[$key] = Location::firstOrCreate(['name' => $name], [
                'city' => $city, 'country' => $country, 'latitude' => $lat, 'longitude' => $lng, 'type' => 'PORT',
            ]);
        }

        // ---------- Shipments ----------
        // delay = hours the ETA is later than expected (negative = early). transit = [place, hours after departure].
        $plans = [
            ['status' => 'DELIVERED', 'carrier' => 'fastship', 'from' => 'jakarta', 'to' => 'rotterdam', 'cargo' => 'Electronics', 'kg' => 1200, 'cbm' => 18.5, 'item' => ['Laptop cartons', 300], 'ago' => 620, 'days' => 10, 'delay' => -3, 'transit' => [['singapore', 30], ['colombo', 110], ['portsaid', 190]]],
            ['status' => 'DELIVERED', 'carrier' => 'oceanlink', 'from' => 'singapore', 'to' => 'hamburg', 'cargo' => 'Textiles', 'kg' => 3400, 'cbm' => 42.0, 'item' => ['Cotton fabric rolls', 150], 'ago' => 760, 'days' => 12, 'delay' => 30, 'transit' => [['colombo', 90], ['portsaid', 200]],
                'exception' => ['PORT_CONGESTION', 'MEDIUM', 'RESOLVED', 'Long queue at the transshipment port.']],
            ['status' => 'DELIVERED', 'carrier' => 'asiacargo', 'from' => 'jakarta', 'to' => 'rotterdam', 'cargo' => 'Furniture', 'kg' => 5200, 'cbm' => 60.0, 'item' => ['Teak chairs', 400], 'ago' => 680, 'days' => 11, 'delay' => 5, 'transit' => [['singapore', 28], ['colombo', 100]]],
            ['status' => 'IN_TRANSIT', 'carrier' => 'asiacargo', 'from' => 'jakarta', 'to' => 'hamburg', 'cargo' => 'Machinery', 'kg' => 6000, 'cbm' => 55.0, 'item' => ['Packing machines', 12], 'ago' => 150, 'days' => 12, 'delay' => 0, 'transit' => [['singapore', 30], ['colombo', 90]]],
            ['status' => 'IN_TRANSIT', 'carrier' => 'fastship', 'from' => 'singapore', 'to' => 'rotterdam', 'cargo' => 'Auto parts', 'kg' => 2800, 'cbm' => 30.0, 'item' => ['Brake assemblies', 500], 'ago' => 220, 'days' => 14, 'delay' => 10, 'transit' => [['klang', 12], ['colombo', 80]],
                'exception' => ['WEATHER_DELAY', 'MEDIUM', 'OPEN', 'Storm on the shipping lane slowed the vessel.']],
            ['status' => 'IN_TRANSIT', 'carrier' => 'oceanlink', 'from' => 'jakarta', 'to' => 'rotterdam', 'cargo' => 'Food packaging', 'kg' => 1800, 'cbm' => 25.0, 'item' => ['Plastic containers', 900], 'ago' => 260, 'days' => 13, 'delay' => 30, 'transit' => [['singapore', 20], ['colombo', 100], ['portsaid', 190]],
                'exception' => ['CUSTOMS_HOLD', 'HIGH', 'INVESTIGATING', 'Customs is verifying the import documents at Port Said.']],
            ['status' => 'IN_TRANSIT', 'carrier' => 'fastship', 'from' => 'jakarta', 'to' => 'hamburg', 'cargo' => 'Garments', 'kg' => 900, 'cbm' => 14.0, 'item' => ['Shirt cartons', 250], 'ago' => 180, 'days' => 12, 'delay' => 4, 'transit' => [['singapore', 24], ['klang', 48]]],
            ['status' => 'PICKED_UP', 'carrier' => 'asiacargo', 'from' => 'singapore', 'to' => 'hamburg', 'cargo' => 'Medical supplies', 'kg' => 650, 'cbm' => 9.0, 'item' => ['Sterile kits', 80], 'ago' => 60, 'days' => 15, 'delay' => 0, 'transit' => []],
            ['status' => 'BOOKED', 'carrier' => 'fastship', 'from' => 'jakarta', 'to' => 'rotterdam', 'cargo' => 'Coffee beans', 'kg' => 2100, 'cbm' => 20.0, 'item' => ['Coffee sacks', 350], 'ago' => 24, 'days' => 11, 'delay' => 0, 'transit' => []],
            ['status' => 'CREATED', 'carrier' => 'oceanlink', 'from' => 'singapore', 'to' => 'rotterdam', 'cargo' => 'Resin (non-hazardous)', 'kg' => 2200, 'cbm' => 28.0, 'item' => ['Resin drums', 80], 'ago' => 6, 'days' => 14, 'delay' => 0, 'transit' => []],
        ];

        $steps = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];

        foreach ($plans as $i => $plan) {
            $number = sprintf('SHP-2026-%04d', $i + 1);
            if (Shipment::where('shipment_number', $number)->exists()) {
                continue;
            }

            $created = now()->subHours($plan['ago'])->startOfMinute();
            $departure = $created->copy()->addHours(48);
            $expected = $departure->copy()->addDays($plan['days']);
            $eta = $expected->copy()->addHours($plan['delay']); // for DELIVERED this is the actual arrival time
            $customer = $customers[$i % 2];

            $shipment = Shipment::forceCreate([
                'shipment_number' => $number,
                'customer_id' => $customer->id,
                'carrier_id' => $carriers[$plan['carrier']]->id,
                'origin_location_id' => $places[$plan['from']]->id,
                'destination_location_id' => $places[$plan['to']]->id,
                'transport_mode' => Shipment::MODE_SEA,
                'cargo_type' => $plan['cargo'],
                'description' => "Demo shipment {$plan['from']} to {$plan['to']}.",
                'weight_kg' => $plan['kg'],
                ...$this->declaredValue($plan['kg'], $i),
                'volume_cbm' => $plan['cbm'],
                'expected_departure_at' => $departure,
                'expected_arrival_at' => $expected,
                'estimated_arrival_at' => $eta,
                'current_status' => $plan['status'],
                'created_by' => $operator->id,
            ]);

            $leg = $shipment->legs()->create([
                'leg_number' => 1,
                'origin_location_id' => $places[$plan['from']]->id,
                'destination_location_id' => $places[$plan['to']]->id,
                'transport_mode' => Shipment::MODE_SEA,
            ]);
            $shipment->items()->create(['description' => $plan['item'][0], 'quantity' => $plan['item'][1], 'weight_kg' => $plan['kg']]);

            // Status events (history is append-only).
            $times = [
                'CREATED' => $created, 'BOOKED' => $created->copy()->addHours(12), 'PICKED_UP' => $departure,
                'IN_TRANSIT' => $departure->copy()->addHours(6), 'DELIVERED' => $eta,
            ];
            $notes = [
                'CREATED' => 'Shipment created.', 'BOOKED' => 'Vessel slot booked.', 'PICKED_UP' => 'Cargo picked up at the origin.',
                'IN_TRANSIT' => 'Cargo departed and is in transit.', 'DELIVERED' => 'Cargo delivered at the destination.',
            ];
            $placeFor = ['CREATED' => $plan['from'], 'BOOKED' => $plan['from'], 'PICKED_UP' => $plan['from'], 'IN_TRANSIT' => $plan['from'], 'DELIVERED' => $plan['to']];

            $events = [];
            foreach ($steps as $step) {
                $events[] = [$times[$step], 'STATUS_UPDATE', $step, $placeFor[$step], $notes[$step], false];
                if ($step === $plan['status']) break;
            }

            // Intermediate transit points that already happened.
            if (in_array($plan['status'], ['IN_TRANSIT', 'DELIVERED'], true)) {
                foreach ($plan['transit'] as [$key, $hours]) {
                    $at = $departure->copy()->addHours($hours);
                    if ($at->lessThan(now()) && ($plan['status'] !== 'DELIVERED' || $at->lessThan($eta))) {
                        $events[] = [$at, 'LOCATION_UPDATE', $plan['status'], $key, 'Vessel passed ' . $places[$key]->name . '.', false];
                    }
                }
            }

            // Exception shown on the timeline.
            if (isset($plan['exception'])) {
                [$type, $severity, $status, $note] = $plan['exception'];
                $detected = $departure->copy()->addDays(3)->lessThan(now()) ? $departure->copy()->addDays(3) : now()->subHours(2);
                $resolved = $status === 'RESOLVED' ? $detected->copy()->addHours(20) : null;

                $shipment->exceptions()->forceCreate([
                    'type' => $type, 'severity' => $severity, 'status' => $status, 'description' => $note,
                    'detected_at' => $detected, 'resolved_at' => $resolved, 'created_by' => $operator->id,
                ]);
                $events[] = [$detected->copy()->addMinute(), 'EXCEPTION', $plan['status'], $plan['transit'] ? $plan['transit'][0][0] : $plan['from'], 'Exception reported: ' . str_replace('_', ' ', $type) . " ({$severity}). {$note}", true];
            }

            usort($events, fn ($a, $b) => $a[0] <=> $b[0]);

            foreach ($events as [$at, $type, $status, $placeKey, $text, $isException]) {
                $place = $places[$placeKey];
                $shipment->events()->forceCreate([
                    'event_type' => $type, 'status' => $status, 'occurred_at' => $at, 'location_id' => $place->id,
                    'shipment_leg_id' => $leg->id, 'transport_mode' => Shipment::MODE_SEA,
                    'latitude' => $place->latitude, 'longitude' => $place->longitude, 'description' => $text,
                    'is_exception' => $isException, 'created_by' => $operator->id,
                ]);
            }

            AuditLog::create(['user_id' => $operator->id, 'action' => 'SHIPMENT_CREATED', 'entity_type' => 'Shipment', 'entity_id' => $shipment->id, 'details' => ['shipment_number' => $number], 'created_at' => $created]);
            $this->stampLastUpdate($shipment);

            if (isset($plan['exception']) && $plan['exception'][2] !== 'RESOLVED') {
                AppNotification::create([
                    'user_id' => $customer->id,
                    'title' => "Exception on {$number}: " . str_replace('_', ' ', $plan['exception'][0]),
                    'message' => $plan['exception'][3],
                    'url' => '/shipments/' . $shipment->id,
                ]);
            }
        }

        $this->modeDemos($operator, $customers, $carriers);
    }

    /** Demo shipments that show the other transport modes: land, air and a multimodal (sea + land + air) route. */
    private function modeDemos(User $operator, array $customers, array $carriers): void
    {
        $spots = [];
        foreach ([
            'cikarang' => ['Cikarang Dry Port', 'Cikarang', 'Indonesia', -6.3050, 107.1500, 'WAREHOUSE'],
            'surabaya' => ['Surabaya Logistics Hub', 'Surabaya', 'Indonesia', -7.2575, 112.7521, 'WAREHOUSE'],
            'cgk' => ['Soekarno-Hatta Airport', 'Tangerang', 'Indonesia', -6.1256, 106.6559, 'AIRPORT'],
            'ams' => ['Schiphol Airport', 'Amsterdam', 'Netherlands', 52.3105, 4.7683, 'AIRPORT'],
            'jakarta' => ['Tanjung Priok Port', 'Jakarta', 'Indonesia', -6.1046, 106.8800, 'PORT'],
            'singapore' => ['Port of Singapore', 'Singapore', 'Singapore', 1.2644, 103.8222, 'PORT'],
        ] as $key => [$name, $city, $country, $lat, $lng, $type]) {
            $spots[$key] = Location::firstOrCreate(['name' => $name], [
                'city' => $city, 'country' => $country, 'latitude' => $lat, 'longitude' => $lng, 'type' => $type,
            ]);
        }

        $plans = [
            ['no' => 'SHP-2026-0011', 'mode' => Shipment::MODE_LAND, 'carrier' => 'asiacargo', 'cargo' => 'Building materials', 'kg' => 8000, 'cbm' => 40.0, 'ago' => 100, 'days' => 3,
                'legs' => [['cikarang', 'surabaya', ShipmentLeg::MODE_LAND]], 'stops' => []],
            ['no' => 'SHP-2026-0012', 'mode' => Shipment::MODE_AIR, 'carrier' => 'fastship', 'cargo' => 'Fresh orchids', 'kg' => 300, 'cbm' => 6.0, 'ago' => 60, 'days' => 2,
                'legs' => [['cgk', 'ams', ShipmentLeg::MODE_AIR]], 'stops' => []],
            ['no' => 'SHP-2026-0013', 'mode' => Shipment::MODE_MIXED, 'carrier' => 'oceanlink', 'cargo' => 'Electronics (urgent)', 'kg' => 1500, 'cbm' => 15.0, 'ago' => 200, 'days' => 9,
                'legs' => [['cikarang', 'jakarta', ShipmentLeg::MODE_LAND], ['jakarta', 'singapore', ShipmentLeg::MODE_SEA], ['singapore', 'ams', ShipmentLeg::MODE_AIR]], 'stops' => [1, 2]],
        ];

        foreach ($plans as $i => $plan) {
            if (Shipment::where('shipment_number', $plan['no'])->exists()) {
                continue;
            }

            $created = now()->subHours($plan['ago'])->startOfMinute();
            $departure = $created->copy()->addHours(12);
            $expected = $departure->copy()->addDays($plan['days']);
            $first = $plan['legs'][0];
            $last = $plan['legs'][array_key_last($plan['legs'])];

            $shipment = Shipment::forceCreate([
                'shipment_number' => $plan['no'],
                'customer_id' => $customers[$i % 2]->id,
                'carrier_id' => $carriers[$plan['carrier']]->id,
                'origin_location_id' => $spots[$first[0]]->id,
                'destination_location_id' => $spots[$last[1]]->id,
                'transport_mode' => $plan['mode'],
                'cargo_type' => $plan['cargo'],
                'description' => 'Demo shipment for the ' . strtolower($plan['mode']) . ' transport mode.',
                'weight_kg' => $plan['kg'],
                ...$this->declaredValue($plan['kg'], $i),
                'volume_cbm' => $plan['cbm'],
                'expected_departure_at' => $departure,
                'expected_arrival_at' => $expected,
                'estimated_arrival_at' => $expected,
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'created_by' => $operator->id,
            ]);

            $legs = [];
            foreach ($plan['legs'] as $n => [$from, $to, $mode]) {
                $legs[$n] = $shipment->legs()->create([
                    'leg_number' => $n + 1, 'origin_location_id' => $spots[$from]->id,
                    'destination_location_id' => $spots[$to]->id, 'transport_mode' => $mode,
                ]);
            }
            $shipment->items()->create(['description' => $plan['cargo'], 'quantity' => 10, 'weight_kg' => $plan['kg']]);

            $events = [
                [$created, 'CREATED', 0, 'STATUS_UPDATE', 'Shipment created.'],
                [$created->copy()->addHours(6), 'BOOKED', 0, 'STATUS_UPDATE', 'Transport booked.'],
                [$departure, 'PICKED_UP', 0, 'STATUS_UPDATE', 'Cargo picked up at the origin.'],
                [$departure->copy()->addHours(4), 'IN_TRANSIT', 0, 'STATUS_UPDATE', 'Cargo departed and is in transit.'],
            ];
            foreach ($plan['stops'] as $k => $legIndex) {
                $events[] = [$departure->copy()->addHours(30 * ($k + 1)), 'IN_TRANSIT', $legIndex, 'LOCATION_UPDATE', 'Cargo handed over to the next transport mode.'];
            }
            usort($events, fn ($a, $b) => $a[0] <=> $b[0]);

            foreach ($events as [$at, $status, $legIndex, $type, $text]) {
                $leg = $legs[$legIndex];
                $place = Location::find($leg->origin_location_id);
                $shipment->events()->forceCreate([
                    'event_type' => $type, 'status' => $status, 'occurred_at' => $at, 'location_id' => $place->id,
                    'shipment_leg_id' => $leg->id, 'transport_mode' => $leg->transport_mode,
                    'latitude' => $place->latitude, 'longitude' => $place->longitude, 'description' => $text,
                    'is_exception' => false, 'created_by' => $operator->id,
                ]);
            }

            AuditLog::create(['user_id' => $operator->id, 'action' => 'SHIPMENT_CREATED', 'entity_type' => 'Shipment', 'entity_id' => $shipment->id, 'details' => ['shipment_number' => $plan['no']], 'created_at' => $created]);
            $this->stampLastUpdate($shipment);
        }
    }
    /** "Updated" = time of the last tracking event (not the moment the seeder ran), so the dates differ per shipment. */
    private function stampLastUpdate(Shipment $shipment): void
    {
        $last = $shipment->events()->max('occurred_at');
        if ($last) {
            DB::table('shipments')->where('id', $shipment->id)->update(['updated_at' => $last]);
        }
    }

    /** Demo cargo value: a different currency per shipment so the currency display is visible. */
    private function declaredValue(float|int $kg, int $index): array
    {
        $currency = ['IDR', 'USD', 'EUR', 'SGD'][$index % 4];
        $perKg = ['IDR' => 120000, 'USD' => 8, 'EUR' => 7.5, 'SGD' => 11][$currency];

        return ['declared_value' => round($kg * $perKg, -1 * ($currency === 'IDR' ? 3 : 0)), 'currency' => $currency];
    }

    private function user(string $name, string $email, string $role, string $password): User
    {
        $user = User::where('email', $email)->first();
        if ($user) {
            return $user;
        }

        // "role" is not mass-assignable, so it is set explicitly.
        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->role = $role;
        $user->save();

        return $user;
    }
}
