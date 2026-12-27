<?php

declare(strict_types=1);

namespace VnLunar\Holidays;

use VnLunar\SolarDate;

/**
 * One day off. A multi-day holiday (Tết, National Day) yields one instance
 * per day.
 */
final readonly class Holiday
{
    /**
     * @param int $dayIndex 1-based position within a multi-day holiday
     *                      (Tết days are counted from the first day off)
     */
    public function __construct(
        public HolidayKind $kind,
        public SolarDate $date,
        public int $dayIndex = 1,
    ) {
    }

    public function name(): string
    {
        return $this->kind->label();
    }
}
