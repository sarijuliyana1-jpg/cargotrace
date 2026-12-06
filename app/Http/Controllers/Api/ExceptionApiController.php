<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Http\Resources\ExceptionResource;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;

/** REST API: list, report and update shipment exceptions. */
class ExceptionApiController extends Controller
{
    public function index(Shipment $shipment)
    {
        $this->authorize('view', $shipment);

        return ExceptionResource::collection($shipment->exceptions()->paginate(20));
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment, ExceptionService $exceptions)
    {
        $exception = $exceptions->open($shipment, $request->validated(), $request->user());

        return (new ExceptionResource($exception))->response()->setStatusCode(201);
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception, ExceptionService $exceptions)
    {
        return new ExceptionResource($exceptions->changeStatus($exception, $request->validated('status'), $request->user()));
    }
}
