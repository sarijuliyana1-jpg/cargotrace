@extends('layouts.app')
@section('title', 'Dashboard')
@section('crumb', 'Dashboard')
@section('content')
@php
    $c = $m['counts'];
    $r = $m['rates'];
    $scenario = config('cargotrace.group_scenario');
    $fmt = fn ($v, $suffix = '') => $v === null ? '—' : $v . $suffix;

    $icons = [
        'box' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M12 2.5 20.5 7v10L12 21.5 3.5 17V7L12 2.5Z"/><path d="m3.8 7.2 8.2 4.6 8.2-4.6M12 11.8v9.5"/></svg>',
        'truck' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M2.5 6.5h11v10h-11zM13.5 10h4l3 3v3.5h-7z"/><circle cx="7" cy="17.5" r="1.8" fill="#fff"/><circle cx="17" cy="17.5" r="1.8" fill="#fff"/></svg>',
        'check' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>',
        'alert' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round" stroke-linecap="round"><path d="M12 3.5 22 20.5H2L12 3.5Z"/><path d="M12 10v4.5M12 17.4v.1"/></svg>',
    ];
    $kpis = [
        ['key' => 'total', 'label' => 'Total shipments', 'value' => $c['total'], 'tone' => 'orange', 'icon' => 'box', 'upIsGood' => true],
        ['key' => 'in_transit', 'label' => 'In transit', 'value' => $c['in_transit'], 'tone' => 'slate', 'icon' => 'truck', 'upIsGood' => true],
        ['key' => 'delivered', 'label' => 'Delivered', 'value' => $c['delivered'], 'tone' => 'green', 'icon' => 'check', 'upIsGood' => true],
        ['key' => 'delayed', 'label' => 'Delayed', 'value' => $c['delayed'], 'tone' => 'red', 'icon' => 'alert', 'upIsGood' => false],
    ];
    $donutMeta = [
        'IN_TRANSIT' => ['In transit', '#7A0F1F'],
        'DELIVERED' => ['Delivered', '#C9A063'],
        'DELAYED' => ['Delayed', '#D6453D'],
        'PREPARING' => ['Preparing', '#CBB8B3'],
    ];
@endphp

<div class="grid kpi-row">
    @foreach ($kpis as $k)
        @php
            $t = $m['trends'][$k['key']];
            $good = $t['direction'] === 0 ? null : (($t['direction'] > 0) === $k['upIsGood']);
            $arrow = $t['direction'] > 0 ? '↑' : ($t['direction'] < 0 ? '↓' : '→');
            $text = $t['percent'] !== null ? ($t['percent'] > 0 ? '+' : '') . $t['percent'] . '%' : ($t['recent'] > 0 ? '+' . $t['recent'] : '0');
        @endphp
        <div class="kpi">
            <span class="kpi-icon {{ $k['tone'] }}">{!! $icons[$k['icon']] !!}</span>
            <div class="kpi-body">
                <div class="kpi-label">{{ __($k['label']) }}</div>
                <div class="kpi-value">{{ number_format($k['value']) }}</div>
            </div>
            <span class="delta {{ $good === null ? 'flat' : ($good ? 'good' : 'bad') }}" title="{{ __('Last 30 days compared with the 30 days before') }}">{{ $arrow }} {{ $text }}</span>
        </div>
    @endforeach
</div>

<div class="grid dash-main">
    <section class="panel donut-panel">
        <div class="panel-head"><h2>{{ __('Shipment status') }}</h2></div>
        <div class="donut-wrap">
            <div class="donut">
                <canvas data-donut="{{ json_encode(['values' => collect($m['donut']['parts'])->pluck('count')->values(), 'colours' => collect($donutMeta)->pluck(1)->values()]) }}" aria-label="{{ __('Shipment status') }}"></canvas>
                <div class="donut-center"><b>{{ number_format($m['donut']['total']) }}</b><span>{{ __('Shipments') }}</span></div>
            </div>
            <ul class="donut-legend">
                @foreach ($donutMeta as $key => [$label, $colour])
                    <li><i style="background: {{ $colour }}"></i><span>{{ __($label) }}</span><b>{{ $m['donut']['parts'][$key]['percent'] }}%</b></li>
                @endforeach
            </ul>
        </div>
        <div class="donut-note muted small">{{ __('Delayed = active shipments whose ETA is later than the expected arrival.') }}</div>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>{{ __('Shipment overview') }}</h2>
            <select class="soft-select" data-overview-range aria-label="{{ __('Period') }}">
                <option value="week">{{ __('This week') }}</option>
                <option value="month" selected>{{ __('This month') }}</option>
                <option value="year">{{ __('This year') }}</option>
            </select>
        </div>
        <div class="overview-box"><canvas data-overview="{{ json_encode($m['overview']) }}" data-label="{{ __('New shipments') }}"></canvas></div>
    </section>
