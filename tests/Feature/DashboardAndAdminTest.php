<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesCargoData;
use Tests\TestCase;

class DashboardAndAdminTest extends TestCase
{
    use RefreshDatabase, CreatesCargoData;

    public function test_dashboard_numbers_come_from_the_database(): void
    {
        $customer = $this->customer();
        $this->shipment($customer, ['current_status' => 'IN_TRANSIT', 'estimated_arrival_at' => now()->addDays(11)->addHours(30), 'expected_arrival_at' => now()->addDays(10)]);
        $this->shipment($customer, ['current_status' => 'DELIVERED', 'expected_arrival_at' => now()->subDay(), 'estimated_arrival_at' => now()->subDays(2)]);
        $this->shipment($customer, ['current_status' => 'DELIVERED', 'expected_arrival_at' => now()->subDays(3), 'estimated_arrival_at' => now()->subDay()]);
        $shipment = $this->shipment($customer, ['current_status' => 'CREATED']);
        $shipment->exceptions()->create(['type' => 'DAMAGED', 'severity' => 'LOW', 'status' => 'OPEN', 'description' => 'x', 'detected_at' => now()]);

        $m = app(DashboardService::class)->metrics($customer);

        $this->assertSame(4, $m['counts']['total']);
        $this->assertSame(1, $m['counts']['in_transit']);
        $this->assertSame(2, $m['counts']['delivered']);
        $this->assertSame(2, $m['counts']['delayed']);
        $this->assertSame(2, $m['counts']['over_threshold'], 'Both late shipments are more than 12 h late.');
        $this->assertSame(1, $m['counts']['open_exceptions']);
        $this->assertSame(50.0, $m['rates']['on_time_delivery']);
        $this->assertSame(25.0, $m['rates']['exception']);
        $this->assertSame(1, $m['by_status']['CREATED']);
    }

    public function test_dashboard_page_renders_for_every_role(): void
    {
        foreach ([$this->admin(), $this->operator(), $this->customer()] as $user) {
            $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Shipment overview');
        }
    }

    public function test_dashboard_for_a_customer_excludes_other_customers_data(): void
    {
        $mine = $this->customer();
        $this->shipment($mine);
        $this->shipment($this->customer());
        $this->shipment($this->customer());

        $this->assertSame(1, app(DashboardService::class)->metrics($mine)['counts']['total']);
        $this->assertSame(3, app(DashboardService::class)->metrics($this->operator())['counts']['total']);
    }

    public function test_admin_only_pages_are_forbidden_for_other_roles(): void
    {
        foreach (['/users', '/audit-logs', '/settings'] as $url) {
            $this->actingAs($this->operator())->get($url)->assertForbidden();
            $this->actingAs($this->customer())->get($url)->assertForbidden();
            $this->actingAs($this->admin())->get($url)->assertOk();
        }
    }

    public function test_only_admin_can_write_carriers_and_locations(): void
    {
        $operator = $this->operator();

        $this->actingAs($operator)->post('/carriers', ['name' => 'X', 'code' => 'XX'])->assertForbidden();
        $this->actingAs($operator)->post('/locations', ['name' => 'X', 'type' => 'PORT', 'city' => 'C', 'country' => 'D'])->assertForbidden();
        $this->actingAs($operator)->get('/carriers')->assertOk();
        $this->actingAs($operator)->get('/locations')->assertOk();
        $this->actingAs($this->customer())->get('/locations')->assertForbidden();

        $this->actingAs($this->admin())->post('/carriers', ['name' => 'NewCarrier', 'code' => 'NC1', 'is_active' => 1])->assertRedirect();
        $this->assertDatabaseHas('carriers', ['code' => 'NC1']);
    }

    public function test_admin_can_create_a_user_with_a_role_and_change_the_delay_threshold(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/users', ['name' => 'New Op', 'email' => 'newop@test.local', 'role' => 'operator', 'password' => 'password123'])->assertRedirect();
        $this->assertSame('operator', User::where('email', 'newop@test.local')->value('role'));

        $this->actingAs($admin)->put('/settings', ['delay_threshold_hours' => 24])->assertRedirect();
        $this->assertSame(24, app(\App\Services\SettingService::class)->delayThresholdHours());
        $this->assertDatabaseHas('audit_logs', ['action' => 'SETTING_UPDATED']);
    }

    public function test_admin_cannot_remove_own_admin_role(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put("/users/{$admin->id}", ['name' => $admin->name, 'role' => 'customer'])->assertSessionHasErrors('role');
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_notifications_are_private_and_can_be_marked_as_read(): void
    {
        $a = $this->customer();
        $b = $this->customer();
        $note = AppNotification::create(['user_id' => $a->id, 'title' => 'T', 'message' => 'M']);

        $this->actingAs($b)->post("/notifications/{$note->id}/read")->assertForbidden();
        $this->actingAs($a)->post("/notifications/{$note->id}/read")->assertRedirect();
        $this->assertNotNull($note->fresh()->read_at);
    }
}
