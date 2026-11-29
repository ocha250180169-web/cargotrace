<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Location;
use Illuminate\Http\Request;

class CarrierLocationApiController extends Controller
{
    public function carriers(Request $request)
    {
        if ($request->isMethod('POST')) abort_unless($request->user()->role === 'admin', 403);
        $query = Carrier::query();
        if ($request->isMethod('POST')) {
            $data = $request->validate([
                'name' => 'required|string|max:255',
                'code' => 'required|string|max:50|unique:carriers,code',
                'contact_email' => 'nullable|email',
            ]);
            $carrier = Carrier::create($data);
            return response()->json(['data' => $carrier], 201);
        }
        return response()->json(['data' => $query->orderBy('name')->paginate(30)]);
    }

    public function locations(Request $request)
    {
        if ($request->isMethod('POST')) abort_unless($request->user()->role === 'admin', 403);
        $query = Location::query();
        if ($request->isMethod('POST')) {
            $data = $request->validate([
                'name' => 'required|string|max:255',
                'city' => 'required|string|max:255',
                'country' => 'required|string|max:255',
                'latitude' => 'nullable|numeric|between:-90,90',
                'longitude' => 'nullable|numeric|between:-180,180',
            ]);
            $location = Location::create($data);
            return response()->json(['data' => $location], 201);
        }
        return response()->json(['data' => $query->orderBy('name')->paginate(30)]);
    }
}
