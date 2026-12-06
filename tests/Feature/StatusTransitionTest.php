<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesCargoData;
use Tests\TestCase;

class StatusTransitionTest extends TestCase
{
    use RefreshDatabase, CreatesCargoData;

    public function test_full_valid_lifecycle_is_accepted(): void
    {
        $operator = $this->operator();
        $shipment = $this->shipment();
        $service = app(ShipmentService::class);

        foreach (['BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'] as $status) {
            $service->changeStatus($shipment, $status, $operator);
            $this->assertSame($status, $shipment->fresh()->current_status);
        }

        $this->assertCount(4, $shipment->events, 'One new event per transition, old events are kept.');
    }

    public function test_skipping_a_stage_is_rejected(): void
    {
        $shipment = $this->shipment();

        $this->expectException(ValidationException::class);
        app(ShipmentService::class)->changeStatus($shipment, 'IN_TRANSIT', $this->operator());
    }

    public function test_a_delivered_shipment_cannot_go_back(): void
    {
        $shipment = $this->shipment(null, ['current_status' => 'DELIVERED']);

        try {
            app(ShipmentService::class)->changeStatus($shipment, 'CREATED', $this->operator());
            $this->fail('A terminal status must not be changed.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('terminal', $e->errors()['status'][0]);
        }
        $this->assertSame('DELIVERED', $shipment->fresh()->current_status);
    }

    public function test_invalid_transition_is_rejected_over_http_and_status_is_unchanged(): void
    {
        $shipment = $this->shipment();

        $this->actingAs($this->operator())->post("/shipments/{$shipment->id}/status", ['status' => 'DELIVERED'])
            ->assertSessionHasErrors('status');
        $this->assertSame('CREATED', $shipment->fresh()->current_status);
    }

    public function test_unknown_status_value_is_rejected(): void
    {
        $shipment = $this->shipment();

        $this->actingAs($this->operator())->post("/shipments/{$shipment->id}/status", ['status' => 'TELEPORTED'])
            ->assertSessionHasErrors('status');
    }

    public function test_future_status_event_is_rejected(): void
    {
        $shipment = $this->shipment();

        $this->actingAs($this->operator())->post("/shipments/{$shipment->id}/status", [
            'status' => 'BOOKED',
            'occurred_at' => now()->addDay()->toDateTimeString(),
        ])->assertSessionHasErrors('occurred_at');

        $this->assertSame('CREATED', $shipment->fresh()->current_status);
        $this->assertCount(0, $shipment->events);
    }

    public function test_customer_cannot_change_status(): void
    {
        $customer = $this->customer();
        $shipment = $this->shipment($customer);

        $this->actingAs($customer)->post("/shipments/{$shipment->id}/status", ['status' => 'BOOKED'])->assertForbidden();
    }

    public function test_delivery_stores_actual_arrival_time_used_for_on_time_kpi(): void
    {
        $shipment = $this->shipment(null, ['current_status' => 'IN_TRANSIT', 'expected_arrival_at' => now()->addDay()]);

        app(ShipmentService::class)->changeStatus($shipment, 'DELIVERED', $this->operator());

        $this->assertTrue($shipment->fresh()->estimated_arrival_at->lessThanOrEqualTo(now()->addMinute()));
    }
}
