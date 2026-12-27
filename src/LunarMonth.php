<?php

declare(strict_types=1);

namespace VnLunar;

/**
 * One month of a lunar year.
 */
final readonly class LunarMonth
{
    public function __construct(
        public int $year,
        public int $number,
        public bool $isLeap,
        public SolarDate $firstDay,
        public int $length,
    ) {
    }

    public function lastDay(): SolarDate
    {
        return $this->firstDay->addDays($this->length - 1);
    }

    /**
     * Whether this is a 30-day ("tháng đủ") rather than a 29-day ("tháng thiếu") month.
     */
    public function isFull(): bool
    {
        return $this->length === 30;
    }

    public function canChi(): CanChi
    {
        return CanChi::ofMonth($this->year, $this->number);
    }
}
