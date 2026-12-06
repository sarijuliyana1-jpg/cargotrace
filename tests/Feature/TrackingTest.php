<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesCargoData;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase, CreatesCargoData;

    private function eventPayload(array $o = []): array
    {
        return $o + ['event_type' => 'LOCATION_UPDATE', 'occurred_at' => now()->subHour()->format('Y-m-d H:i:s'), 'description' => 'Passed the port.'];
    }

    public function test_operator_can_add_an_event_and_old_events_are_kept(): void
    {
        $shipment = $this->shipment(null, ['current_status' => 'IN_TRANSIT']);
        $location = $this->location('Colombo');
        $operator = $this->operator();

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", $this->eventPayload([
            'occurred_at' => now()->subHours(3)->format('Y-m-d H:i:s'), 'location_id' => $location->id,
        ]))->assertSessionHasNoErrors();
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", $this->eventPayload())->assertSessionHasNoErrors();

        $this->assertCount(2, $shipment->events()->get());
    }

    public function test_coordinates_default_to_the_location_and_current_location_follows_the_latest_event(): void
    {
        $shipment = $this->shipment(null, ['current_status' => 'IN_TRANSIT']);
        $first = $this->location('First', ['latitude' => 10, 'longitude' => 20]);
        $second = $this->location('Second', ['latitude' => 30, 'longitude' => 40]);
        $operator = $this->operator();

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", $this->eventPayload(['location_id' => $first->id, 'occurred_at' => now()->subHours(5)->format('Y-m-d H:i:s')]));
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", $this->eventPayload(['location_id' => $second->id, 'occurred_at' => now()->subHour()->format('Y-m-d H:i:s')]));

        $event = $shipment->events()->get()->last();
        $this->assertEquals(30, $event->latitude);
        $this->assertSame('Second', $shipment->fresh()->currentLocation()->name);
    }

    public function test_events_must_follow_chronological_order(): void
    {
        $shipment = $this->shipment(null, ['current_status' => 'IN_TRANSIT']);
        $operator = $this->operator();

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", $this->eventPayload(['occurred_at' => now()->subHour()->format('Y-m-d H:i:s')]));
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", $this->eventPayload(['occurred_at' => now()->subHours(6)->format('Y-m-d H:i:s')]))
            ->assertSessionHasErrors('occurred_at');

        $this->assertCount(1, $shipment->events()->get());
    }

    public function test_future_events_are_rejected(): void
    {
        $shipment = $this->shipment(null, ['current_status' => 'IN_TRANSIT']);

        $this->actingAs($this->operator())->post("/shipments/{$shipment->id}/tracking", $this->eventPayload(['occurred_at' => now()->addDays(2)->format('Y-m-d H:i:s')]))
            ->assertSessionHasErrors('occurred_at');
    }

    public function test_events_cannot_be_used_to_change_status_or_fake_exceptions(): void
    {
        $shipment = $this->shipment(null, ['current_status' => 'IN_TRANSIT']);
        $operator = $this->operator();

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", $this->eventPayload(['event_type' => 'STATUS_UPDATE']))->assertSessionHasErrors('event_type');
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", $this->eventPayload(['status' => 'DELIVERED']));

        $this->assertSame('IN_TRANSIT', $shipment->fresh()->current_status);
        $this->assertSame('IN_TRANSIT', $shipment->events()->first()->status);
    }

    public function test_customer_cannot_add_events(): void
    {
        $customer = $this->customer();
        $shipment = $this->shipment($customer, ['current_status' => 'IN_TRANSIT']);

        $this->actingAs($customer)->post("/shipments/{$shipment->id}/tracking", $this->eventPayload())->assertForbidden();
    }

    public function test_delivered_shipments_accept_no_new_events(): void
    {
        $shipment = $this->shipment(null, ['current_status' => 'DELIVERED']);

        $this->actingAs($this->operator())->post("/shipments/{$shipment->id}/tracking", $this->eventPayload())->assertSessionHasErrors('shipment');
    }

    public function test_timeline_is_chronological_and_customer_sees_own_timeline(): void
    {
        $customer = $this->customer();
        $shipment = $this->shipment($customer, ['current_status' => 'BOOKED']);
        $operator = $this->operator();
        app(ShipmentService::class)->changeStatus($shipment, 'PICKED_UP', $operator, ['occurred_at' => now()->subHours(4)]);
        $shipment->events()->create(['event_type' => 'NOTE', 'status' => 'PICKED_UP', 'occurred_at' => now()->subHours(8), 'description' => 'EARLIER-NOTE']);

        $this->actingAs($customer)->get("/shipments/{$shipment->id}")->assertOk()->assertSeeInOrder(['EARLIER-NOTE', 'Shipment status changed']);
    }

    public function test_timeline_flags_exception_events(): void
    {
        $shipment = $this->shipment(null, ['current_status' => 'IN_TRANSIT']);
        $this->actingAs($this->operator())->post("/shipments/{$shipment->id}/exceptions", ['type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'description' => 'Docs missing'])->assertSessionHasNoErrors();

        $this->assertTrue($shipment->events()->where('is_exception', true)->exists());
        $this->actingAs($this->operator())->get("/shipments/{$shipment->id}")->assertSee('event exception', false);
    }

    public function test_updated_eta_on_a_tracking_event_triggers_delay_notification(): void
    {
        $customer = $this->customer();
        $shipment = $this->shipment($customer, ['current_status' => 'IN_TRANSIT', 'expected_arrival_at' => now()->addDays(3)]);

        $this->actingAs($this->operator())->post("/shipments/{$shipment->id}/tracking", $this->eventPayload([
            'estimated_arrival_at' => now()->addDays(3)->addHours(30)->format('Y-m-d H:i:s'),
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('app_notifications', ['user_id' => $customer->id]);
    }
}
