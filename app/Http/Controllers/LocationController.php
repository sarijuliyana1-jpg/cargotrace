<?php

namespace App\Http\Controllers;

use App\Http\Requests\LocationRequest;
use App\Models\Location;
use App\Services\AuditService;
use App\Services\GeocodingService;

/** Locations (ports, airports, warehouses...) used as origin, destination and tracking points. */
class LocationController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Location::class);

        return view('locations.index', [
            'locations' => Location::withCount('trackingEvents')->orderBy('country')->orderBy('city')->paginate(15),
        ]);
    }

    public function store(LocationRequest $request, AuditService $audit, GeocodingService $geocoding)
    {
        $data = $this->withCoordinates($request->validated(), $geocoding);
        $location = Location::create($data);
        $audit->record('LOCATION_CREATED', 'Location', $location->id, ['name' => $location->name, 'country' => $location->country], $request->user());

        return redirect()->route('locations.index')->with('success', __('Location added.'));
    }

    public function update(LocationRequest $request, Location $location, AuditService $audit, GeocodingService $geocoding)
    {
        $location->update($this->withCoordinates($request->validated(), $geocoding));
        $audit->record('LOCATION_UPDATED', 'Location', $location->id, ['name' => $location->name], $request->user());

        return redirect()->route('locations.index')->with('success', __('Location updated.'));
    }

    public function destroy(Location $location, AuditService $audit)
    {
        $this->authorize('delete', $location);

        if ($location->originShipments()->exists() || $location->destinationShipments()->exists() || $location->trackingEvents()->exists()) {
            return back()->withErrors(['location' => __('This location is used by shipments or tracking events and cannot be deleted.')]);
        }

        $audit->record('LOCATION_DELETED', 'Location', $location->id, ['name' => $location->name]);
        $location->delete();

        return redirect()->route('locations.index')->with('success', __('Location deleted.'));
    }

    /** When no coordinates were typed, try the geocoding API. A failure never blocks saving. */
    private function withCoordinates(array $data, GeocodingService $geocoding): array
    {
        if (($data['latitude'] ?? null) !== null && ($data['longitude'] ?? null) !== null) {
            return $data;
        }

        $result = $geocoding->search(trim("{$data['name']}, {$data['city']}, {$data['country']}"));
        if ($result['status'] === 200) {
            $data['latitude'] = $result['results'][0]['latitude'];
            $data['longitude'] = $result['results'][0]['longitude'];
        }

        return $data;
    }
}
