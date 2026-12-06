<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Services\EtaService;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\CreatesCargoData;
use Tests\TestCase;

class CurrencyAndForecastTest extends TestCase
{
    use CreatesCargoData, RefreshDatabase;

    public function test_money_is_formatted_per_currency_and_language(): void
    {
        $this->assertSame('Rp 1.250.000', Money::format(1250000, 'IDR', 'id'));
        $this->assertSame('Rp 1,250,000', Money::format(1250000, 'IDR', 'en'));
        $this->assertSame('$12,500.50', Money::format(12500.5, 'USD', 'en'));
        $this->assertSame('€7,50', Money::format(7.5, 'EUR', 'id'));
        $this->assertSame('—', Money::format(null, 'IDR', 'en'));
    }

    public function test_shipment_stores_declared_value_and_currency(): void
    {
        $payload = $this->shipmentPayload($this->customer(), ['declared_value' => 15000, 'currency' => 'USD']);

        $this->actingAs($this->operator())->post('/shipments', $payload)->assertRedirect();

        $shipment = Shipment::where('shipment_number', $payload['shipment_number'])->firstOrFail();
        $this->assertSame('USD', $shipment->currency);
        $this->assertSame('$15,000.00', $shipment->formattedValue());
        $this->actingAs($this->operator())->get("/shipments/{$shipment->id}")->assertOk()->assertSee('$15,000.00');
    }

    public function test_unsupported_currency_is_rejected(): void
    {
        $payload = $this->shipmentPayload($this->customer(), ['declared_value' => 10, 'currency' => 'XYZ']);

        $this->actingAs($this->operator())->post('/shipments', $payload)->assertSessionHasErrors('currency');
    }

    public function test_api_exposes_value_currency_and_delay_label(): void
    {
        $shipment = $this->shipment($this->customer(), ['declared_value' => 2500, 'currency' => 'EUR']);

        $this->actingAs($this->operator(), 'sanctum')->getJson("/api/shipments/{$shipment->id}")
            ->assertOk()->assertJsonPath('data.currency', 'EUR')->assertJsonPath('data.declared_value', 2500)->assertJsonStructure(['data' => ['delay' => ['delay_label', 'delay_minutes']]]);
    }

    public function test_delay_is_written_in_readable_units(): void
    {
        $this->assertSame('0 min', EtaService::duration(0));
        $this->assertSame('45 min', EtaService::duration(45));
        $this->assertSame('5 h 30 min', EtaService::duration(330));
        $this->assertSame('8 h', EtaService::duration(480));
        $this->assertSame('2 d 4 h', EtaService::duration(2 * 1440 + 240));
    }

    public function test_weather_endpoint_returns_a_five_day_forecast(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response([
            'current' => ['time' => '2026-12-05T10:00', 'temperature_2m' => 29.4, 'precipitation' => 0.2, 'wind_speed_10m' => 11, 'weather_code' => 61],
            'daily' => [
                'time' => ['2026-12-05', '2026-12-06'], 'weather_code' => [61, 0], 'temperature_2m_max' => [31, 32], 'temperature_2m_min' => [25, 26],
                'precipitation_sum' => [4.2, 0], 'precipitation_probability_max' => [70, 10],
            ],
        ])]);

        $this->actingAs($this->customer())->getJson('/integrations/weather?lat=1.5&lon=103.7')
            ->assertOk()->assertJsonPath('data.condition', 'Rain')->assertJsonPath('data.icon', 'rain')
            ->assertJsonCount(2, 'data.forecast')->assertJsonPath('data.forecast.1.icon', 'sun')->assertJsonPath('data.forecast.0.rain_chance', 70);
    }

    public function test_tracking_page_shows_delay_value_and_weather_cards(): void
    {
        $shipment = $this->shipment($this->customer(), ['shipment_number' => 'SHP-WX-1', 'declared_value' => 900, 'currency' => 'SGD']);

        $this->actingAs($this->operator())->get('/tracking?q=SHP-WX-1')
            ->assertOk()->assertSee('Estimated delay')->assertSee('S$900.00')->assertSee('Weather forecast')->assertSee('data-weather', false);
    }
}
