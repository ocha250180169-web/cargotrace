<?php

namespace Tests\Unit;

use App\Services\EtaCalculator;
use Tests\TestCase;

class EtaCalculatorSeverityTest extends TestCase
{
    public function test_delay_severity_uses_configured_hour_boundaries(): void
    {
        config([
            'cargotrace.delay_thresholds.low_max_hours' => 6,
            'cargotrace.delay_thresholds.medium_max_hours' => 24,
        ]);
        $calculator = app(EtaCalculator::class);

        $this->assertSame('ON TIME', $calculator->severity(0));
        $this->assertSame('LOW', $calculator->severity(6));
        $this->assertSame('MEDIUM', $calculator->severity(6.1));
        $this->assertSame('MEDIUM', $calculator->severity(24));
        $this->assertSame('HIGH', $calculator->severity(24.1));
    }
}
