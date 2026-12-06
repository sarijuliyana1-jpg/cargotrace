<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use Carbon\Carbon;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Every number on the dashboard is calculated from the database (nothing is hard-coded). */
class DashboardService
{
    public function __construct(
        private readonly EtaService $eta,
        private readonly SettingService $settings,
    ) {}

    public function metrics(User $user): array
    {
        $shipments = fn () => Shipment::query()->visibleTo($user);
        $exceptions = fn () => ShipmentException::query()
            ->whereHas('shipment', fn ($s) => $s->visibleTo($user));

        $threshold = $this->settings->delayThresholdHours();
        $total = $shipments()->count();
        $delivered = $shipments()->where('current_status', Shipment::STATUS_DELIVERED)->count();

        // For DELIVERED shipments estimated_arrival_at holds the actual arrival time.
        $deliveredOnTime = $shipments()->where('current_status', Shipment::STATUS_DELIVERED)
            ->where(fn ($q) => $q->whereNull('estimated_arrival_at')
                ->orWhereColumn('estimated_arrival_at', '<=', 'expected_arrival_at'))
            ->count();

        $late = $shipments()->late()->count();
        $withException = $shipments()->whereHas('exceptions')->count();

        $lateShipments = $shipments()->late()->get(['expected_arrival_at', 'estimated_arrival_at']);
        $avgDelay = $lateShipments->isEmpty() ? null : round(
            $lateShipments->avg(fn ($s) => $s->expected_arrival_at->diffInMinutes($s->estimated_arrival_at, true)) / 60, 1
        );

        $resolved = $exceptions()->where('status', 'RESOLVED')->whereNotNull('resolved_at')->get(['detected_at', 'resolved_at']);
        $avgResolution = $resolved->isEmpty() ? null : round(
            $resolved->avg(fn ($e) => $e->detected_at->diffInMinutes($e->resolved_at, true)) / 60, 1
        );

        return [
            'threshold' => $threshold,
            'counts' => [
                'total' => $total,
                'in_transit' => $shipments()->where('current_status', Shipment::STATUS_IN_TRANSIT)->count(),
                'delivered' => $delivered,
                'delayed' => $late,
                'over_threshold' => $shipments()->lateBeyond($threshold)->count(),
                'open_exceptions' => $exceptions()->where('status', '!=', 'RESOLVED')->count(),
            ],
            'rates' => [
                'on_time_delivery' => $delivered ? round($deliveredOnTime / $delivered * 100, 1) : null,
                'delay' => $total ? round($late / $total * 100, 1) : 0.0,
                'exception' => $total ? round($withException / $total * 100, 1) : 0.0,
                'avg_delay_hours' => $avgDelay,
                'avg_resolution_hours' => $avgResolution,
            ],
            'by_status' => $this->byStatus($user),
            'by_carrier' => $this->byCarrier($user),
            'by_mode' => $this->byMode($user),
            'exceptions_by_type' => $exceptions()->select('type', DB::raw('COUNT(*) as total'))->groupBy('type')->pluck('total', 'type')->all(),
            'donut' => $this->donut($user),
            'value_by_currency' => $this->valueByCurrency($user),
            'trends' => $this->trends($user),
            'overview' => $this->overview($user),
            'attention' => $this->attention($user),
            'recent' => $this->recent($user),
        ];
    }

    /**
     * The 5 most recently updated shipments. The newest shipment of every transport mode (sea, air, land,
     * multimodal) is always included so air cargo is not hidden behind sea shipments; the rest is filled with
     * the next most recently updated ones. The list is shown newest first.
     */
    private function recent(User $user, int $limit = 5)
    {
        $base = fn () => Shipment::query()->visibleTo($user)->with(['carrier', 'origin', 'destination'])
            ->orderByDesc('updated_at')->orderByDesc('id');

        $picked = collect(Shipment::TRANSPORT_MODES)
            ->map(fn ($mode) => $base()->where('transport_mode', $mode)->first())
            ->filter()
            ->sortByDesc(fn ($s) => $s->updated_at->getTimestamp())
            ->take($limit);

        if ($picked->count() < $limit) {
            $picked = $picked->concat(
                $base()->whereNotIn('id', $picked->pluck('id'))->limit($limit - $picked->count())->get()
            );
        }

        return $picked
            ->sortByDesc(fn ($s) => $s->updated_at->getTimestamp())
            ->values()
            ->each(fn ($s) => $s->eta_assessment = $this->eta->assess($s));
    }

    /** Sum of the declared cargo value per currency (never converted between currencies), largest first. */
    private function valueByCurrency(User $user): array
    {
        return Shipment::query()->visibleTo($user)->whereNotNull('declared_value')
            ->select('currency', DB::raw('SUM(declared_value) as total'), DB::raw('COUNT(*) as shipments'))
            ->groupBy('currency')->orderByDesc('total')->limit(4)->get()
            ->map(fn ($r) => ['currency' => $r->currency, 'total' => (float) $r->total, 'shipments' => (int) $r->shipments])->all();
    }

