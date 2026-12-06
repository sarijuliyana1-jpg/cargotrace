<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\ShipmentLeg;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesCargoData;
use Tests\TestCase;

class LandAndMultimodalTest extends TestCase
{
    use CreatesCargoData, RefreshDatabase;

    public function test_land_shipment_gets_one_land_leg(): void
    {
        $payload = $this->shipmentPayload($this->customer(), ['transport_mode' => Shipment::MODE_LAND]);

        $this->actingAs($this->operator())->post('/shipments', $payload)->assertRedirect();

        $shipment = Shipment::where('shipment_number', $payload['shipment_number'])->firstOrFail();
        $this->assertSame(Shipment::MODE_LAND, $shipment->transport_mode);
        $this->assertSame([ShipmentLeg::MODE_LAND], $shipment->legs->pluck('transport_mode')->all());
        $this->actingAs($this->operator())->get("/shipments/{$shipment->id}")->assertOk()->assertSee('transport-badge land', false);
    }

    public function test_multimodal_shipment_may_combine_sea_land_and_air(): void
    {
        $a = $this->location('Jakarta');
        $b = $this->location('Singapore');
        $c = $this->location('Kuala Lumpur');
        $d = $this->location('Amsterdam');
        $payload = $this->shipmentPayload($this->customer(), [
            'transport_mode' => Shipment::MODE_MIXED,
            'origin_location_id' => $a->id,
            'destination_location_id' => $d->id,
            'legs' => [
                ['origin_location_id' => $a->id, 'destination_location_id' => $b->id, 'transport_mode' => 'SEA'],
                ['origin_location_id' => $b->id, 'destination_location_id' => $c->id, 'transport_mode' => 'LAND'],
                ['origin_location_id' => $c->id, 'destination_location_id' => $d->id, 'transport_mode' => 'AIR'],
            ],
        ]);

        $this->actingAs($this->operator())->post('/shipments', $payload)->assertRedirect();

        $shipment = Shipment::where('shipment_number', $payload['shipment_number'])->firstOrFail();
        $this->assertSame(['SEA', 'LAND', 'AIR'], $shipment->legs->pluck('transport_mode')->all());
    }

    public function test_multimodal_needs_two_different_modes(): void
    {
        $a = $this->location('A');
        $b = $this->location('B');
        $c = $this->location('C');
        $payload = $this->shipmentPayload($this->customer(), [
            'transport_mode' => Shipment::MODE_MIXED,
            'origin_location_id' => $a->id,
            'destination_location_id' => $c->id,
            'legs' => [
                ['origin_location_id' => $a->id, 'destination_location_id' => $b->id, 'transport_mode' => 'LAND'],
                ['origin_location_id' => $b->id, 'destination_location_id' => $c->id, 'transport_mode' => 'LAND'],
            ],
        ]);

        $this->actingAs($this->operator())->post('/shipments', $payload)->assertSessionHasErrors('legs');
        $this->assertDatabaseMissing('shipments', ['shipment_number' => $payload['shipment_number']]);
    }

    public function test_shipment_list_can_be_filtered_by_transport_mode(): void
    {
        $customer = $this->customer();
        $land = $this->shipment($customer, ['shipment_number' => 'SHP-LAND-1', 'transport_mode' => Shipment::MODE_LAND]);
        $sea = $this->shipment($customer, ['shipment_number' => 'SHP-SEA-1']);

        $this->actingAs($this->operator())->get('/shipments?transport_mode=LAND')
            ->assertOk()->assertSee('SHP-LAND-1')->assertDontSee('SHP-SEA-1');
    }
}
