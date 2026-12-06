<?php

namespace Tests\Feature;

use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesCargoData;
use Tests\TestCase;

class ShipmentTest extends TestCase
{
    use RefreshDatabase, CreatesCargoData;

    public function test_operator_can_create_a_shipment_and_it_starts_as_created(): void
    {
        $customer = $this->customer();
        $payload = $this->shipmentPayload($customer, ['items' => [['description' => 'Boxes', 'quantity' => 4, 'weight_kg' => 10]]]);

        $this->actingAs($this->operator())->post('/shipments', $payload)->assertRedirect();

        $shipment = Shipment::where('shipment_number', $payload['shipment_number'])->firstOrFail();
        $this->assertSame('CREATED', $shipment->current_status);
        $this->assertCount(1, $shipment->items);
        $this->assertCount(1, $shipment->events, 'The creation event is the first timeline entry.');
        $this->assertDatabaseHas('audit_logs', ['action' => 'SHIPMENT_CREATED', 'entity_id' => $shipment->id]);
    }

    public function test_status_cannot_be_forced_through_the_create_form(): void
    {
        $payload = $this->shipmentPayload($this->customer(), ['current_status' => 'DELIVERED']);
        $this->actingAs($this->operator())->post('/shipments', $payload);

        $this->assertSame('CREATED', Shipment::where('shipment_number', $payload['shipment_number'])->value('current_status'));
    }

    public function test_validation_rejects_bad_input(): void
    {
        $customer = $this->customer();
        $payload = $this->shipmentPayload($customer, [
            'expected_arrival_at' => now()->subDay()->format('Y-m-d H:i:s'),
            'weight_kg' => -5,
        ]);
        $payload['destination_location_id'] = $payload['origin_location_id'];

        $this->actingAs($this->operator())->post('/shipments', $payload)
            ->assertSessionHasErrors(['expected_arrival_at', 'weight_kg', 'destination_location_id']);
    }

    public function test_shipment_number_must_be_unique(): void
    {
        $customer = $this->customer();
        $existing = $this->shipment($customer, ['shipment_number' => 'DUP-1']);

        $this->actingAs($this->operator())
            ->post('/shipments', $this->shipmentPayload($customer, ['shipment_number' => 'DUP-1']))
            ->assertSessionHasErrors('shipment_number');
    }

    public function test_customer_cannot_create_update_or_delete(): void
    {
        $customer = $this->customer();
        $shipment = $this->shipment($customer);

        $this->actingAs($customer)->post('/shipments', $this->shipmentPayload($customer))->assertForbidden();
        $this->actingAs($customer)->get('/shipments/create')->assertForbidden();
        $this->actingAs($customer)->put("/shipments/{$shipment->id}", ['cargo_type' => 'x'])->assertForbidden();
        $this->actingAs($customer)->delete("/shipments/{$shipment->id}")->assertForbidden();
    }

    public function test_customer_only_sees_own_shipments(): void
    {
        $mine = $this->customer();
        $other = $this->customer();
        $own = $this->shipment($mine, ['shipment_number' => 'OWN-1']);
        $foreign = $this->shipment($other, ['shipment_number' => 'FOREIGN-1']);

        $this->actingAs($mine)->get('/shipments')->assertOk()->assertSee('OWN-1')->assertDontSee('FOREIGN-1');
        $this->actingAs($mine)->get("/shipments/{$own->id}")->assertOk();
        $this->actingAs($mine)->get("/shipments/{$foreign->id}")->assertForbidden();
    }

    public function test_only_admin_can_delete_a_shipment(): void
    {
        $shipment = $this->shipment();

        $this->actingAs($this->operator())->delete("/shipments/{$shipment->id}")->assertForbidden();
        $this->actingAs($this->admin())->delete("/shipments/{$shipment->id}")->assertRedirect(route('shipments.index'));
        $this->assertModelMissing($shipment);
    }

    public function test_operator_cannot_edit_a_delivered_shipment(): void
    {
        $shipment = $this->shipment(null, ['current_status' => 'DELIVERED']);

        $this->actingAs($this->operator())->get("/shipments/{$shipment->id}/edit")->assertForbidden();
        $this->actingAs($this->admin())->get("/shipments/{$shipment->id}/edit")->assertOk();
    }

