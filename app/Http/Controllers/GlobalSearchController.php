<?php

namespace App\Http\Controllers;

use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function shipments(Request $request, ShipmentService $shipments): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $term = trim((string) ($data['q'] ?? ''));
        if (mb_strlen($term) < 2) {
            return response()->json(['results' => []]);
        }

        $results = $shipments->search($request->user(), ['search' => $term])
            ->limit(8)
            ->get()
            ->map(function ($shipment) {
                $mode = $shipment->modeEnum();
                $doc = $shipment->legs->pluck('document_number')->filter()->first();

                return [
                    'id' => $shipment->id,
                    'shipment_number' => $shipment->shipment_number,
                    'customer' => $shipment->customer?->name,
                    'document_number' => $doc,
                    'transport_mode' => $mode->value,
                    'mode_icon' => $mode->icon(),
                    'mode_label' => $mode->label(),
                    'status' => $shipment->current_status,
                    'status_label' => __('cargotrace.statuses.'.$shipment->current_status),
                    'route' => ($shipment->origin?->city ?? '?').' → '.($shipment->destination?->city ?? '?'),
                    'url' => route('shipments.show', $shipment),
                ];
            })
            ->values()
            ->all();

        return response()->json(['results' => $results]);
    }
}
