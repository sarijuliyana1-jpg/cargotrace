<?php

namespace Tests\Feature;

use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesCargoData;
use Tests\TestCase;

class TrackingPageTest extends TestCase
{
    use CreatesCargoData, RefreshDatabase;

    public function test_guests_cannot_open_the_tracking_page(): void
    {
        $this->get('/tracking')->assertRedirect('/login');
    }

    public function test_search_by_tracking_number_shows_progress_map_and_timeline(): void
    {
        $customer = $this->customer();
        $this->shipment($customer, ['shipment_number' => 'SHP-TRACK-1']);

        $this->actingAs($this->operator())->get('/tracking?q=shp-track-1')
            ->assertOk()->assertSee('SHP-TRACK-1')->assertSee('id="shipment-map"', false)->assertSee('Shipment progress')->assertSee('Tracking timeline');
    }

    public function test_unknown_number_shows_a_friendly_message(): void
    {
        $this->actingAs($this->operator())->get('/tracking?q=NOPE-999')->assertOk()->assertSee('No shipment found');
    }

    public function test_partial_number_lists_matches(): void
    {
        $customer = $this->customer();
        $this->shipment($customer, ['shipment_number' => 'SHP-LIST-1']);
        $this->shipment($customer, ['shipment_number' => 'SHP-LIST-2']);

        $this->actingAs($this->operator())->get('/tracking?q=SHP-LIST')->assertOk()->assertSee('SHP-LIST-1')->assertSee('SHP-LIST-2')->assertSee('2 shipments match');
    }

    public function test_customers_can_only_track_their_own_shipments(): void
    {
        $mine = $this->customer();
        $other = $this->customer('other@example.test');
        $this->shipment($mine, ['shipment_number' => 'SHP-MINE-1']);
        $this->shipment($other, ['shipment_number' => 'SHP-OTHER-1']);

        $this->actingAs($mine)->get('/tracking?q=SHP-MINE-1')->assertOk()->assertSee('Shipment progress');
        $this->actingAs($mine)->get('/tracking?q=SHP-OTHER-1')->assertOk()->assertSee('No shipment found')->assertDontSee('Shipment progress');
    }

    public function test_dashboard_has_the_status_donut_and_overview(): void
    {
        $customer = $this->customer();
        $this->shipment($customer, ['shipment_number' => 'SHP-DASH-1', 'current_status' => Shipment::STATUS_IN_TRANSIT]);

        $this->actingAs($this->admin())->get('/dashboard')
            ->assertOk()->assertSee('data-donut', false)->assertSee('data-overview', false)
            ->assertSee('SHP-DASH-1')->assertDontSee('dash-map', false);
    }
}
