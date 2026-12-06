<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangeStatusRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Support\ShipmentMap;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ShipmentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Shipment pages: list, create, show, edit, delete and status change. Business rules live in ShipmentService. */
class ShipmentController extends Controller
{
    public function index(Request $request, ShipmentService $shipments, EtaService $eta)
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
        ]);

        $list = $shipments->search($request->user(), $filters)->paginate(10)->withQueryString();
        $list->getCollection()->each(fn (Shipment $s) => $s->eta_assessment = $eta->assess($s));

        return view('shipments.index', [
            'shipments' => $list,
            'carriers' => Carrier::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        $this->authorize('create', Shipment::class);

        return view('shipments.create', $this->formData());
    }

    public function store(StoreShipmentRequest $request, ShipmentService $shipments)
    {
        $shipment = $shipments->create($request->validated(), $request->user());

        return redirect()->route('shipments.show', $shipment)->with('success', __('Shipment created.'));
    }

    public function show(Shipment $shipment, EtaService $eta, ShipmentService $service)
    {
        $this->authorize('view', $shipment);
        $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items', 'legs.origin', 'legs.destination', 'events.location', 'events.creator', 'events.shipmentLeg', 'exceptions']);

        return view('shipments.show', [
            'shipment' => $shipment,
            'assessment' => $eta->assess($shipment),
            'nextStatuses' => $service->allowedTransitions($shipment->current_status),
            'mapPoints' => ShipmentMap::points($shipment),
            'locations' => Location::orderBy('name')->get(),
            'eventTypes' => TrackingEvent::MANUAL_TYPES,
        ]);
    }

    public function edit(Shipment $shipment)
    {
        $this->authorize('update', $shipment);
        $shipment->load(['items', 'legs']);

        return view('shipments.edit', $this->formData($shipment) + ['shipment' => $shipment]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment, ShipmentService $shipments)
    {
        $shipments->update($shipment, $request->validated(), $request->user());

        return redirect()->route('shipments.show', $shipment)->with('success', __('Shipment updated.'));
    }

    public function destroy(Request $request, Shipment $shipment, ShipmentService $shipments)
    {
        $this->authorize('delete', $shipment);
        $shipments->delete($shipment, $request->user());

        return redirect()->route('shipments.index')->with('success', __('Shipment deleted.'));
    }

    public function status(ChangeStatusRequest $request, Shipment $shipment, ShipmentService $shipments)
    {
        $shipments->changeStatus($shipment, $request->validated('status'), $request->user(), $request->validated());

        return back()->with('success', __('Shipment status updated.'));
    }

    private function formData(?Shipment $shipment = null): array
    {
        return [
            'customers' => User::where('role', User::ROLE_CUSTOMER)->orderBy('name')->get(),
            'carriers' => Carrier::where('is_active', true)
                ->when($shipment, fn ($query) => $query->orWhereKey($shipment->carrier_id))
                ->orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ];
    }
}
