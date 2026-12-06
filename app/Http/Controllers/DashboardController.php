<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;

/** Shows the dashboard; all numbers come from DashboardService. */
class DashboardController extends Controller
{
    public function __invoke(DashboardService $dashboard)
    {
        return view('dashboard', ['m' => $dashboard->metrics(auth()->user())]);
    }
}
