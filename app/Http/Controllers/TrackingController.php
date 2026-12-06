<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTrackingEventRequest;
use App\Models\Shipment;
use App\Services\TrackingService;

/** Adds a tracking event to a shipment (the timeline is append-only). */
class TrackingController extends Controller
{
    public function store(StoreTrackingEventRequest $request, Shipment $shipment, TrackingService $tracking)
    {
        $tracking->addEvent($shipment, $request->validated(), $request->user());

        return back()->with('success', __('Tracking event added to the timeline.'));
    }
}
