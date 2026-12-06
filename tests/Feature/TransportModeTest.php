<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\ShipmentLeg;
use App\Models\TrackingEvent;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesCargoData;
use Tests\TestCase;

class TransportModeTest extends TestCase
{
    use CreatesCargoData, RefreshDatabase;

    public function test_air_shipment_automatically_uses_air_for_its_leg_and_timeline(): void
    {
        $customer = $this->customer();
        $payload = $this->shipmentPayload($customer, ['transport_mode' => Shipment::MODE_AIR]);

        $this->actingAs($this->operator())->post('/shipments', $payload)->assertRedirect();

        $shipment = Shipment::where('shipment_number', $payload['shipment_number'])->firstOrFail();
        $this->assertSame(Shipment::MODE_AIR, $shipment->transport_mode);
        $this->assertCount(1, $shipment->legs);
        $this->assertSame(Shipment::MODE_AIR, $shipment->legs->first()->transport_mode);
        $this->assertSame(Shipment::MODE_AIR, $shipment->events->first()->transport_mode);
        $this->actingAs($this->operator())->get("/shipments/{$shipment->id}")
            ->assertOk()->assertSee('transport-badge air', false)->assertSee('Air');
    }

    public function test_mixed_shipment_tracks_each_event_on_its_selected_leg(): void
    {
        $customer = $this->customer();
        $origin = $this->location('Mixed origin');
        $hub = $this->location('Mixed transfer');
        $destination = $this->location('Mixed destination');
        $payload = $this->shipmentPayload($customer, [
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'transport_mode' => Shipment::MODE_MIXED,
            'legs' => [
                ['origin_location_id' => $origin->id, 'destination_location_id' => $hub->id, 'transport_mode' => ShipmentLeg::MODE_SEA],
                ['origin_location_id' => $hub->id, 'destination_location_id' => $destination->id, 'transport_mode' => ShipmentLeg::MODE_AIR],
            ],
        ]);

        $this->actingAs($this->operator())->post('/shipments', $payload)->assertRedirect();
        $shipment = Shipment::where('shipment_number', $payload['shipment_number'])->firstOrFail();
        $legs = $shipment->legs()->orderBy('leg_number')->get();

        $this->assertSame(Shipment::MODE_MIXED, $shipment->transport_mode);
        $this->assertSame([ShipmentLeg::MODE_SEA, ShipmentLeg::MODE_AIR], $legs->pluck('transport_mode')->all());

        $this->actingAs($this->operator())->post("/shipments/{$shipment->id}/tracking", [
            'event_type' => 'LOCATION_UPDATE',
            'occurred_at' => now()->addMinute()->format('Y-m-d H:i:s'),
            'location_id' => $hub->id,
            'shipment_leg_id' => $legs[1]->id,
            'description' => 'Transferred to air freight.',
        ])->assertSessionHasNoErrors();

        $event = $shipment->events()->reorder('id', 'desc')->firstOrFail();
        $this->assertSame($legs[1]->id, $event->shipment_leg_id);
        $this->assertSame(ShipmentLeg::MODE_AIR, $event->transport_mode);
        $this->actingAs($this->operator())->get("/shipments/{$shipment->id}")
            ->assertOk()->assertSee('transport-badge air', false)->assertSee('Air');
    }

    public function test_mixed_shipment_rejects_disconnected_legs(): void
    {
        $customer = $this->customer();
        $origin = $this->location('Connected origin');
        $hub = $this->location('Connected hub');
        $wrongHub = $this->location('Disconnected hub');
        $destination = $this->location('Connected destination');
        $payload = $this->shipmentPayload($customer, [
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'transport_mode' => Shipment::MODE_MIXED,
            'legs' => [
                ['origin_location_id' => $origin->id, 'destination_location_id' => $hub->id, 'transport_mode' => ShipmentLeg::MODE_SEA],
                ['origin_location_id' => $wrongHub->id, 'destination_location_id' => $destination->id, 'transport_mode' => ShipmentLeg::MODE_AIR],
            ],
        ]);

        $this->actingAs($this->operator())->post('/shipments', $payload)->assertSessionHasErrors('legs.1.origin_location_id');
        $this->assertDatabaseMissing('shipments', ['shipment_number' => $payload['shipment_number']]);
    }

    public function test_patch_to_one_mode_replaces_all_legs_with_that_mode(): void
    {
        $shipment = $this->mixedShipment();
        Sanctum::actingAs($this->operator());

        $this->patchJson("/api/shipments/{$shipment->id}", ['transport_mode' => Shipment::MODE_AIR])
            ->assertOk()
            ->assertJsonPath('data.transport_mode', Shipment::MODE_AIR)
            ->assertJsonCount(1, 'data.legs')
            ->assertJsonPath('data.legs.0.transport_mode', ShipmentLeg::MODE_AIR);

        $this->assertSame(Shipment::MODE_AIR, $shipment->fresh()->legs->sole()->transport_mode);
    }

