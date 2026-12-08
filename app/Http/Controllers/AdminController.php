<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ExternalDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function users()
    {
        $this->authorizeAdmin();
        $users = User::orderBy('name')->paginate(20);
        return view('admin.users', compact('users'));
    }

    public function updateRole(Request $request, User $user, AuditLogger $audit)
    {
        $this->authorizeAdmin();
        $data = $request->validate(['role' => 'required|in:admin,operator,customer']);

        abort_if(
            $user->role === 'admin'
                && $data['role'] !== 'admin'
                && User::where('role', 'admin')->count() <= 1,
            422,
            'At least one administrator account must remain.'
        );

        DB::transaction(function () use ($user, $data, $audit, $request) {
            $before = $user->only(['role']);
            $user->update($data);
            $audit->log('user.role_changed', $user, $before, $user->only(['role']), $request);
        });

        return back()->with('success', 'User role updated.');
    }

    public function configuration()
    {
        $this->authorizeAdmin();
        return view('admin.configuration');
    }

    public function carriers()
    {
        $this->authorizeAdmin();
        $carriers = Carrier::orderBy('name')->get();
        return view('admin.carriers', compact('carriers'));
    }

    public function locations()
    {
        $this->authorizeAdmin();
        $locations = Location::orderBy('name')->get();
        return view('admin.locations', compact('locations'));
    }

    public function geocode(Request $request, ExternalDataService $externalData)
    {
        $this->authorizeAdmin();
        $data = $request->validate(['q' => 'required|string|max:255']);
        $result = $externalData->geocode($data['q']);
        if (! $result['ok']) {
            return response()->json(['message' => $result['message']], 502);
        }
        if (empty($result['data'])) {
            return response()->json(['message' => 'No matching locations found.'], 404);
        }

        $first = $result['data'][0];
        $address = $first['address'] ?? [];
        return response()->json([
            'city' => $address['city'] ?? $address['town'] ?? $address['village'] ?? $address['municipality'] ?? '',
            'country' => $address['country'] ?? '',
            'latitude' => $first['lat'] ?? null,
            'longitude' => $first['lon'] ?? null,
        ]);
    }

    public function storeCarrier(Request $request, AuditLogger $audit)
    {
        $this->authorizeAdmin();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:carriers,code',
            'contact_email' => 'nullable|email|max:255',
        ]);
        $carrier = Carrier::create($data);
        $audit->log('carrier.created', $carrier, null, $carrier->toArray(), $request);
        return back()->with('success', 'Carrier created.');
    }

    public function storeLocation(Request $request, AuditLogger $audit)
    {
        $this->authorizeAdmin();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'country' => 'required|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);
        $location = Location::create($data);
        $audit->log('location.created', $location, null, $location->toArray(), $request);
        return back()->with('success', 'Location created.');
    }

    public function auditLogs()
    {
        $this->authorizeAdmin();
        $logs = AuditLog::with('actor')->latest()->paginate(30);
        return view('admin.audit-logs', compact('logs'));
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->role === 'admin', 403);
    }
}
