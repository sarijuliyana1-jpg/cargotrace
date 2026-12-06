<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesCargoData;
use Tests\TestCase;

class ShipmentWorkflowTest extends TestCase
{
    use RefreshDatabase, CreatesCargoData;

    public function test_customer_cannot_view_another_customers_shipment(): void
    {
        $owner = $this->customer();
        $other = $this->customer();
        $shipment = $this->shipment($owner);

        $this->actingAs($other)->get(route('shipments.show', $shipment))->assertForbidden();
    }

    public function test_status_transition_rejects_skipping_required_stage(): void
    {
        $shipment = $this->shipment();

        $this->expectException(ValidationException::class);
        app(ShipmentService::class)->changeStatus($shipment, 'IN_TRANSIT', $this->operator());
    }
}
