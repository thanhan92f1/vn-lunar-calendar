<?php

declare(strict_types=1);

namespace VnLunar;

/**
 * A date in the Vietnamese lunar calendar.
 *
 * Instances are created by {@see LunarCalendar} and are always valid. The
 * year number is the Gregorian year in which that lunar year's Tết falls.
 */
final readonly class LunarDate implements \Stringable
{
    private const MONTH_NAMES = [
        1 => 'Giêng',
        2 => 'Hai',
        3 => 'Ba',
        4 => 'Tư',
        5 => 'Năm',
        6 => 'Sáu',
        7 => 'Bảy',
        8 => 'Tám',
        9 => 'Chín',
        10 => 'Mười',
        11 => 'Mười Một',
        12 => 'Chạp',
    ];

    /**
     * @internal use {@see LunarCalendar::fromSolar()} or {@see LunarCalendar::lunarDate()}
     */
    public function __construct(
        public int $year,
        public int $month,
        public int $day,
        public bool $isLeapMonth,
        private int $julianDayNumber,
        private int $monthLength,
    ) {
    }

    /**
     * The corresponding solar (Gregorian) date.
     */
    public function toSolar(): SolarDate
    {
        return SolarDate::fromJulianDayNumber($this->julianDayNumber);
    }

    public function julianDayNumber(): int
    {
        return $this->julianDayNumber;
    }

    /**
     * Number of days in this lunar month (29 or 30).
     */
    public function monthLength(): int
    {
        return $this->monthLength;
    }

    public function yearCanChi(): CanChi
    {
        return CanChi::ofYear($this->year);
    }

    public function monthCanChi(): CanChi
    {
        return CanChi::ofMonth($this->year, $this->month);
    }

    public function dayCanChi(): CanChi
    {
        return CanChi::ofDay($this->julianDayNumber);
    }

    /**
     * Zodiac animal of the year, e.g. "Rắn" for Ất Tỵ.
     */
    public function zodiac(): string
    {
        return $this->yearCanChi()->branch->animal();
    }

    /**
     * Traditional month name: Giêng, Hai, ..., Mười Một, Chạp.
     */
    public function monthName(): string
    {
        return self::MONTH_NAMES[$this->month];
    }

    /**
     * Vietnamese description, e.g. "Ngày 15 tháng 2 nhuận năm Quý Mão".
     */
    public function toVietnamese(): string
    {
        return sprintf(
            'Ngày %d tháng %d%s năm %s',
            $this->day,
            $this->month,
            $this->isLeapMonth ? ' nhuận' : '',
            $this->yearCanChi()->name(),
        );
    }

    public function equals(self $other): bool
    {
        return $this->julianDayNumber === $other->julianDayNumber;
    }

    /**
     * Machine-readable form: "2025-01-01", or "2023-L02-15" for a day of a
     * leap month. {@see LunarCalendar::parse()} reads it back.
     */
    public function __toString(): string
    {
        return sprintf('%04d-%s%02d-%02d', $this->year, $this->isLeapMonth ? 'L' : '', $this->month, $this->day);
    }
}