</div>

<section class="panel" style="margin-bottom:8px">
        <div class="panel-head">
            <h2>{{ __('Recent shipments') }}</h2>
            <a class="view-all" href="{{ route('shipments.index') }}">{{ __('View all') }} →</a>
        </div>
        <div class="table-wrap">
            <table class="soft">
                <thead><tr><th>{{ __('Tracking number') }}</th><th>{{ __('Destination') }}</th><th>{{ __('Mode') }}</th><th>{{ __('Status') }}</th><th>{{ __('Estimated delay') }}</th><th>{{ __('Cargo value') }}</th><th>{{ __('Updated') }}</th></tr></thead>
                <tbody>
                @forelse ($m['recent'] as $s)
                    @php $late = ! $s->isDelivered() && $s->estimated_arrival_at && $s->estimated_arrival_at->gt($s->expected_arrival_at); @endphp
                    <tr>
                        <td><a class="ref" href="{{ route('tracking.index', ['q' => $s->shipment_number]) }}">{{ $s->shipment_number }}</a></td>
                        <td>{{ $s->destination->city }}</td>
                        <td><x-mode-badge :mode="$s->transport_mode" /></td>
                        <td><x-pill :value="$late ? 'DELAYED' : $s->current_status" /></td>
                        <td>@if ($s->eta_assessment['is_delayed'])<span class="delay-text">+{{ $s->eta_assessment['delay_label'] }}</span>@else<span class="muted">{{ __('On schedule') }}</span>@endif</td>
                        <td class="num">{{ $s->formattedValue() }}</td>
                        <td class="muted">{{ $s->updated_at->translatedFormat('M j, Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">{{ __('No shipments yet.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

<div class="section-head">
    <h2>{{ __('Performance & attention') }}</h2>
    <p class="muted">{{ __('Live figures calculated from the database.') }}</p>
</div>

<div class="scenario">
    <span><b>{{ $scenario['name'] }}</b> · {{ $scenario['route'] }}</span>
    <span>· {{ __('Delay threshold:') }} <b>{{ $m['threshold'] }} h</b></span>
    <span>· {{ __('Main exception:') }} <b>{{ __(str_replace('_', ' ', $scenario['primary_exception'])) }}</b></span>
    <span>· {{ __('KPI:') }} <b>{{ $scenario['kpi'] }}</b></span>
</div>

<div class="grid stats">
    <div class="card"><div class="stat-top"><span>{{ __('Open exceptions') }}</span></div><div class="stat-value">{{ $c['open_exceptions'] }}</div><div class="stat-note">{{ __('Open or investigating') }}</div></div>
    <div class="card"><div class="stat-top"><span>{{ __('Over delay threshold') }}</span></div><div class="stat-value">{{ $c['over_threshold'] }}</div><div class="stat-note">{{ __(':n over the :h h threshold', ['n' => $c['over_threshold'], 'h' => $m['threshold']]) }}</div></div>
    <div class="card"><div class="stat-top"><span>{{ __('On-time delivery') }}</span></div><div class="stat-value">{{ $fmt($r['on_time_delivery'], '%') }}</div><div class="stat-note">{{ __('Delivered within expected arrival') }}</div></div>
    <div class="card"><div class="stat-top"><span>{{ __('Delay rate') }}</span></div><div class="stat-value">{{ $r['delay'] }}%</div><div class="stat-note">{{ __('Shipments with ETA later than expected') }}</div></div>
    <div class="card"><div class="stat-top"><span>{{ __('Exception rate') }}</span></div><div class="stat-value">{{ $r['exception'] }}%</div><div class="stat-note">{{ __('Shipments with at least one exception') }}</div></div>
    <div class="card"><div class="stat-top"><span>{{ __('Average delay') }}</span></div><div class="stat-value">{{ $fmt($r['avg_delay_hours'], ' h') }}</div><div class="stat-note">{{ __('Across delayed shipments') }}</div></div>
    <div class="card stat-value-card"><div class="stat-top"><span>{{ __('Declared cargo value') }}</span></div>
        @forelse ($m['value_by_currency'] as $row)
            <div class="money-line"><span>{{ $row['currency'] }}</span><b>{{ \App\Support\Money::format($row['total'], $row['currency']) }}</b></div>
        @empty
            <div class="stat-value">—</div>
        @endforelse
        <div class="stat-note">{{ __('Per currency, not converted') }}</div>
    </div>
    <div class="card"><div class="stat-top"><span>{{ __('Avg. exception resolution') }}</span></div><div class="stat-value">{{ $fmt($r['avg_resolution_hours'], ' h') }}</div><div class="stat-note">{{ __('Detected → resolved') }}</div></div>
</div>

<div class="grid chart-grid" style="margin-bottom:16px">
    <div class="panel">
        <div class="panel-head"><h2>{{ __('Shipments by status') }}</h2></div>
        <div class="chart-box"><canvas data-chart="{{ json_encode(['type' => 'doughnut', 'label' => __('Shipments'), 'labels' => array_map(fn ($s) => __(str_replace('_', ' ', $s)), array_keys($m['by_status'])), 'values' => array_values($m['by_status'])]) }}"></canvas></div>
    </div>
    <div class="panel">
        <div class="panel-head"><h2>{{ __('Shipments by carrier') }}</h2></div>
        <div class="chart-box"><canvas data-chart="{{ json_encode(['type' => 'bar', 'label' => __('Shipments'), 'labels' => array_keys($m['by_carrier']), 'values' => array_values($m['by_carrier']), 'colours' => ['#7A0F1F']]) }}"></canvas></div>
    </div>
    <div class="panel">
        <div class="panel-head"><h2>{{ __('Shipments by transport mode') }}</h2></div>
        <div class="chart-box"><canvas data-chart="{{ json_encode(['type' => 'doughnut', 'label' => __('Shipments'), 'labels' => array_map(fn ($k) => __(['SEA' => 'Sea', 'AIR' => 'Air', 'LAND' => 'Land', 'MIXED' => 'Multimodal'][$k]), array_keys($m['by_mode'])), 'values' => array_values($m['by_mode']), 'colours' => ['#7A0F1F', '#D98324', '#2F8F6B', '#6B3F8F']]) }}"></canvas></div>
    </div>
    <div class="panel">
        <div class="panel-head"><h2>{{ __('Exceptions by type') }}</h2></div>
        @if (array_sum($m['exceptions_by_type']) > 0)
            <div class="chart-box"><canvas data-chart="{{ json_encode(['type' => 'bar', 'label' => __('Exceptions'), 'labels' => array_map(fn ($t) => __(str_replace('_', ' ', $t)), array_keys($m['exceptions_by_type'])), 'values' => array_values($m['exceptions_by_type']), 'colours' => ['#D6453D']]) }}"></canvas></div>
        @else
            <p class="muted">{{ __('No exceptions recorded.') }}</p>
        @endif
    </div>
</div>

<section class="panel">
    <div class="panel-head"><h2>{{ __('Needs attention') }}</h2></div>
    <div class="table-wrap">
        <table class="soft">
            <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Route') }}</th><th>{{ __('Delay') }}</th><th>{{ __('Open exceptions') }}</th></tr></thead>
            <tbody>
            @forelse ($m['attention'] as $s)
                <tr>
                    <td><a class="ref" href="{{ route('shipments.show', $s) }}">{{ $s->shipment_number }}</a><div class="muted small">{{ $s->carrier->name }}</div></td>
                    <td>{{ $s->origin->city }} → {{ $s->destination->city }}</td>
                    <td><x-delay-badge :assessment="$s->eta_assessment" /></td>
                    <td>@forelse ($s->exceptions as $e)<x-pill :value="$e->type" /> @empty <span class="muted">—</span> @endforelse</td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">{{ __('Nothing needs attention right now.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
@endpush
