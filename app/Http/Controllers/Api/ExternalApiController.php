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
        if (! $result['ok']) {
            return response()->json(['message' => $result['message'], 'errors' => (object) []], 502);
        }
        return response()->json($result);
    }

    public function weather(Request $request, ExternalDataService $service)
    {
        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);
        $result = $service->weather((float) $data['latitude'], (float) $data['longitude']);
        if (! $result['ok']) {
            return response()->json(['message' => $result['message'], 'errors' => (object) []], 502);
        }
        return response()->json($result);
    }
}