    /** Status mix for the donut: delivered, delayed (late and not delivered), in transit on time, still being prepared. */
    private function donut(User $user): array
    {
        $q = fn () => Shipment::query()->visibleTo($user);

        $delivered = $q()->where('current_status', Shipment::STATUS_DELIVERED)->count();
        $active = $q()->active()->count();
        $inTransit = $q()->active()->where('current_status', Shipment::STATUS_IN_TRANSIT)->count();
        $late = $q()->active()->late()->count();
        $lateInTransit = $q()->active()->late()->where('current_status', Shipment::STATUS_IN_TRANSIT)->count();

        $parts = [
            'IN_TRANSIT' => $inTransit - $lateInTransit,
            'DELIVERED' => $delivered,
            'DELAYED' => $late,
            'PREPARING' => ($active - $inTransit) - ($late - $lateInTransit),
        ];
        $total = array_sum($parts);

        return [
            'total' => $total,
            'parts' => collect($parts)->map(fn ($n) => ['count' => $n, 'percent' => $total ? round($n / $total * 100) : 0])->all(),
        ];
    }

    /**
     * Change of each headline number: last 30 days compared with the 30 days before.
     * "percent" is null when the earlier period had nothing to compare with; "recent" is then the plain count.
     */
    private function trends(User $user): array
    {
        $now = now();
        $windows = [[$now->copy()->subDays(30), $now], [$now->copy()->subDays(60), $now->copy()->subDays(30)]];

        $created = fn ($from, $to) => Shipment::query()->visibleTo($user)->whereBetween('created_at', [$from, $to]);
        $events = fn ($status, $from, $to) => TrackingEvent::query()
            ->whereHas('shipment', fn ($s) => $s->visibleTo($user))
            ->where('status', $status)->where('event_type', 'STATUS_UPDATE')->whereBetween('occurred_at', [$from, $to])
            ->distinct()->count('shipment_id');

        $series = [
            'total' => fn ($f, $t) => $created($f, $t)->count(),
            'in_transit' => fn ($f, $t) => $events(Shipment::STATUS_IN_TRANSIT, $f, $t),
            'delivered' => fn ($f, $t) => $events(Shipment::STATUS_DELIVERED, $f, $t),
            'delayed' => fn ($f, $t) => $created($f, $t)->late()->count(),
        ];

        return collect($series)->map(function ($count, $key) use ($windows) {
            $recent = $count(...$windows[0]);
            $before = $count(...$windows[1]);

            return [
                'recent' => $recent,
                'percent' => $before > 0 ? (int) round(($recent - $before) / $before * 100) : null,
                'direction' => $recent <=> $before,
            ];
        })->all();
    }

    /** New shipments per period for the "Shipment overview" bar chart: week (daily), month (5-day buckets), year (monthly). */
    private function overview(User $user): array
    {
        $dates = Shipment::query()->visibleTo($user)
            ->where('created_at', '>=', now()->subYear()->startOfMonth())
            ->pluck('created_at')->map(fn ($d) => Carbon::parse($d));

        $count = fn (Carbon $from, Carbon $to) => $dates->filter(fn ($d) => $d->gte($from) && $d->lt($to))->count();
        $today = now()->startOfDay();

        $week = collect(range(6, 0))->map(fn ($i) => [$today->copy()->subDays($i)->translatedFormat('D d'), $count($today->copy()->subDays($i), $today->copy()->subDays($i)->addDay())]);
        $month = collect(range(0, 5))->map(function ($b) use ($today, $count) {
            $from = $today->copy()->subDays(29)->addDays($b * 5);
            return [$from->translatedFormat('M j'), $count($from, $from->copy()->addDays(5))];
        });
        $year = collect(range(11, 0))->map(function ($i) use ($count) {
            $from = now()->startOfMonth()->subMonths($i);
            return [$from->translatedFormat('M'), $count($from, $from->copy()->addMonth())];
        });

        $pack = fn ($rows) => ['labels' => $rows->pluck(0)->all(), 'values' => $rows->pluck(1)->all()];

        return ['week' => $pack($week), 'month' => $pack($month), 'year' => $pack($year)];
    }

    private function byStatus(User $user): array
    {
        $rows = Shipment::query()->visibleTo($user)->select('current_status', DB::raw('COUNT(*) as total'))
            ->groupBy('current_status')->pluck('total', 'current_status');

        return collect(Shipment::STATUSES)->mapWithKeys(fn ($s) => [$s => (int) ($rows[$s] ?? 0)])->all();
    }

    private function byMode(User $user): array
    {
        $rows = Shipment::query()->visibleTo($user)->select('transport_mode', DB::raw('COUNT(*) as total'))
            ->groupBy('transport_mode')->pluck('total', 'transport_mode');

        return collect(Shipment::TRANSPORT_MODES)->mapWithKeys(fn ($m) => [$m => (int) ($rows[$m] ?? 0)])->all();
    }

    private function byCarrier(User $user): array
    {
        return Shipment::query()->visibleTo($user)
            ->join('carriers', 'carriers.id', '=', 'shipments.carrier_id')
            ->select('carriers.name', DB::raw('COUNT(*) as total'))
            ->groupBy('carriers.name')->orderByDesc('total')
            ->pluck('total', 'name')->all();
    }

    /** Active shipments that are late or have an open exception, worst first: what an operator should handle next. */
    private function attention(User $user)
    {
        return Shipment::query()->visibleTo($user)->active()
            ->where(fn ($q) => $q->late()->orWhereHas('exceptions', fn ($e) => $e->where('status', '!=', 'RESOLVED')))
            ->with(['carrier', 'origin', 'destination', 'exceptions' => fn ($e) => $e->where('status', '!=', 'RESOLVED')])
            ->get()
            ->map(function (Shipment $s) {
                $s->eta_assessment = $this->eta->assess($s);
                return $s;
            })
            ->sortByDesc(fn ($s) => $s->eta_assessment['delay_minutes'])
            ->take(6)
            ->values();
    }
}
