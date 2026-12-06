@props(['mode'])
@php
    $mode = strtoupper((string) $mode);
    $icon = match ($mode) { 'AIR' => 'plane', 'LAND' => 'truck', 'MIXED' => 'layers', default => 'ship' };
    $label = match ($mode) { 'AIR' => 'Air', 'LAND' => 'Land', 'MIXED' => 'Multimodal', default => 'Sea' };
@endphp
<span class="transport-badge {{ strtolower($mode) }}"><x-icon :name="$icon" :size="13" /> {{ __($label) }}</span>
