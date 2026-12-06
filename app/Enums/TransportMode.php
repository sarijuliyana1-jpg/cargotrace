<?php

namespace App\Enums;

enum TransportMode: string
{
    case Sea = 'SEA';
    case Air = 'AIR';
    case Land = 'LAND';
    case Mixed = 'MIXED';

    /** @return list<self> */
    public static function legModes(): array
    {
        return [self::Sea, self::Air, self::Land];
    }

    /** @return list<string> */
    public static function legValues(): array
    {
        return array_map(static fn (self $mode): string => $mode->value, self::legModes());
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $mode): string => $mode->value, self::cases());
    }

    public function label(): string
    {
        $key = "cargotrace.modes.{$this->value}";
        $translated = __($key);

        return $translated === $key ? $this->value : $translated;
    }

    public function icon(): string
    {
        return match ($this) {
            self::Sea => '⚓',
            self::Air => '✈',
            self::Land => '🚚',
            self::Mixed => '⇄',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Sea => '#1D4E6E',
            self::Air => '#B07C22',
            self::Land => '#3F6A4A',
            self::Mixed => '#5A0F1E',
        };
    }

    public function badgeClass(): string
    {
        return strtolower($this->value);
    }

    /** Estimated average cruise speed in km/h for deterministic leg ETA estimation. */
    public function averageSpeedKmh(): float
    {
        return match ($this) {
            self::Sea => 35.0,
            self::Air => 750.0,
            self::Land => 65.0,
            self::Mixed => 55.0,
        };
    }

    /** Default transit lead time in hours when no coordinate distance is available. */
    public function defaultLeadTimeHours(): int
    {
        return match ($this) {
            self::Sea => 240,
            self::Air => 36,
            self::Land => 48,
            self::Mixed => 144,
        };
    }

    /** @return list<string> */
    public function compatibleLocationTypes(): array
    {
        return match ($this) {
            self::Sea => ['PORT', 'CUSTOMS', 'OTHER'],
            self::Air => ['AIRPORT', 'CUSTOMS', 'OTHER'],
            self::Land => ['DEPOT', 'TERMINAL', 'WAREHOUSE', 'BORDER', 'CUSTOMS', 'OTHER'],
            self::Mixed => ['PORT', 'AIRPORT', 'DEPOT', 'TERMINAL', 'WAREHOUSE', 'BORDER', 'CUSTOMS', 'OTHER'],
        };
    }
}
