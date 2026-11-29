<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ExternalDataService;
use Illuminate\Http\Request;

class ExternalApiController extends Controller
{
    public function geocode(Request $request, ExternalDataService $service)
    {
        $data = $request->validate(['q' => 'required|string|max:255']);
        $result = $service->geocode($data['q']);
        return response()->json($result, $result['ok'] ? 200 : 502);
    }

    public function weather(Request $request, ExternalDataService $service)
    {
        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);
        $result = $service->weather((float) $data['latitude'], (float) $data['longitude']);
        return response()->json($result, $result['ok'] ? 200 : 502);
    }
}
