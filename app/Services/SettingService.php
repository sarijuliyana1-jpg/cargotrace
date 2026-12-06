<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Database\QueryException;

/** Small key/value store so an administrator can change configuration without editing .env. */
class SettingService
{
    private array $cache = [];

    public function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key] ?? $default;
        }

        try {
            $value = Setting::where('key', $key)->value('value');
        } catch (QueryException) {
            return $default;
        }

        $this->cache[$key] = $value;

        return $value ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $stringValue = (string) $value;
        Setting::updateOrCreate(['key' => $key], ['value' => $stringValue]);
        $this->cache[$key] = $stringValue;
    }

    /** Delay threshold in hours: database setting first, then .env / config default. */
    public function delayThresholdHours(): int
    {
        return (int) $this->get('delay_threshold_hours', config('cargotrace.delay_threshold_hours'));
    }
}
