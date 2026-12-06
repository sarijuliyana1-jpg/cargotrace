<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\EtaService;
use App\Support\ShipmentMap;
use Illuminate\Http\Request;

/** "Tracking" page: look a shipment up by its tracking (shipment) number and follow it on a map and timeline. */
class TrackingPageController extends Controller
{
    public function index(Request $request, EtaService $eta)
    {
        $user = $request->user();
        $query = trim((string) $request->query('q', ''));
        $visible = fn () => Shipment::query()->visibleTo($user);   // customers only ever find their own shipments

        $shipment = null;
        $matches = collect();

        if ($query !== '') {
            $shipment = $visible()->whereRaw('LOWER(shipment_number) = ?', [mb_strtolower($query)])->first();

            if (! $shipment) {
                $like = '%' . addcslashes($query, '%_\\') . '%';
                $matches = $visible()
                    ->where(fn ($w) => $w->where('shipment_number', 'like', $like)
                        ->orWhere('cargo_type', 'like', $like)
                        ->orWhereHas('origin', fn ($l) => $l->where('city', 'like', $like))
                        ->orWhereHas('destination', fn ($l) => $l->where('city', 'like', $like)))
                    ->with(['origin', 'destination', 'carrier'])->latest()->limit(20)->get();

                if ($matches->count() === 1) {
                    $shipment = $matches->first();
                    $matches = collect();
                }
            }
        }

        $data = ['query' => $query, 'shipment' => $shipment, 'matches' => $matches];

        if ($shipment) {
            $shipment->load(['customer', 'carrier', 'origin', 'destination', 'legs.origin', 'legs.destination', 'events.location', 'events.shipmentLeg', 'exceptions']);

            // First time each status was reached, for the progress bar.
            $reached = [];
            foreach ($shipment->events->sortBy('occurred_at') as $event) {
                if ($event->event_type === 'STATUS_UPDATE') {
                    $reached[$event->status] ??= $event->occurred_at;
                }
            }

            $data += [
                'assessment' => $eta->assess($shipment),
                'mapPoints' => ShipmentMap::points($shipment),
                'reached' => $reached,
                'current' => $shipment->currentLocation(),
            ];
        } elseif ($query === '') {
            $data['active'] = $visible()->active()->with(['origin', 'destination', 'carrier'])->latest('updated_at')->limit(8)->get();
        }

        return view('tracking.index', $data);
    }
}
