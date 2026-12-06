<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeStatusRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Http\Resources\ShipmentResource;
use App\Http\Resources\TrackingEventResource;
use App\Models\Shipment;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Thin controller: validation lives in Form Requests, rules live in the services. */
class ShipmentApiController extends Controller
{
    private const WITH = ['customer', 'carrier', 'origin', 'destination', 'items', 'legs.origin', 'legs.destination'];

    public function index(Request $request, ShipmentService $shipments)
    {
        $this->authorize('viewAny', Shipment::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:' . implode(',', Shipment::STATUSES)],
            'carrier_id' => ['nullable', 'integer'],
            'transport_mode' => ['nullable', 'in:' . implode(',', Shipment::TRANSPORT_MODES)],
            'origin_location_id' => ['nullable', 'integer'],
            'destination_location_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', Rule::when($request->filled('from'), 'after_or_equal:from')],
            'delay' => ['nullable', 'in:late,over_threshold,on_time'],
            'sort' => ['nullable', 'string', 'max:40'],
            'dir' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return ShipmentResource::collection(
            $shipments->search($request->user(), $filters)->paginate($filters['per_page'] ?? 15)->withQueryString()
        );
    }

    public function store(StoreShipmentRequest $request, ShipmentService $shipments)
    {
        $shipment = $shipments->create($request->validated(), $request->user());

        return (new ShipmentResource($shipment->load(self::WITH)))->response()->setStatusCode(201);
    }

    public function show(Shipment $shipment)
    {
        $this->authorize('view', $shipment);

        return new ShipmentResource($shipment->load([...self::WITH, 'events.location', 'events.shipmentLeg', 'exceptions']));
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment, ShipmentService $shipments)
    {
        return new ShipmentResource($shipments->update($shipment, $request->validated(), $request->user())->load(self::WITH));
    }

    public function destroy(Request $request, Shipment $shipment, ShipmentService $shipments)
    {
        $this->authorize('delete', $shipment);
        $shipments->delete($shipment, $request->user());

        return response()->noContent();
    }

    public function tracking(Request $request, Shipment $shipment)
    {
        $this->authorize('view', $shipment);
        $filters = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        return TrackingEventResource::collection(
            $shipment->events()->with(['location', 'shipmentLeg'])->paginate($filters['per_page'] ?? 30)
        );
    }

    public function addTracking(StoreTrackingEventRequest $request, Shipment $shipment, TrackingService $tracking)
    {
        $event = $tracking->addEvent($shipment, $request->validated(), $request->user());

        return (new TrackingEventResource($event->load(['location', 'shipmentLeg'])))->response()->setStatusCode(201);
    }

    public function changeStatus(ChangeStatusRequest $request, Shipment $shipment, ShipmentService $shipments)
    {
        $event = $shipments->changeStatus($shipment, $request->validated('status'), $request->user(), $request->validated());

        return (new TrackingEventResource($event->load(['location', 'shipmentLeg'])))->response()->setStatusCode(200);
    }
}
