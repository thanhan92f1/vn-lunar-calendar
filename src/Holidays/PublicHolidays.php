<?php

declare(strict_types=1);

namespace VnLunar\Holidays;

use VnLunar\Exception\OutOfRangeException;
use VnLunar\LunarCalendar;
use VnLunar\SolarDate;

/**
 * Vietnamese paid public holidays for employees.
 *
 * Legal basis:
 *  - 2013-2020: Labour Code 2012 (10/2012/QH13), Article 115: 1/1, Tết (5
 *    days), 10/3 lunar, 30/4, 1/5, 2/9.
 *  - from 2021: Labour Code 2019 (45/2019/QH14), Article 112: 2/9 becomes
 *    two days (2/9 plus an adjacent day).
 *  - from 2026: Resolution 28/2026/QH16 (effective 1/7/2026) adds Vietnamese
 *    Culture Day, 24/11.
 *  - from 2027: Law 52/2026/QH16 amending the Labour Code (effective
 *    1/3/2027) adds 27/7 and codifies 24/11: 13 days in total.
 *
 * The Prime Minister fixes the exact five Tết days and the second National
 * Day every year; this class uses configurable defaults for them.
 */
final class PublicHolidays
{
    public const MIN_YEAR = 2013;

    private readonly LunarCalendar $calendar;

    /** @var array<int, list<Holiday>> */
    private array $cache = [];

    /**
     * @param int $tetDaysBeforeNewYear how many of the five Tết days fall before
     *                                  lunar 1/1 (0-4; default 1 = the last day
     *                                  of the old year)
     */
    public function __construct(
        ?LunarCalendar $calendar = null,
        private readonly int $tetDaysBeforeNewYear = 1,
        private readonly NationalDayExtra $nationalDayExtra = NationalDayExtra::Auto,
    ) {
        if ($tetDaysBeforeNewYear < 0 || $tetDaysBeforeNewYear > 4) {
            throw new \InvalidArgumentException('Between 0 and 4 Tết days can fall before lunar New Year.');
        }
        $this->calendar = $calendar ?? new LunarCalendar();
    }

    /**
     * All holidays of a solar year in chronological order.
     *
     * @return list<Holiday>
     */
    public function forYear(int $year): array
    {
        if ($year < self::MIN_YEAR || $year > LunarCalendar::MAX_YEAR) {
            throw new OutOfRangeException(sprintf(
                'Public holidays are available for %d-%d, got %d.',
                self::MIN_YEAR,
                LunarCalendar::MAX_YEAR,
                $year,
            ));
        }
        if (isset($this->cache[$year])) {
            return $this->cache[$year];
        }

        $holidays = [new Holiday(HolidayKind::NewYear, SolarDate::of($year, 1, 1))];

        $tet = $this->calendar->newYearDay($year);
        for ($i = 0; $i < 5; ++$i) {
            $day = $tet->addDays($i - $this->tetDaysBeforeNewYear);
            $holidays[] = new Holiday(HolidayKind::LunarNewYear, $day, $i + 1);
        }

        $holidays[] = new Holiday(HolidayKind::HungKings, $this->calendar->toSolar($year, 3, 10));
        $holidays[] = new Holiday(HolidayKind::ReunificationDay, SolarDate::of($year, 4, 30));
        $holidays[] = new Holiday(HolidayKind::LabourDay, SolarDate::of($year, 5, 1));

        if ($year >= 2027) {
            $holidays[] = new Holiday(HolidayKind::WarInvalidsAndMartyrsDay, SolarDate::of($year, 7, 27));
        }

        $nationalDay = SolarDate::of($year, 9, 2);
        if ($year >= 2021) {
            $extra = $nationalDay->addDays($this->nationalDayExtraIsAfter($nationalDay) ? 1 : -1);
            [$first, $second] = $extra->compare($nationalDay) < 0 ? [$extra, $nationalDay] : [$nationalDay, $extra];
            $holidays[] = new Holiday(HolidayKind::NationalDay, $first, 1);
            $holidays[] = new Holiday(HolidayKind::NationalDay, $second, 2);
        } else {
            $holidays[] = new Holiday(HolidayKind::NationalDay, $nationalDay);
        }

        if ($year >= 2026) {
            $holidays[] = new Holiday(HolidayKind::CultureDay, SolarDate::of($year, 11, 24));
        }

        usort($holidays, static fn (Holiday $a, Holiday $b): int => $a->date->compare($b->date));

        return $this->cache[$year] = $holidays;
    }

    /**
     * The holiday on a date, or null for an ordinary day.
     */
    public function holidayOn(SolarDate|\DateTimeInterface $date): ?Holiday
    {
        if ($date instanceof \DateTimeInterface) {
            $date = SolarDate::fromDateTime($date);
        }
        foreach ($this->forYear($date->year) as $holiday) {
            if ($holiday->date->equals($date)) {
                return $holiday;
            }
        }

        return null;
    }

    public function isHoliday(SolarDate|\DateTimeInterface $date): bool
    {
        return $this->holidayOn($date) !== null;
    }

    /**
     * Compensatory days off: a holiday that falls on a weekly rest day is
     * replaced by the next working day (Labour Code 2019, Art. 111(3)). The
     * official schedule may differ when the government swaps working days.
     *
     * @param list<int> $weeklyRestDays ISO weekdays (1 = Monday ... 7 = Sunday)
     *
     * @return list<CompensatoryDay>
     */
    public function compensatoryDays(int $year, array $weeklyRestDays = [6, 7]): array
    {
        foreach ($weeklyRestDays as $weekday) {
            if ($weekday < 1 || $weekday > 7) {
                throw new \InvalidArgumentException(sprintf('Invalid ISO weekday %d.', $weekday));
            }
        }
        if (count(array_unique($weeklyRestDays)) >= 7) {
            throw new \InvalidArgumentException('At least one weekday must be a working day.');
        }

        $holidays = $this->forYear($year);
        $taken = [];
        foreach ($holidays as $holiday) {
            $taken[$holiday->date->julianDayNumber()] = true;
        }

        $result = [];
        foreach ($holidays as $holiday) {
            if (!in_array($holiday->date->dayOfWeek(), $weeklyRestDays, true)) {
                continue;
            }
            $candidate = $holiday->date->addDays(1);
            while (
                isset($taken[$candidate->julianDayNumber()])
                || in_array($candidate->dayOfWeek(), $weeklyRestDays, true)
            ) {
                $candidate = $candidate->addDays(1);
            }
            $taken[$candidate->julianDayNumber()] = true;
            $result[] = new CompensatoryDay($candidate, $holiday);
        }

        return $result;
    }

    private function nationalDayExtraIsAfter(SolarDate $nationalDay): bool
    {
        return match ($this->nationalDayExtra) {
            NationalDayExtra::Before => false,
            NationalDayExtra::After => true,
            NationalDayExtra::Auto => in_array($nationalDay->dayOfWeek(), [1, 4, 7], true),
        };
    }
}
