<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CargoTraceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_login_and_logout_work_with_valid_credentials(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'password' => 'valid-password']);

        $this->post('/login', ['email' => $user->email, 'password' => 'valid-password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_api_login_and_logout_revoke_the_access_token(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'password' => 'valid-password']);
        $token = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'valid-password',
        ])->assertOk()->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/logout')->assertOk();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_operator_can_create_update_shipment_and_items_on_web(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        [$customer, $carrier, $origin, $destination] = $this->shipmentReferences();
        $shipmentData = $this->shipmentData($customer, $carrier, $origin, $destination);

        $this->actingAs($operator)->post('/shipments', $shipmentData + [
            'items' => [
                ['description' => 'Machine parts', 'quantity' => 3, 'weight_kg' => 14.5],
            ],
        ])->assertRedirect();
        $shipment = Shipment::firstOrFail();
        $this->assertDatabaseHas('shipment_items', [
            'shipment_id' => $shipment->id,
            'description' => 'Machine parts',
            'quantity' => 3,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'shipment.created']);

        $this->put(route('shipments.update', $shipment), $shipmentData + [
            'carrier_id' => $carrier->id,
            'items' => [
                ['description' => 'Replacement cargo', 'quantity' => 2, 'weight_kg' => 20],
            ],
        ])->assertRedirect(route('shipments.show', $shipment));
        $this->assertDatabaseHas('shipment_items', [
            'shipment_id' => $shipment->id,
            'description' => 'Replacement cargo',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'shipment.updated']);

        Sanctum::actingAs($operator);
        $apiShipment = $this->postJson('/api/shipments', $shipmentData)
            ->assertCreated()
            ->json('data');
        $this->putJson('/api/shipments/'.$apiShipment['id'], ['cargo_type' => 'Updated API cargo'])
            ->assertOk()
            ->assertJsonPath('data.cargo_type', 'Updated API cargo');
    }

    public function test_customers_cannot_update_or_delete_and_only_admin_can_delete(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $operator = User::factory()->create(['role' => 'operator']);
        $admin = User::factory()->create(['role' => 'admin']);
        $shipment = $this->makeShipment($customer);

        $this->actingAs($customer)->put(route('shipments.update', $shipment), [])->assertForbidden();
        $this->actingAs($customer)->delete(route('shipments.destroy', $shipment))->assertForbidden();
        $this->actingAs($operator)->delete(route('shipments.destroy', $shipment))->assertForbidden();
        $this->actingAs($admin)->delete(route('shipments.destroy', $shipment))->assertRedirect(route('shipments.index'));
        $this->assertDatabaseMissing('shipments', ['id' => $shipment->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'shipment.deleted']);

        $apiShipment = $this->makeShipment($customer, 'CTAPI000001');
        Sanctum::actingAs($customer);
        $this->putJson('/api/shipments/'.$apiShipment->id, ['cargo_type' => 'Blocked'])->assertForbidden();
        $this->deleteJson('/api/shipments/'.$apiShipment->id)->assertForbidden();
        Sanctum::actingAs($operator);
        $this->deleteJson('/api/shipments/'.$apiShipment->id)->assertForbidden();
        Sanctum::actingAs($admin);
        $this->deleteJson('/api/shipments/'.$apiShipment->id)->assertNoContent();
    }

    public function test_shipment_update_rejects_arrival_before_departure_and_delivered_status_changes(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $shipment = $this->makeShipment();
        Sanctum::actingAs($operator);

        $this->putJson('/api/shipments/'.$shipment->id, [
            'expected_departure' => '2026-12-10 12:00:00',
            'expected_arrival' => '2026-12-10 11:00:00',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.expected_arrival.0', 'Expected arrival must be after expected departure.');

        $shipment->update(['current_status' => 'DELIVERED']);
        $this->patchJson('/api/shipments/'.$shipment->id, ['status' => 'DELIVERED'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'Delivered shipments cannot change status.');
    }

    public function test_api_shipment_list_supports_location_date_and_whitelisted_sort_filters(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        [$customer, , $origin, $destination] = $this->shipmentReferences();
        $matching = $this->makeShipment($customer, 'CTFILTER0001');
        $matching->update(['origin_id' => $origin->id, 'destination_id' => $destination->id]);
        $this->makeShipment($customer, 'CTFILTER0002');
        Sanctum::actingAs($operator);

        $this->getJson('/api/shipments?origin_id='.$origin->id
            .'&destination_id='.$destination->id
            .'&from='.now()->toDateString()
            .'&to='.now()->toDateString()
            .'&sort=shipment_number&direction=asc')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matching->id);
    }

    public function test_tracking_api_enforces_transitions_event_time_and_terminal_status(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $shipment = $this->makeShipment();
        Sanctum::actingAs($operator);

        $this->postJson('/api/shipments/'.$shipment->id.'/tracking', $this->eventData('BOOKED', now()))
            ->assertCreated();
        $this->postJson('/api/shipments/'.$shipment->id.'/tracking', $this->eventData('DELIVERED', now()->addMinute()))
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'The requested status does not follow the shipment lifecycle.');
        $this->postJson('/api/shipments/'.$shipment->id.'/tracking', $this->eventData('PICKED_UP', now()->subMinute()))
            ->assertUnprocessable()
            ->assertJsonPath('errors.event_time.0', 'Event time cannot precede the latest tracking event.');

        $shipment->update(['current_status' => 'DELIVERED']);
        $this->postJson('/api/shipments/'.$shipment->id.'/tracking', $this->eventData('DELIVERED', now()->addMinutes(2)))
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'Delivered shipments cannot receive tracking events or status changes.');
    }

    public function test_customer_cannot_create_tracking_event_or_read_another_customers_exception(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $ownShipment = $this->makeShipment($customer);
        $otherShipment = $this->makeShipment($otherCustomer, 'CTOTHER0001');
        $exception = ShipmentException::create([
            'shipment_id' => $otherShipment->id,
            'type' => 'CUSTOMS_HOLD',
            'severity' => 'LOW',
            'status' => 'OPEN',
            'description' => 'Private exception.',
            'detected_at' => now(),
        ]);
        Sanctum::actingAs($customer);

        $this->postJson('/api/shipments/'.$ownShipment->id.'/tracking', $this->eventData('CREATED', now()))
            ->assertForbidden();
        $this->getJson('/api/shipments/'.$otherShipment->id.'/exceptions')->assertForbidden();
        $this->getJson('/api/shipments/'.$ownShipment->id.'/exceptions')
            ->assertOk()
            ->assertJsonMissing(['id' => $exception->id]);
        $this->postJson('/api/shipments/'.$ownShipment->id.'/exceptions', [
            'type' => 'CUSTOMS_HOLD',
            'severity' => 'LOW',
            'description' => 'Unauthorized exception.',
        ])->assertForbidden();
    }

    public function test_operator_can_create_and_resolve_exception_with_audit(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $shipment = $this->makeShipment();
        Sanctum::actingAs($operator);

        $exceptionId = $this->postJson('/api/shipments/'.$shipment->id.'/exceptions', [
            'type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'description' => 'Inspection requested.',
        ])->assertCreated()->json('data.id');

        $response = $this->patchJson('/api/exceptions/'.$exceptionId, ['status' => 'RESOLVED']);
        $response
            ->assertOk()
            ->assertJsonPath('data.status', 'RESOLVED');
        $this->assertNotNull($response->json('data.resolved_at'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'exception.created']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'exception.updated']);
    }

    public function test_staff_only_web_exception_form_creates_an_exception(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $customer = User::factory()->create(['role' => 'customer']);
        $shipment = $this->makeShipment($customer);

        $this->actingAs($customer)
            ->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertDontSee('Create Exception');
        $this->actingAs($customer)
            ->post(route('shipments.exceptions.store', $shipment), [
                'type' => 'CUSTOMS_HOLD',
                'severity' => 'LOW',
                'description' => 'Unauthorized.',
            ])->assertForbidden();

        $this->actingAs($operator)
            ->post(route('shipments.exceptions.store', $shipment), [
                'type' => 'CUSTOMS_HOLD',
                'severity' => 'MEDIUM',
                'description' => 'Staff-created exception.',
            ])->assertRedirect();
        $this->assertDatabaseHas('shipment_exceptions', [
            'shipment_id' => $shipment->id,
            'description' => 'Staff-created exception.',
        ]);
    }

    public function test_eta_delay_notification_uses_calculated_severity_without_auto_exception(): void
    {
        config(['cargotrace.delay_thresholds.low_max_hours' => 6, 'cargotrace.delay_thresholds.medium_max_hours' => 24]);
        $operator = User::factory()->create(['role' => 'operator']);
        $shipment = $this->makeShipment();
        $shipment->update(['expected_arrival' => now()->addHour()]);
        Sanctum::actingAs($operator);

        $this->postJson('/api/shipments/'.$shipment->id.'/tracking', [
            ...$this->eventData('BOOKED', now()),
            'estimated_arrival' => now()->addHours(26)->toDateTimeString(),
        ])->assertCreated();

        $this->assertDatabaseMissing('shipment_exceptions', [
            'shipment_id' => $shipment->id,
            'type' => 'WEATHER_DELAY',
        ]);
        $this->assertStringContainsString('HIGH', DB::table('notifications')->value('data'));
    }

    public function test_external_geocode_and_weather_success_and_failures_are_controlled(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);
        $weatherRequests = 0;
        Http::fake(function ($request) use (&$weatherRequests) {
            $url = $request->url();
            if (str_contains($url, 'nominatim.openstreetmap.org')) {
                if (str_contains($url, 'Unavailable')) {
                    return Http::response([], 503);
                }
                return Http::response([[
                    'lat' => '51.9',
                    'lon' => '4.1',
                    'address' => ['city' => 'Rotterdam', 'country' => 'Netherlands'],
                ]], 200);
            }
            $weatherRequests++;
            if ($weatherRequests === 1) {
                return Http::response(['current' => ['temperature_2m' => 18.5, 'weather_code' => 1]], 200);
            }
            if ($weatherRequests === 2) {
                return Http::response([], 503);
            }
            throw new ConnectionException('Connection timed out.');
        });

        $this->getJson('/api/external/geocode?q=Rotterdam')
            ->assertOk()
            ->assertJsonPath('data.0.address.city', 'Rotterdam');
        $this->getJson('/api/external/weather?latitude=51.9&longitude=4.1')
            ->assertOk()
            ->assertJsonPath('data.current.temperature_2m', 18.5);

        $this->getJson('/api/external/geocode?q=Unavailable')
            ->assertStatus(502)
            ->assertJsonStructure(['message', 'errors']);
        $this->getJson('/api/external/weather?latitude=51.9&longitude=4.1')
            ->assertStatus(502)
            ->assertJsonStructure(['message', 'errors']);

        $this->getJson('/api/external/weather?latitude=51.9&longitude=4.1')
            ->assertStatus(502)
            ->assertJsonPath('message', 'Weather request timed out.');
    }

    public function test_weather_failure_does_not_break_shipment_page_and_web_geocode_fills_location_fields(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $shipment = $this->makeShipment();
        $shipment->destination->update(['latitude' => 1.2, 'longitude' => 3.4]);
        Http::fake([
            'api.open-meteo.com/v1/forecast*' => Http::response([], 503),
            'nominatim.openstreetmap.org/search*' => Http::response([[
                'lat' => '1.2',
                'lon' => '3.4',
                'address' => ['town' => 'Sample City', 'country' => 'Sample Country'],
            ]], 200),
        ]);

        $this->actingAs($admin)
            ->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee('Weather information is temporarily unavailable.')
            ->assertSee('Contextual information only - not a delay prediction');

        $this->getJson(route('admin.geocode', ['q' => 'Sample City']))
            ->assertOk()
            ->assertJsonPath('city', 'Sample City')
            ->assertJsonPath('country', 'Sample Country');
    }

    private function shipmentReferences(): array
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $carrier = Carrier::create(['name' => 'Test Carrier', 'code' => 'TST'.uniqid()]);
        $origin = Location::create(['name' => 'Origin', 'city' => 'Jakarta', 'country' => 'Indonesia']);
        $destination = Location::create(['name' => 'Destination', 'city' => 'Rotterdam', 'country' => 'Netherlands']);

        return [$customer, $carrier, $origin, $destination];
    }

    private function makeShipment(?User $customer = null, ?string $number = null): Shipment
    {
        $customer = $customer ?? User::factory()->create(['role' => 'customer']);
        $carrier = Carrier::create(['name' => 'Test Carrier', 'code' => 'TST'.uniqid()]);
        $origin = Location::create(['name' => 'Origin', 'city' => 'Jakarta', 'country' => 'Indonesia']);
        $destination = Location::create(['name' => 'Destination', 'city' => 'Rotterdam', 'country' => 'Netherlands']);
        return Shipment::create([
            'shipment_number' => $number ?? 'CTTEST'.strtoupper(uniqid()),
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $destination->id,
            'cargo_type' => 'Test cargo',
            'weight_kg' => 100,
            'expected_departure' => now()->subDay(),
            'expected_arrival' => now()->addDays(3),
            'current_status' => 'CREATED',
        ]);
    }

    private function shipmentData(User $customer, Carrier $carrier, Location $origin, Location $destination): array
    {
        return [
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $destination->id,
            'cargo_type' => 'Industrial machinery',
            'weight_kg' => 1200,
            'volume_m3' => 8.5,
            'expected_departure' => now()->addDay()->toDateTimeString(),
            'expected_arrival' => now()->addDays(4)->toDateTimeString(),
        ];
    }

    private function eventData(string $status, $time): array
    {
        return [
            'status' => $status,
            'event_time' => $time->toDateTimeString(),
            'description' => 'Shipment update.',
        ];
    }
}
