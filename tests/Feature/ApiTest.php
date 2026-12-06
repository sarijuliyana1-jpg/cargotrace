<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesCargoData;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase, CreatesCargoData;

    public function test_api_shipment_routes_do_not_override_web_route_names(): void
    {
        $this->assertSame('/shipments', route('shipments.index', [], false));
        $this->assertSame('/api/shipments', route('api.shipments.index', [], false));
    }

    public function test_register_always_creates_a_customer_even_if_role_is_sent(): void
    {
        $this->postJson('/api/register', ['name' => 'Eve', 'email' => 'eve@test.local', 'password' => 'password123', 'password_confirmation' => 'password123', 'role' => 'admin'])
            ->assertCreated()->assertJsonStructure(['token', 'token_type', 'user'])->assertJsonPath('user.role', 'customer');
    }

    public function test_login_returns_a_token_and_invalid_login_returns_422(): void
    {
        $this->makeUser(User::ROLE_OPERATOR, ['email' => 'api@test.local', 'password' => 'secret-pass']);

        $this->postJson('/api/login', ['email' => 'api@test.local', 'password' => 'secret-pass'])->assertOk()->assertJsonStructure(['token']);
        $this->postJson('/api/login', ['email' => 'api@test.local', 'password' => 'nope'])->assertStatus(422)->assertJsonStructure(['message', 'errors' => ['email']]);
    }

    public function test_protected_endpoints_return_401_without_a_token(): void
    {
        $this->getJson('/api/shipments')->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_token_works_end_to_end_and_logout_revokes_it(): void
    {
        $this->makeUser(User::ROLE_OPERATOR, ['email' => 'api@test.local', 'password' => 'secret-pass']);
        $token = $this->postJson('/api/login', ['email' => 'api@test.local', 'password' => 'secret-pass'])->json('token');

        $this->withToken($token)->getJson('/api/user')->assertOk()->assertJsonPath('data.email', 'api@test.local');
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_shipment_crud_with_status_codes(): void
    {
        $customer = $this->customer();
        Sanctum::actingAs($this->operator());
        $payload = $this->shipmentPayload($customer);

        $id = $this->postJson('/api/shipments', $payload)->assertCreated()->assertJsonPath('data.status', 'CREATED')->json('data.id');
        $this->getJson("/api/shipments/{$id}")->assertOk()->assertJsonPath('data.shipment_number', $payload['shipment_number'])->assertJsonStructure(['data' => ['delay' => ['reason', 'severity']]]);
        $this->patchJson("/api/shipments/{$id}", ['cargo_type' => 'Machinery'])->assertOk()->assertJsonPath('data.cargo_type', 'Machinery');
        $this->putJson("/api/shipments/{$id}", ['cargo_type' => 'Only this'])->assertStatus(422);
        $this->deleteJson("/api/shipments/{$id}")->assertForbidden();

        Sanctum::actingAs($this->admin());
        $this->deleteJson("/api/shipments/{$id}")->assertNoContent();
        $this->getJson("/api/shipments/{$id}")->assertNotFound()->assertJsonPath('message', 'Resource not found.');
    }

    public function test_validation_errors_use_one_consistent_422_format(): void
    {
        Sanctum::actingAs($this->operator());

        $this->postJson('/api/shipments', [])->assertStatus(422)->assertJsonStructure(['message', 'errors' => ['shipment_number', 'customer_id']]);
    }

    public function test_customer_cannot_read_or_change_other_customers_data_via_api(): void
    {
        $mine = $this->customer();
        $other = $this->shipment($this->customer());
        $own = $this->shipment($mine);
        Sanctum::actingAs($mine);

        $this->getJson("/api/shipments/{$other->id}")->assertForbidden()->assertJsonPath('message', 'This action is unauthorized.');
        $this->getJson("/api/shipments/{$other->id}/tracking")->assertForbidden();
        $this->getJson("/api/shipments/{$other->id}/exceptions")->assertForbidden();
        $this->postJson("/api/shipments/{$own->id}/tracking", ['event_type' => 'NOTE', 'occurred_at' => now()->subHour()->toDateTimeString(), 'description' => 'x'])->assertForbidden();
        $this->postJson('/api/shipments', $this->shipmentPayload($mine))->assertForbidden();
        $this->getJson('/api/shipments')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_list_is_paginated_filtered_and_sorted(): void
    {
        $customer = $this->customer();
        foreach (range(1, 5) as $i) $this->shipment($customer, ['shipment_number' => "API-{$i}", 'current_status' => $i === 5 ? 'BOOKED' : 'CREATED']);
        Sanctum::actingAs($this->operator());

        $this->getJson('/api/shipments?per_page=2')->assertOk()->assertJsonCount(2, 'data')->assertJsonStructure(['data', 'links', 'meta' => ['total', 'current_page']])->assertJsonPath('meta.total', 5);
        $this->getJson('/api/shipments?status=BOOKED')->assertJsonCount(1, 'data')->assertJsonPath('data.0.shipment_number', 'API-5');
        $this->getJson('/api/shipments?sort=shipment_number&dir=asc')->assertJsonPath('data.0.shipment_number', 'API-1');
        $this->getJson('/api/shipments?per_page=500')->assertStatus(422);
    }

    public function test_tracking_endpoints_and_status_transition_rules(): void
    {
        $shipment = $this->shipment(null, ['current_status' => 'BOOKED']);
        Sanctum::actingAs($this->operator());

        $this->postJson("/api/shipments/{$shipment->id}/status", ['status' => 'DELIVERED'])->assertStatus(422)->assertJsonStructure(['errors' => ['status']]);
        $this->postJson("/api/shipments/{$shipment->id}/status", ['status' => 'PICKED_UP', 'occurred_at' => now()->subHours(2)->toDateTimeString()])->assertOk()->assertJsonPath('data.status', 'PICKED_UP');
        $this->postJson("/api/shipments/{$shipment->id}/tracking", ['event_type' => 'LOCATION_UPDATE', 'occurred_at' => now()->subMinute()->toDateTimeString(), 'description' => 'At gate'])->assertCreated();
        $this->postJson("/api/shipments/{$shipment->id}/tracking", ['event_type' => 'LOCATION_UPDATE', 'occurred_at' => now()->subDays(9)->toDateTimeString(), 'description' => 'Too old'])->assertStatus(422);
        $this->getJson("/api/shipments/{$shipment->id}/tracking")->assertOk()->assertJsonCount(2, 'data');
        $this->getJson("/api/shipments/{$shipment->id}/tracking?per_page=0")->assertStatus(422);
        $this->getJson("/api/shipments/{$shipment->id}/tracking?per_page=101")->assertStatus(422);
    }

    public function test_exception_endpoints(): void
    {
        $shipment = $this->shipment();
        Sanctum::actingAs($this->operator());

        $id = $this->postJson("/api/shipments/{$shipment->id}/exceptions", ['type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'description' => 'Held'])->assertCreated()->json('data.id');
        $this->getJson("/api/shipments/{$shipment->id}/exceptions")->assertOk()->assertJsonCount(1, 'data');
        $this->patchJson("/api/exceptions/{$id}", ['status' => 'RESOLVED'])->assertOk()->assertJsonPath('data.status', 'RESOLVED');
        $this->patchJson("/api/exceptions/{$id}", ['status' => 'OPEN'])->assertStatus(422);
    }

    public function test_carriers_and_locations_endpoints_respect_roles(): void
    {
        Sanctum::actingAs($this->operator());
        $this->postJson('/api/carriers', ['name' => 'X', 'code' => 'X1'])->assertForbidden();
        $this->postJson('/api/locations', ['name' => 'X', 'type' => 'PORT', 'city' => 'C', 'country' => 'D'])->assertForbidden();
        $this->getJson('/api/carriers')->assertOk();
        $this->getJson('/api/locations')->assertOk();

        Sanctum::actingAs($this->admin());
        $this->postJson('/api/carriers', ['name' => 'Y', 'code' => 'Y1'])->assertCreated()->assertJsonPath('data.code', 'Y1');
        $this->postJson('/api/carriers', ['name' => 'Y2', 'code' => 'Y1'])->assertStatus(422);
        $this->postJson('/api/locations', ['name' => 'Z', 'type' => 'PORT', 'city' => 'C', 'country' => 'D', 'latitude' => 1.5, 'longitude' => 2.5])->assertCreated();
    }

    public function test_server_errors_never_leak_stack_traces(): void
    {
        Sanctum::actingAs($this->operator());
        \Illuminate\Support\Facades\Route::middleware('api')->get('/api/_boom', fn () => throw new \RuntimeException('secret internals'));

        $this->getJson('/api/_boom')->assertStatus(500)->assertExactJson(['message' => 'Server error.']);
    }
}
