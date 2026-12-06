<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use App\Services\AuditService;

/** REST API: list and create locations. */
class LocationApiController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Location::class);

        return LocationResource::collection(Location::orderBy('country')->orderBy('city')->paginate(50));
    }

    public function store(LocationRequest $request, AuditService $audit)
    {
        $location = Location::create($request->validated());
        $audit->record('LOCATION_CREATED', 'Location', $location->id, ['name' => $location->name], $request->user());

        return (new LocationResource($location))->response()->setStatusCode(201);
    }
}
