<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Counts the days off a request really costs: Monday to Friday, minus public holidays.
 * (When shifts arrive, this will count scheduled shifts instead.)
 */
class WorkingDays
{
    /** @param  string[]  $holidays  dates as "Y-m-d" */
    public static function count(CarbonImmutable $start, CarbonImmutable $end, array $holidays): int
    {
        if ($end->lt($start)) {
            return 0;
        }
        $holidaySet = array_flip($holidays);
        $days = 0;
        for ($day = $start->startOfDay(); $day->lte($end); $day = $day->addDay()) {
            if (! $day->isWeekend() && ! isset($holidaySet[$day->toDateString()])) {
                $days++;
            }
        }

        return $days;
    }
}
