<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\CreatesCargoData;
use Tests\TestCase;

class IntegrationTest extends TestCase
{
    use RefreshDatabase, CreatesCargoData;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    /** Http::fake() stubs stack up, so start from a fresh HTTP factory each time. */
    private function fakeHttp(mixed $stub): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake($stub);
    }

    public function test_weather_success(): void
    {
        $this->fakeHttp(['*open-meteo*' => Http::response(['current' => ['time' => '2026-11-30T10:00', 'temperature_2m' => 29.4, 'precipitation' => 0.2, 'wind_speed_10m' => 12.1]])]);

        $this->actingAs($this->customer())->getJson('/integrations/weather?lat=1.26&lon=103.82')
            ->assertOk()->assertJsonPath('available', true)->assertJsonPath('data.temperature_c', 29.4)->assertJsonStructure(['disclaimer']);
    }

    public function test_weather_handles_provider_error_timeout_and_empty_data(): void
    {
        $user = $this->customer();

        $this->fakeHttp(['*' => Http::response('boom', 500)]);
        $this->actingAs($user)->getJson('/integrations/weather?lat=1&lon=1')->assertStatus(502)->assertJsonPath('available', false);

        Cache::flush();
        $this->fakeHttp(fn () => throw new ConnectionException('timeout'));
        $this->actingAs($user)->getJson('/integrations/weather?lat=2&lon=2')->assertStatus(503)->assertJsonPath('available', false);

        Cache::flush();
        $this->fakeHttp(['*' => Http::response(['current' => []])]);
        $this->actingAs($user)->getJson('/integrations/weather?lat=3&lon=3')->assertStatus(404)->assertJsonPath('available', false);
    }

    public function test_weather_validates_coordinates(): void
    {
        $this->actingAs($this->customer())->getJson('/integrations/weather?lat=999&lon=1')->assertStatus(422);
    }

    public function test_geocoding_success_and_empty_result(): void
    {
        $staff = $this->operator();

        $this->fakeHttp(['*nominatim*' => Http::response([['display_name' => 'Port of Singapore', 'lat' => '1.2644', 'lon' => '103.8222']])]);
        $this->actingAs($staff)->getJson('/integrations/geocode?q=Port of Singapore')->assertOk()->assertJsonPath('results.0.latitude', 1.2644);

        $this->fakeHttp(['*nominatim*' => Http::response([])]);
        $this->actingAs($staff)->getJson('/integrations/geocode?q=Nowhereville')->assertStatus(404)->assertJsonPath('results', []);
    }

    public function test_geocoding_failure_is_reported_without_crashing_and_is_staff_only(): void
    {
        $this->fakeHttp(fn () => throw new ConnectionException('timeout'));

        $this->actingAs($this->operator())->getJson('/integrations/geocode?q=Rotterdam port')->assertStatus(503)->assertJsonPath('available', false);
        $this->actingAs($this->customer())->getJson('/integrations/geocode?q=Rotterdam port')->assertForbidden();
    }

    public function test_saving_a_location_still_works_when_geocoding_is_down(): void
    {
        $this->fakeHttp(fn () => throw new ConnectionException('timeout'));

        $this->actingAs($this->admin())->post('/locations', ['name' => 'Port Z', 'type' => 'PORT', 'city' => 'Zed', 'country' => 'Zedland'])->assertRedirect(route('locations.index'));
        $this->assertDatabaseHas('locations', ['name' => 'Port Z', 'latitude' => null]);
    }

    public function test_saving_a_location_fills_coordinates_from_geocoding(): void
    {
        $this->fakeHttp(['*nominatim*' => Http::response([['display_name' => 'x', 'lat' => '51.9', 'lon' => '4.1']])]);

        $this->actingAs($this->admin())->post('/locations', ['name' => 'Port R', 'type' => 'PORT', 'city' => 'Rotterdam', 'country' => 'Netherlands'])->assertRedirect();
        $this->assertEquals(51.9, \App\Models\Location::where('name', 'Port R')->value('latitude'));
    }

    public function test_zero_coordinates_are_preserved_without_geocoding(): void
    {
        $this->fakeHttp(['*nominatim*' => Http::response([['display_name' => 'Elsewhere', 'lat' => '51.9', 'lon' => '4.1']])]);

        $this->actingAs($this->admin())->post('/locations', [
            'name' => 'Null Island Point', 'type' => 'PORT', 'city' => 'Ocean', 'country' => 'Earth',
            'latitude' => '0', 'longitude' => '0',
        ])->assertRedirect();

        $location = \App\Models\Location::where('name', 'Null Island Point')->firstOrFail();
        $this->assertEquals(0, $location->latitude);
        $this->assertEquals(0, $location->longitude);
    }
}
