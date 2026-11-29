<?php

namespace App\Services;

use InvalidArgumentException;

class ShipmentLifecycle
{
    public const STATUSES = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];

    public function canTransition(string $from, string $to): bool
    {
        $fromIndex = array_search($from, self::STATUSES, true);
        $toIndex = array_search($to, self::STATUSES, true);

        if ($fromIndex === false || $toIndex === false) {
            throw new InvalidArgumentException('Unknown shipment status.');
        }

        return $toIndex === $fromIndex + 1;
    }
}