    public function test_api_shipment_creation_returns_legs_and_preserves_group_a_configuration(): void
    {
        $this->assertSame('Southeast Asia to Europe', config('cargotrace.group_scenario.route'));
        $this->assertSame(12, config('cargotrace.delay_threshold_hours'));
        $this->assertSame('CUSTOMS_HOLD', config('cargotrace.group_scenario.primary_exception'));
        $this->assertSame('On-time delivery rate', config('cargotrace.group_scenario.kpi'));

        $customer = $this->customer();
        $origin = $this->location('API mixed origin');
        $hub = $this->location('API mixed hub');
        $destination = $this->location('API mixed destination');
        Sanctum::actingAs($this->operator());

        $payload = $this->shipmentPayload($customer, [
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'transport_mode' => Shipment::MODE_MIXED,
            'legs' => [
                ['origin_location_id' => $origin->id, 'destination_location_id' => $hub->id, 'transport_mode' => ShipmentLeg::MODE_AIR],
                ['origin_location_id' => $hub->id, 'destination_location_id' => $destination->id, 'transport_mode' => ShipmentLeg::MODE_SEA],
            ],
        ]);

        $id = $this->postJson('/api/shipments', $payload)
            ->assertCreated()
            ->assertJsonPath('data.transport_mode', Shipment::MODE_MIXED)
            ->assertJsonPath('data.legs.0.transport_mode', ShipmentLeg::MODE_AIR)
            ->assertJsonPath('data.legs.1.transport_mode', ShipmentLeg::MODE_SEA)
            ->json('data.id');

        $this->postJson("/api/shipments/{$id}/tracking", [
            'event_type' => 'LOCATION_UPDATE',
            'occurred_at' => now()->addMinute()->format('Y-m-d H:i:s'),
            'shipment_leg_id' => Shipment::findOrFail($id)->legs()->where('leg_number', 2)->value('id'),
            'description' => 'API event on second leg.',
        ])->assertCreated()->assertJsonPath('data.transport_mode', ShipmentLeg::MODE_SEA);
    }

    public function test_mixed_status_events_require_a_leg_and_keep_its_mode_snapshot(): void
    {
        $shipment = $this->mixedShipment();
        $leg = $shipment->legs()->where('transport_mode', ShipmentLeg::MODE_AIR)->firstOrFail();
        $operator = $this->operator();

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/status", ['status' => 'BOOKED'])
            ->assertSessionHasErrors('shipment_leg_id');

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/status", [
            'status' => 'BOOKED',
            'shipment_leg_id' => $leg->id,
        ])->assertSessionHasNoErrors();

        $event = $shipment->events()->latest('id')->firstOrFail();
        $this->assertSame($leg->id, $event->shipment_leg_id);
        $this->assertSame(ShipmentLeg::MODE_AIR, $event->transport_mode);
    }

    public function test_route_map_data_uses_existing_port_and_airport_location_types(): void
    {
        $shipment = $this->shipment();
        $shipment->origin->update(['type' => 'AIRPORT']);

        $this->actingAs($this->operator())->get("/shipments/{$shipment->id}")
            ->assertOk()->assertSee('AIRPORT')->assertSee('map-type-airport', false);
    }

    public function test_missing_mode_defaults_to_sea_without_affecting_old_shipment_payloads(): void
    {
        $customer = $this->customer();
        $payload = $this->shipmentPayload($customer);
        unset($payload['transport_mode']);

        $this->actingAs($this->operator())->post('/shipments', $payload)->assertRedirect();
        $shipment = Shipment::where('shipment_number', $payload['shipment_number'])->firstOrFail();

        $this->assertSame(Shipment::MODE_SEA, $shipment->transport_mode);
        $this->assertSame(ShipmentLeg::MODE_SEA, $shipment->legs->sole()->transport_mode);
    }

    public function test_demo_seeder_covers_every_mode_and_snapshots_events(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, Shipment::query()->whereDoesntHave('legs')->count());
        $this->assertSame(0, TrackingEvent::query()->whereNull('shipment_leg_id')->count());
        $this->assertEqualsCanonicalizing(['SEA', 'AIR', 'LAND', 'MIXED'], Shipment::query()->distinct()->pluck('transport_mode')->all());
        $this->assertSame(['LAND', 'SEA', 'AIR'], Shipment::where('shipment_number', 'SHP-2026-0013')->firstOrFail()->legs()->orderBy('leg_number')->pluck('transport_mode')->all());

        TrackingEvent::query()->with('shipmentLeg')->get()->each(
            fn ($event) => $this->assertSame($event->shipmentLeg->transport_mode, $event->transport_mode)
        );
    }

    private function mixedShipment(): Shipment
    {
        $origin = $this->location('Status origin');
        $hub = $this->location('Status hub');
        $destination = $this->location('Status destination');
        $shipment = $this->shipment(null, [
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'transport_mode' => Shipment::MODE_MIXED,
        ]);
        $shipment->legs()->delete();
        $shipment->legs()->createMany([
            [
                'leg_number' => 1,
                'origin_location_id' => $origin->id,
                'destination_location_id' => $hub->id,
                'transport_mode' => ShipmentLeg::MODE_SEA,
            ],
            [
                'leg_number' => 2,
                'origin_location_id' => $hub->id,
                'destination_location_id' => $destination->id,
                'transport_mode' => ShipmentLeg::MODE_AIR,
            ],
        ]);
        $shipment->events()->update(['shipment_leg_id' => $shipment->legs()->first()->id]);

        return $shipment;
    }
}
