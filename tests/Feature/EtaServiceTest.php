<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Services\EtaService;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesCargoData;
use Tests\TestCase;

class EtaServiceTest extends TestCase
{
    use RefreshDatabase, CreatesCargoData;

    private function assess(?int $lateHours, ?int $lateMinutes = null): array
    {
        $expected = now()->addDays(5)->startOfMinute();
        $eta = $lateHours === null ? null : $expected->copy()->addHours($lateHours)->addMinutes($lateMinutes ?? 0);
        $shipment = $this->shipment(null, ['expected_arrival_at' => $expected, 'estimated_arrival_at' => $eta]);

        return app(EtaService::class)->assess($shipment->fresh());
    }

    public function test_no_estimate_means_on_time(): void
    {
        $r = $this->assess(null);
        $this->assertFalse($r['is_delayed']);
        $this->assertSame('ON_TIME', $r['severity']);
        $this->assertSame(0, $r['delay_minutes']);
    }

    public function test_early_eta_is_on_time(): void
    {
        $r = $this->assess(-4);
        $this->assertFalse($r['is_delayed']);
        $this->assertSame('ON_TIME', $r['severity']);
    }

    public function test_severity_bands_follow_the_brief(): void
    {
        $this->assertSame('LOW', $this->assess(3)['severity']);
        $this->assertSame('LOW', $this->assess(6)['severity'], '6 h exactly is still LOW (0-6).');
        $this->assertSame('MEDIUM', $this->assess(6, 1)['severity'], 'More than 6 h is MEDIUM.');
        $this->assertSame('MEDIUM', $this->assess(24)['severity']);
        $this->assertSame('HIGH', $this->assess(24, 1)['severity'], 'More than 24 h is HIGH.');
        $this->assertSame('HIGH', $this->assess(40)['severity']);
    }

    public function test_threshold_flag_uses_the_configured_hours(): void
    {
        $this->assertFalse($this->assess(12)['exceeds_threshold'], '12 h is not MORE than the 12 h threshold.');
        $this->assertTrue($this->assess(13)['exceeds_threshold']);

        app(SettingService::class)->set('delay_threshold_hours', 18);
        $r = $this->assess(13);
        $this->assertFalse($r['exceeds_threshold']);
        $this->assertSame(18, $r['threshold_hours']);
    }

    public function test_reason_explains_the_values_used(): void
    {
        $r = $this->assess(30);
        $this->assertStringContainsString('30', $r['reason']);
        $this->assertStringContainsString('HIGH', $r['reason']);
        $this->assertStringContainsString('12 h', $r['reason']);
    }

    public function test_late_scopes_match_the_service(): void
    {
        $this->assess(3);
        $this->assess(20);
        $this->assess(null);

        $this->assertSame(2, Shipment::late()->count());
        $this->assertSame(1, Shipment::lateBeyond(12)->count());
    }
}
