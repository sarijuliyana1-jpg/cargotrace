@props(['value'])
@php
    $class = match ($value) {
        'DELIVERED', 'RESOLVED', 'ON_TIME' => 'green',
        'IN_TRANSIT' => 'blue',
        'BOOKED', 'PICKED_UP', 'LOW' => 'teal',
        'INVESTIGATING', 'MEDIUM' => 'amber',
        'OPEN', 'HIGH', 'DELAYED' => 'red',
        default => '',
    };
@endphp
<span class="pill {{ $class }}">{{ __(str_replace('_', ' ', $value)) }}</span>
