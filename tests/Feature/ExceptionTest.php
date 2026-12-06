<?php

namespace Tests\Feature;

use App\Models\ShipmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesCargoData;
use Tests\TestCase;

class ExceptionTest extends TestCase
{
    use RefreshDatabase, CreatesCargoData;

    public function test_operator_can_report_an_exception_and_stakeholders_are_notified(): void
    {
        $customer = $this->customer();
        $shipment = $this->shipment($customer, ['current_status' => 'IN_TRANSIT']);

        $this->actingAs($this->operator())->post("/shipments/{$shipment->id}/exceptions", [
            'type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'description' => 'Missing invoice',
        ])->assertSessionHasNoErrors();

        $exception = ShipmentException::firstOrFail();
        $this->assertSame('OPEN', $exception->status);
        $this->assertNotNull($exception->detected_at);
        $this->assertNull($exception->resolved_at);
        $this->assertDatabaseHas('app_notifications', ['user_id' => $customer->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'EXCEPTION_CREATED']);
    }

    public function test_invalid_type_or_severity_is_rejected(): void
    {
        $shipment = $this->shipment();

        $this->actingAs($this->operator())->post("/shipments/{$shipment->id}/exceptions", ['type' => 'ALIENS', 'severity' => 'EXTREME', 'description' => 'x'])
            ->assertSessionHasErrors(['type', 'severity']);
    }

    public function test_resolving_sets_resolved_at_and_resolved_is_terminal(): void
    {
        $shipment = $this->shipment(null, ['current_status' => 'IN_TRANSIT']);
        $operator = $this->operator();
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/exceptions", ['type' => 'DAMAGED', 'severity' => 'LOW', 'description' => 'Dent']);
        $exception = ShipmentException::firstOrFail();

        $this->actingAs($operator)->patch("/exceptions/{$exception->id}", ['status' => 'INVESTIGATING'])->assertSessionHasNoErrors();
        $this->assertNull($exception->fresh()->resolved_at);

        $this->actingAs($operator)->patch("/exceptions/{$exception->id}", ['status' => 'RESOLVED'])->assertSessionHasNoErrors();
        $this->assertNotNull($exception->fresh()->resolved_at);

        $this->actingAs($operator)->patch("/exceptions/{$exception->id}", ['status' => 'OPEN'])->assertSessionHasErrors('status');
        $this->assertSame('RESOLVED', $exception->fresh()->status);
    }

    public function test_customer_cannot_manage_exceptions_but_sees_own_in_the_list(): void
    {
        $customer = $this->customer();
        $shipment = $this->shipment($customer);
        $other = $this->shipment($this->customer());
        $mine = $shipment->exceptions()->create(['type' => 'DAMAGED', 'severity' => 'LOW', 'status' => 'OPEN', 'description' => 'MINE-EXC', 'detected_at' => now()]);
        $theirs = $other->exceptions()->create(['type' => 'MISROUTED', 'severity' => 'LOW', 'status' => 'OPEN', 'description' => 'THEIR-EXC', 'detected_at' => now()]);

        $this->actingAs($customer)->post("/shipments/{$shipment->id}/exceptions", ['type' => 'DAMAGED', 'severity' => 'LOW', 'description' => 'x'])->assertForbidden();
        $this->actingAs($customer)->patch("/exceptions/{$mine->id}", ['status' => 'RESOLVED'])->assertForbidden();
        $this->actingAs($customer)->get('/exceptions')->assertOk()->assertSee('MINE-EXC')->assertDontSee('THEIR-EXC');
    }
}
