<?php

declare(strict_types=1);

namespace VnLunar;

/**
 * A whole lunar year, from Tết (month 1 day 1) to the last day of month 12.
 */
final readonly class LunarYear
{
    /**
     * @param list<LunarMonth> $months in chronological order (12 or 13 entries)
     */
    public function __construct(
        public int $year,
        public array $months,
    ) {
    }

    /**
     * Tết Nguyên Đán: the first day of the year.
     */
    public function newYearDay(): SolarDate
    {
        return $this->months[0]->firstDay;
    }

    public function lastDay(): SolarDate
    {
        return $this->months[count($this->months) - 1]->lastDay();
    }

    /**
     * Number of the leap month (the leap month repeats it), or null.
     */
    public function leapMonth(): ?int
    {
        foreach ($this->months as $month) {
            if ($month->isLeap) {
                return $month->number;
            }
        }

        return null;
    }

    public function isLeapYear(): bool
    {
        return count($this->months) === 13;
    }

    public function lengthInDays(): int
    {
        $days = 0;
        foreach ($this->months as $month) {
            $days += $month->length;
        }

        return $days;
    }

    public function month(int $number, bool $leap = false): ?LunarMonth
    {
        foreach ($this->months as $month) {
            if ($month->number === $number && $month->isLeap === $leap) {
                return $month;
            }
        }

        return null;
    }

    public function canChi(): CanChi
    {
        return CanChi::ofYear($this->year);
    }
}
