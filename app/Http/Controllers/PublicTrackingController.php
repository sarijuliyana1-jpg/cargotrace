<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\EtaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicTrackingController extends Controller
{
    public function index(Request $request, EtaService $eta, ShipmentController $shipments): View
    {
        $query = trim((string) $request->query('q', $request->query('tracking', '')));
        $shipment = null;
        $assessment = null;
        $mapPayload = null;

        if ($query !== '') {
            $shipment = Shipment::query()
                ->with([
                    'carrier',
                    'origin',
                    'destination',
                    'legs.origin',
                    'legs.destination',
                    'legs.carrier',
                    'events.location',
                    'events.shipmentLeg',
                    'exceptions' => fn ($q) => $q->where('status', '!=', 'RESOLVED'),
                ])
                ->whereRaw('LOWER(shipment_number) = ?', [mb_strtolower($query)])
                ->orWhereHas('legs', fn ($l) => $l->whereRaw('LOWER(document_number) = ?', [mb_strtolower($query)]))
                ->first();

            if ($shipment) {
                $assessment = $eta->assess($shipment);
                $mapPayload = $shipments->routeMapPayload($shipment);
            }
        }

        $samples = Shipment::query()->orderBy('id')->limit(4)->pluck('shipment_number');

        return view('track.index', [
            'query' => $query,
            'shipment' => $shipment,
            'assessment' => $assessment,
            'mapPayload' => $mapPayload,
            'samples' => $samples,
        ]);
    }
}
