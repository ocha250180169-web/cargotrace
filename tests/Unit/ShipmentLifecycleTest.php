<?php

namespace Tests\Unit;

use App\Services\ShipmentLifecycle;
use PHPUnit\Framework\TestCase;

class ShipmentLifecycleTest extends TestCase
{
    public function test_valid_forward_transition(): void
    {
        $this->assertTrue((new ShipmentLifecycle())->canTransition('CREATED', 'BOOKED'));
    }

    public function test_skipped_transition_is_rejected(): void
    {
        $this->assertFalse((new ShipmentLifecycle())->canTransition('CREATED', 'IN_TRANSIT'));
    }

    public function test_terminal_status_cannot_move_backward(): void
    {
        $this->assertFalse((new ShipmentLifecycle())->canTransition('DELIVERED', 'CREATED'));
    }
}
