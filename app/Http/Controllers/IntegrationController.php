<?php

namespace App\Http\Controllers;

use App\Services\GeocodingService;
use App\Services\WeatherService;
use Illuminate\Http\Request;

/** JSON endpoints called with fetch() from the Blade pages. They always answer with JSON, even on failure. */
class IntegrationController extends Controller
{
    public function weather(Request $request, WeatherService $weather)
    {
        $data = $request->validate(['lat' => ['required', 'numeric', 'between:-90,90'], 'lon' => ['required', 'numeric', 'between:-180,180']]);
        $result = $weather->current((float) $data['lat'], (float) $data['lon']);

        return response()->json($result, $result['status']);
    }

    public function geocode(Request $request, GeocodingService $geocoding)
    {
        abort_unless($request->user()->canManageShipments(), 403);
        $data = $request->validate(['q' => ['required', 'string', 'min:3', 'max:200']]);
        $result = $geocoding->search($data['q']);

        return response()->json($result, $result['status']);
    }
}
