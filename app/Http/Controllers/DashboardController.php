<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'period' => ['sometimes', 'integer', 'in:7,30,90'],
        ]);
        $periodDays = (int) ($validated['period'] ?? 7);
        $user = Auth::user();
        $visibleShipments = $this->visibleShipments();
        $today = Carbon::today();
        $periodStart = $today->copy()->subDays($periodDays - 1);
        $periodEnd = $today->copy()->endOfDay();
        $previousStart = $periodStart->copy()->subDays($periodDays);
        $previousEnd = $periodStart->copy()->subDay()->endOfDay();
        $periodQuery = fn (Carbon $start, Carbon $end) => (clone $visibleShipments)
            ->whereBetween('shipments.created_at', [$start, $end]);
        $currentQuery = $periodQuery($periodStart, $periodEnd);
        $previousQuery = $periodQuery($previousStart, $previousEnd);
        $percentageChange = static function (float $current, float $previous): ?float {
            if ($previous == 0.0) {
                return $current == 0.0 ? 0.0 : null;
            }

            return round((($current - $previous) / abs($previous)) * 100, 1);
        };
        $onTimeRate = static function (Builder $query): float {
            $delivered = (clone $query)->where('current_status', 'DELIVERED')->count();
            if ($delivered === 0) {
                return 0.0;
            }

            $onTime = (clone $query)->where('current_status', 'DELIVERED')
                ->whereHas('trackingEvents', fn ($events) => $events
                    ->where('status', 'DELIVERED')
                    ->whereColumn('event_time', '<=', 'shipments.expected_arrival'))
                ->count();

            return round(($onTime / $delivered) * 100, 1);
        };
        $exceptionsForPeriod = static fn (Carbon $start, Carbon $end) => ShipmentException::query()
            ->where('status', '!=', 'RESOLVED')
            ->whereBetween('detected_at', [$start, $end])
            ->whereHas('shipment', fn (Builder $query) => $user->role === 'customer'
                ? $query->where('customer_id', $user->id)
                : $query);

        $currentTotal = (clone $currentQuery)->count();
        $previousTotal = (clone $previousQuery)->count();
        $currentDelayed = (clone $currentQuery)->delayed()->count();
        $previousDelayed = (clone $previousQuery)->delayed()->count();
        $currentDelayedRate = $currentTotal ? round(($currentDelayed / $currentTotal) * 100, 1) : 0.0;
        $previousDelayedRate = $previousTotal ? round(($previousDelayed / $previousTotal) * 100, 1) : 0.0;
        $currentOnTimeRate = $onTimeRate($currentQuery);
        $previousOnTimeRate = $onTimeRate($previousQuery);
        $openExceptions = (clone $exceptionsForPeriod($periodStart, $periodEnd))->count();
        $previousExceptions = (clone $exceptionsForPeriod($previousStart, $previousEnd))->count();
        $stats = [
            'total' => $currentTotal,
            'on_time_rate' => $currentOnTimeRate,
            'delayed_rate' => $currentDelayedRate,
            'exceptions' => $openExceptions,
            'changes' => [
                'total' => $percentageChange((float) $currentTotal, (float) $previousTotal),
                'on_time_rate' => $percentageChange($currentOnTimeRate, $previousOnTimeRate),
                'delayed_rate' => $percentageChange($currentDelayedRate, $previousDelayedRate),
                'exceptions' => $percentageChange((float) $openExceptions, (float) $previousExceptions),
            ],
        ];
        $scenarioKpi = config('cargotrace.scenario.kpi', 'on_time_delivery_rate');
        $kpiOptions = [
            'on_time_delivery_rate' => ['On-time delivery rate', number_format($currentOnTimeRate, 1).'%'],
            'delayed_shipment_rate' => ['Delayed shipment rate', number_format($currentDelayedRate, 1).'%'],
            'open_exceptions' => ['Open exceptions', number_format($openExceptions)],
            'total_shipments' => ['Total shipments', number_format($currentTotal)],
        ];
        [$kpiLabel, $kpiValue] = $kpiOptions[$scenarioKpi] ?? [$scenarioKpi, number_format($currentOnTimeRate, 1).'%'];

        $shipments = (clone $currentQuery)->with(['customer', 'carrier', 'origin', 'destination'])
            ->latest('shipments.created_at')->take(5)->get();

        $exceptionShipments = (clone $currentQuery)
            ->whereHas('exceptions', fn ($q) => $q->where('status', '!=', 'RESOLVED'));
        $delayedShipments = (clone $currentQuery)->delayed()
            ->whereDoesntHave('exceptions', fn ($q) => $q->where('status', '!=', 'RESOLVED'));
        $delayedIds = (clone $delayedShipments)->select('shipments.id');
        $deliveredCount = (clone $currentQuery)->where('current_status', 'DELIVERED')
            ->whereDoesntHave('exceptions', fn ($q) => $q->where('status', '!=', 'RESOLVED'))
            ->whereNotIn('shipments.id', $delayedIds)->count();
        $exceptionCount = (clone $exceptionShipments)->count();
        $delayedCount = (clone $delayedShipments)->count();
        $inTransitCount = max(0, $currentTotal - $exceptionCount - $delayedCount - $deliveredCount);
        $statusBreakdown = collect([
            ['label' => 'Delivered', 'total' => $deliveredCount, 'color' => '#10b981'],
            ['label' => 'In Transit', 'total' => $inTransitCount, 'color' => '#14b8a6'],
            ['label' => 'Delayed', 'total' => $delayedCount, 'color' => '#f97316'],
            ['label' => 'Exception', 'total' => $exceptionCount, 'color' => '#ec4899'],
        ]);

        $byCarrier = (clone $currentQuery)->join('carriers', 'carriers.id', '=', 'shipments.carrier_id')
            ->select('carriers.name', DB::raw('count(*) as total'))->groupBy('carriers.name')->pluck('total', 'name');

        $trendRows = TrackingEvent::query()
            ->whereIn('status', ['DELIVERED', 'IN_TRANSIT'])
            ->whereBetween('event_time', [$periodStart, $periodEnd])
            ->whereHas('shipment', fn (Builder $query) => $user->role === 'customer'
                ? $query->where('customer_id', $user->id)
                : $query)
            ->selectRaw('DATE(event_time) as period, status, COUNT(DISTINCT shipment_id) as total')
            ->groupBy('period', 'status')
            ->get()
            ->keyBy(fn ($row) => $row->period.'|'.$row->status);
        $shipmentTrend = collect(range(0, $periodDays - 1))->map(function ($offset) use ($periodStart, $trendRows) {
            $date = $periodStart->copy()->addDays($offset);

            return [
                'label' => $date->format('M j'),
                'delivered' => (int) ($trendRows[$date->toDateString().'|DELIVERED']->total ?? 0),
                'in_transit' => (int) ($trendRows[$date->toDateString().'|IN_TRANSIT']->total ?? 0),
            ];
        });

        $mapShipments = $this->networkShipments($visibleShipments);

        return view('dashboard', compact(
            'shipments',
            'stats',
            'openExceptions',
            'byCarrier',
            'statusBreakdown',
            'mapShipments',
            'shipmentTrend',
            'periodDays',
            'kpiLabel',
            'kpiValue'
        ));
    }

    public function mapData(): JsonResponse
    {
        return response()->json(['data' => $this->networkShipments($this->visibleShipments())]);
    }

    public function reports(Request $request)
    {
        $validated = $request->validate([
            'period' => ['sometimes', 'integer', 'in:7,30,90'],
        ]);
        $periodDays = (int) ($validated['period'] ?? 30);
        $today = Carbon::today();
        $periodStart = $today->copy()->subDays($periodDays - 1);
        $periodEnd = $today->copy()->endOfDay();
        $visibleShipments = $this->visibleShipments();

        $shipments = (clone $visibleShipments)
            ->whereBetween('shipments.created_at', [$periodStart, $periodEnd])
            ->with(['customer', 'carrier', 'origin', 'destination'])
            ->latest('shipments.created_at')
            ->get();

        $total = $shipments->count();
        $delivered = $shipments->where('current_status', 'DELIVERED')->count();
        $delayed = $shipments->filter(fn (Shipment $shipment) =>
            $shipment->expected_arrival->isPast()
            && $shipment->current_status !== 'DELIVERED'
        )->count();
        $exceptionIds = ShipmentException::query()
            ->where('status', '!=', 'RESOLVED')
            ->whereBetween('detected_at', [$periodStart, $periodEnd])
            ->when(
                Auth::user()->role === 'customer',
                fn (Builder $query) => $query->whereHas(
                    'shipment',
                    fn (Builder $shipmentQuery) => $shipmentQuery->where('customer_id', Auth::id())
                )
            )
            ->pluck('shipment_id');
        $exceptions = $exceptionIds->unique()->count();

        $statusBreakdown = collect([
            ['label' => 'Delivered', 'total' => $delivered, 'color' => '#10b981'],
            ['label' => 'In Transit', 'total' => $shipments->where('current_status', 'IN_TRANSIT')->count(), 'color' => '#14b8a6'],
            ['label' => 'Delayed', 'total' => $delayed, 'color' => '#f97316'],
            ['label' => 'Exception', 'total' => $exceptions, 'color' => '#ec4899'],
        ]);

        $byCarrier = $shipments
            ->groupBy(fn (Shipment $shipment) => $shipment->carrier->name)
            ->map->count()
            ->sortKeys();

        return view('reports.index', compact(
            'periodDays',
            'total',
            'delivered',
            'delayed',
            'exceptions',
            'statusBreakdown',
            'byCarrier',
            'shipments'
        ));
    }

    private function visibleShipments(): Builder
    {
        return Shipment::query()->when(
            Auth::user()->role === 'customer',
            fn (Builder $query) => $query->where('customer_id', Auth::id())
        );
    }

    private function networkShipments(Builder $scope)
    {
        return (clone $scope)
            ->whereNotIn('current_status', ['DELIVERED'])
            ->with(['origin', 'destination', 'trackingEvents.location'])
            ->latest('shipments.created_at')
            ->limit(100)
            ->get()
            ->map(function (Shipment $shipment) {
                $event = $shipment->trackingEvents->reverse()->first(fn ($trackingEvent) =>
                    ($trackingEvent->latitude !== null && $trackingEvent->longitude !== null)
                    || ($trackingEvent->location?->latitude !== null && $trackingEvent->location?->longitude !== null)
                );
                $latitude = $event?->latitude ?? $event?->location?->latitude;
                $longitude = $event?->longitude ?? $event?->location?->longitude;

                return [
                    'shipment_number' => $shipment->shipment_number,
                    'status' => $shipment->current_status,
                    'origin' => ['name' => $shipment->origin->name, 'lat' => $shipment->origin->latitude, 'lng' => $shipment->origin->longitude],
                    'destination' => ['name' => $shipment->destination->name, 'lat' => $shipment->destination->latitude, 'lng' => $shipment->destination->longitude],
                    'current' => $event && $latitude !== null && $longitude !== null
                        ? ['name' => $event->location?->name ?? 'Latest tracking point', 'lat' => $latitude, 'lng' => $longitude]
                        : null,
                ];
            })->values();
    }
}
