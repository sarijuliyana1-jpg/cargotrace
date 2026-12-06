<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\Request;

/** REST API: dashboard figures as JSON. */
class DashboardApiController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard)
    {
        $m = $dashboard->metrics($request->user());

        return response()->json(['data' => [
            'delay_threshold_hours' => $m['threshold'],
            'counts' => $m['counts'],
            'rates' => $m['rates'],
            'by_status' => $m['by_status'],
            'by_carrier' => $m['by_carrier'],
            'exceptions_by_type' => $m['exceptions_by_type'],
        ]]);
    }
}
