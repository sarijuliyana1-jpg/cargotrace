<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CarrierRequest;
use App\Http\Resources\CarrierResource;
use App\Models\Carrier;
use App\Services\AuditService;

/** REST API: list and create carriers. */
class CarrierApiController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Carrier::class);

        return CarrierResource::collection(Carrier::where('is_active', true)->orderBy('name')->paginate(30));
    }

    public function store(CarrierRequest $request, AuditService $audit)
    {
        $carrier = Carrier::create($request->validated() + ['is_active' => $request->boolean('is_active', true)]);
        $audit->record('CARRIER_CREATED', 'Carrier', $carrier->id, ['name' => $carrier->name], $request->user());

        return (new CarrierResource($carrier))->response()->setStatusCode(201);
    }
}
