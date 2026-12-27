<?php

declare(strict_types=1);

namespace VnLunar\Holidays;

use VnLunar\SolarDate;

/**
 * A working day given off because a holiday fell on a weekly rest day.
 */
final readonly class CompensatoryDay
{
    public function __construct(
        public SolarDate $date,
        public Holiday $holiday,
    ) {
    }
}
