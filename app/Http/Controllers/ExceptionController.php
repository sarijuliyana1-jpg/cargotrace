<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\Request;

/** Lists exceptions, reports a new one for a shipment and changes its status. */
class ExceptionController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:' . implode(',', ShipmentException::STATUSES)],
            'severity' => ['nullable', 'in:' . implode(',', ShipmentException::SEVERITIES)],
            'type' => ['nullable', 'in:' . implode(',', ShipmentException::TYPES)],
        ]);

        $exceptions = ShipmentException::query()
            ->whereHas('shipment', fn ($s) => $s->visibleTo($request->user()))
            ->with('shipment.customer')
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['severity'] ?? null, fn ($q, $v) => $q->where('severity', $v))
            ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->orderByRaw("CASE status WHEN 'OPEN' THEN 0 WHEN 'INVESTIGATING' THEN 1 ELSE 2 END")
            ->latest('detected_at')
            ->paginate(12)->withQueryString();

        return view('exceptions.index', compact('exceptions'));
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment, ExceptionService $exceptions)
    {
        $exceptions->open($shipment, $request->validated(), $request->user());

        return back()->with('success', __('Exception recorded.'));
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception, ExceptionService $exceptions)
    {
        $exceptions->changeStatus($exception, $request->validated('status'), $request->user());

        return back()->with('success', __('Exception status updated.'));
    }
}