    public function test_shipment_can_keep_its_deactivated_carrier_when_edited(): void
    {
        $shipment = $this->shipment();
        $carrier = $shipment->carrier;
        $carrier->update(['is_active' => false]);

        $this->actingAs($this->operator())->get("/shipments/{$shipment->id}/edit")
            ->assertOk()->assertSee($carrier->name);

        $this->actingAs($this->operator())->put("/shipments/{$shipment->id}", [
            'carrier_id' => $carrier->id,
            'origin_location_id' => $shipment->origin_location_id,
            'destination_location_id' => $shipment->destination_location_id,
            'cargo_type' => $shipment->cargo_type,
            'weight_kg' => $shipment->weight_kg,
            'volume_cbm' => $shipment->volume_cbm,
            'expected_departure_at' => $shipment->expected_departure_at->toDateTimeString(),
            'expected_arrival_at' => $shipment->expected_arrival_at->toDateTimeString(),
        ])->assertRedirect();

        $this->assertSame($carrier->id, $shipment->fresh()->carrier_id);
    }

    public function test_shipment_cannot_be_changed_to_another_deactivated_carrier(): void
    {
        $shipment = $this->shipment();
        $inactive = $this->carrier(['name' => 'Inactive Carrier', 'is_active' => false]);

        $this->actingAs($this->operator())->put("/shipments/{$shipment->id}", [
            'carrier_id' => $inactive->id,
            'origin_location_id' => $shipment->origin_location_id,
            'destination_location_id' => $shipment->destination_location_id,
            'cargo_type' => $shipment->cargo_type,
            'weight_kg' => $shipment->weight_kg,
            'volume_cbm' => $shipment->volume_cbm,
            'expected_departure_at' => $shipment->expected_departure_at->toDateTimeString(),
            'expected_arrival_at' => $shipment->expected_arrival_at->toDateTimeString(),
        ])->assertSessionHasErrors('carrier_id');
    }

    public function test_search_filters_and_sorting_work_on_the_server(): void
    {
        $customer = $this->customer();
        $a = $this->shipment($customer, ['shipment_number' => 'AAA-1', 'current_status' => 'IN_TRANSIT', 'expected_arrival_at' => now()->addDays(5)]);
        $b = $this->shipment($customer, ['shipment_number' => 'BBB-2', 'current_status' => 'BOOKED', 'expected_arrival_at' => now()->addDays(9),
            'estimated_arrival_at' => now()->addDays(9)->addHours(30)]);

        $staff = $this->operator();
        $this->actingAs($staff)->get('/shipments?search=AAA')->assertSee('AAA-1')->assertDontSee('BBB-2');
        $this->actingAs($staff)->get('/shipments?status=BOOKED')->assertSee('BBB-2')->assertDontSee('AAA-1');
        $this->actingAs($staff)->get("/shipments?carrier_id={$a->carrier_id}")->assertSee('AAA-1')->assertDontSee('BBB-2');
        $this->actingAs($staff)->get('/shipments?delay=over_threshold')->assertSee('BBB-2')->assertDontSee('AAA-1');
        $this->actingAs($staff)->get('/shipments?delay=on_time')->assertSee('AAA-1')->assertDontSee('BBB-2');
        $this->actingAs($staff)->get('/shipments?sort=shipment_number&dir=asc')->assertSeeInOrder(['AAA-1', 'BBB-2']);
        $this->actingAs($staff)->get('/shipments?sort=shipment_number&dir=desc')->assertSeeInOrder(['BBB-2', 'AAA-1']);
    }

    public function test_pagination_is_applied_server_side(): void
    {
        $customer = $this->customer();
        foreach (range(1, 12) as $i) $this->shipment($customer, ['shipment_number' => sprintf('PAGE-%02d', $i)]);

        $this->actingAs($this->operator())->get('/shipments?sort=shipment_number&dir=asc')
            ->assertSee('PAGE-10')->assertDontSee('PAGE-11');
    }

    public function test_updating_the_eta_to_a_later_time_notifies_the_customer(): void
    {
        $customer = $this->customer();
        $shipment = $this->shipment($customer, ['expected_arrival_at' => now()->addDays(5)]);
        $payload = [
            'carrier_id' => $shipment->carrier_id, 'origin_location_id' => $shipment->origin_location_id,
            'destination_location_id' => $shipment->destination_location_id, 'cargo_type' => 'General cargo', 'weight_kg' => 100,
            'expected_departure_at' => now()->subDays(2)->format('Y-m-d H:i:s'),
            'expected_arrival_at' => $shipment->expected_arrival_at->format('Y-m-d H:i:s'),
            'estimated_arrival_at' => $shipment->expected_arrival_at->copy()->addHours(20)->format('Y-m-d H:i:s'),
        ];

        $this->actingAs($this->operator())->put("/shipments/{$shipment->id}", $payload)->assertRedirect();

        $this->assertDatabaseHas('app_notifications', ['user_id' => $customer->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'ETA_UPDATED', 'entity_id' => $shipment->id]);
    }
}
