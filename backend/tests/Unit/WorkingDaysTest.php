<?php

namespace Tests\Unit;

use App\Support\WorkingDays;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class WorkingDaysTest extends TestCase
{
    private function monday(): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-12-07'); // a Monday
    }

    public function test_counts_monday_to_friday(): void
    {
        $this->assertSame(5, WorkingDays::count($this->monday(), $this->monday()->addDays(4), []));
    }

    public function test_skips_weekends(): void
    {
        $this->assertSame(6, WorkingDays::count($this->monday(), $this->monday()->addDays(7), []));
    }

    public function test_skips_public_holidays(): void
    {
        $wednesday = $this->monday()->addDays(2)->toDateString();
        $this->assertSame(4, WorkingDays::count($this->monday(), $this->monday()->addDays(4), [$wednesday]));
    }

    public function test_weekend_only_is_zero(): void
    {
        $saturday = $this->monday()->addDays(5);
        $this->assertSame(0, WorkingDays::count($saturday, $saturday->addDay(), []));
    }

    public function test_end_before_start_is_zero(): void
    {
        $this->assertSame(0, WorkingDays::count($this->monday(), $this->monday()->subDay(), []));
    }
}
