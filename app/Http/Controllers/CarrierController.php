<?php

namespace App\Http\Controllers;

use App\Http\Requests\CarrierRequest;
use App\Models\Carrier;
use App\Services\AuditService;

/** Carrier (shipping company) management for admin and operator. */
class CarrierController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Carrier::class);

        return view('carriers.index', ['carriers' => Carrier::withCount('shipments')->orderBy('name')->paginate(15)]);
    }

    public function store(CarrierRequest $request, AuditService $audit)
    {
        $carrier = Carrier::create($request->validated() + ['is_active' => $request->boolean('is_active', true)]);
        $audit->record('CARRIER_CREATED', 'Carrier', $carrier->id, ['name' => $carrier->name], $request->user());

        return redirect()->route('carriers.index')->with('success', __('Carrier added.'));
    }

    public function update(CarrierRequest $request, Carrier $carrier, AuditService $audit)
    {
        $carrier->update($request->validated() + ['is_active' => $request->boolean('is_active')]);
        $audit->record('CARRIER_UPDATED', 'Carrier', $carrier->id, ['name' => $carrier->name], $request->user());

        return redirect()->route('carriers.index')->with('success', __('Carrier updated.'));
    }

    public function destroy(Carrier $carrier, AuditService $audit)
    {
        $this->authorize('delete', $carrier);

        if ($carrier->shipments()->exists()) {
            return back()->withErrors(['carrier' => __('This carrier is used by shipments. Deactivate it instead of deleting it.')]);
        }

        $audit->record('CARRIER_DELETED', 'Carrier', $carrier->id, ['name' => $carrier->name]);
        $carrier->delete();

        return redirect()->route('carriers.index')->with('success', __('Carrier deleted.'));
    }
}
