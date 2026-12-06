<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Deterministic ETA / delay rules (no AI/ML).
 *
 *  - ETA = estimated_arrival_at, or expected_arrival_at when no estimate exists.
 *  - The shipment is DELAYED when ETA > expected arrival.
 *  - Severity by hours late:  0-6 h LOW,  >6-24 h MEDIUM,  >24 h HIGH.
 *  - "Exceeds threshold" when hours late > the group's delay threshold (default 12 h, configurable).
 */
class EtaService
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
    ) {}

    public function assess(Shipment $shipment): array
    {
        $expected = $shipment->expected_arrival_at;
        $eta = $shipment->estimated_arrival_at ?? $expected;
        $threshold = $this->settings->delayThresholdHours();

        $minutes = $eta->greaterThan($expected) ? (int) round($expected->diffInMinutes($eta, true)) : 0;
        $hours = round($minutes / 60, 1);
        $bands = config('cargotrace.severity_bands');

        $severity = match (true) {
            $minutes <= 0 => 'ON_TIME',
            $minutes <= $bands['low_max'] * 60 => 'LOW',
            $minutes <= $bands['medium_max'] * 60 => 'MEDIUM',
            default => 'HIGH',
        };

        $exceeds = $minutes > $threshold * 60;

        return [
            'is_delayed' => $minutes > 0,
            'delay_minutes' => $minutes,
            'delay_hours' => $hours,
            'delay_label' => self::duration($minutes),
            'severity' => $severity,
            'threshold_hours' => $threshold,
            'exceeds_threshold' => $exceeds,
            'eta' => $eta,
            'expected_arrival' => $expected,
            'reason' => $this->reason($minutes, $hours, $severity, $threshold, $exceeds, $eta, $expected),
        ];
    }

    /** "45 min", "5 h 30 min" or "2 d 4 h": a delay in the unit people actually read. */
    public static function duration(int $minutes): string
    {
        if ($minutes <= 0) {
            return '0 min';
        }
        if ($minutes < 60) {
            return $minutes . ' min';
        }
        if ($minutes < 1440) {
            $m = $minutes % 60;
            return intdiv($minutes, 60) . ' h' . ($m ? " {$m} min" : '');
        }
        $h = intdiv($minutes % 1440, 60);

        return intdiv($minutes, 1440) . ' d' . ($h ? " {$h} h" : '');
    }

    /** Update the latest ETA, audit it, and notify when the delay situation gets worse. */
    public function updateEta(Shipment $shipment, ?CarbonInterface $eta, ?User $actor = null): array
    {
        $before = $this->assess($shipment);
        $old = $shipment->estimated_arrival_at;

        $shipment->update(['estimated_arrival_at' => $eta]);
        $after = $this->assess($shipment->fresh());

        $this->audit->record('ETA_UPDATED', 'Shipment', $shipment->id, [
            'from' => $old?->toDateTimeString(),
            'to' => $eta?->toDateTimeString(),
            'delay_hours' => $after['delay_hours'],
            'severity' => $after['severity'],
        ], $actor);

        $becameLate = !$before['is_delayed'] && $after['is_delayed'];
        $crossedThreshold = !$before['exceeds_threshold'] && $after['exceeds_threshold'];

        if ($becameLate || $crossedThreshold) {
            $this->notifications->forShipment(
                $shipment,
                "Shipment {$shipment->shipment_number} is delayed",
                $after['reason'],
                $actor,
            );
        }

        return $after;
    }

    private function reason(int $minutes, float $hours, string $severity, int $threshold, bool $exceeds, CarbonInterface $eta, CarbonInterface $expected): string
    {
        $fmt = 'd M Y H:i';

        if ($minutes <= 0) {
            return __('On time: ETA :eta is not later than the expected arrival :expected.', [
                'eta' => $eta->translatedFormat($fmt), 'expected' => $expected->translatedFormat($fmt),
            ]);
        }

        $text = __('ETA :eta is :hours h later than the expected arrival :expected (severity :severity).', [
            'eta' => $eta->translatedFormat($fmt), 'hours' => $hours, 'expected' => $expected->translatedFormat($fmt), 'severity' => __($severity),
        ]);

        return $text . ' ' . ($exceeds
            ? __('It exceeds the :threshold h delay threshold.', ['threshold' => $threshold])
            : __('It is within the :threshold h delay threshold.', ['threshold' => $threshold]));
    }
}
