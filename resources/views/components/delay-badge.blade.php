@props(['assessment', 'delivered' => false])
@if (! $assessment['is_delayed'])
    <span class="pill green">{{ $delivered ? __('Delivered on time') : __('On time') }}</span>
@else
    <span class="pill {{ $assessment['severity'] === 'HIGH' ? 'red' : ($assessment['severity'] === 'MEDIUM' ? 'amber' : 'teal') }}">
        {{ $delivered ? __('Delivered late') : __('Delayed') }} +{{ $assessment['delay_label'] }} · {{ __($assessment['severity']) }}
    </span>
    @if ($assessment['exceeds_threshold'])
        <span class="pill outline-red">&gt; {{ $assessment['threshold_hours'] }} h {{ __('threshold') }}</span>
    @endif
@endif
