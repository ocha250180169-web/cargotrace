<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExceptionService
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function create(Shipment $shipment, array $data, Request $request): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $request) {
            $exception = $shipment->exceptions()->create($data + [
                'detected_at' => now(),
                'status' => 'OPEN',
            ]);
            $this->audit->log('exception.created', $exception, null, $exception->toArray(), $request);

            return $exception;
        });
    }

    public function update(ShipmentException $exception, array $data, Request $request): ShipmentException
    {
        return DB::transaction(function () use ($exception, $data, $request) {
            $exception = ShipmentException::query()->lockForUpdate()->findOrFail($exception->id);
            $before = $exception->getAttributes();
            if (array_key_exists('status', $data)) {
                $data['resolved_at'] = $data['status'] === 'RESOLVED' ? now() : null;
            }
            $exception->update($data);
            $this->audit->log('exception.updated', $exception, $before, $exception->getAttributes(), $request);

            return $exception->fresh();
        });
    }
}
