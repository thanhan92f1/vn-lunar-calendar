<?php

declare(strict_types=1);

namespace VnLunar;

use VnLunar\Exception\InvalidDateException;
use VnLunar\Exception\OutOfRangeException;
use VnLunar\Internal\Astronomy;

/**
 * Vietnamese lunisolar calendar computed from astronomical rules.
 *
 * Rules (as described by Hồ Ngọc Đức for the Vietnamese calendar):
 *
 *  1. A month begins on the civil day that contains the new moon.
 *  2. The month that contains the December solstice is month 11.
 *  3. If 13 months lie between two consecutive month-11s, the first of them
 *     after the first solstice that contains no principal term is the leap
 *     month and repeats the number of the month before it.
 *  4. Days are counted in local time at the meridian given by the UTC offset
 *     (UTC+7 for Vietnam since 1968 in the North and 1976 nationwide).
 */
final class LunarCalendar
{
    public const VIETNAM_UTC_OFFSET = 7.0;

    /** UTC offset of the Chinese calendar (120°E). */
    public const CHINA_UTC_OFFSET = 8.0;

    public const MIN_YEAR = 1900;
    public const MAX_YEAR = 2199;

    /** @var array<int, LunarYear> */
    private array $years = [];

    /** @var array<int, array{starts: list<int>, labels: list<array{int, bool}>}> */
    private array $spans = [];

    /** @var array<int, int> */
    private array $month11Starts = [];

    /**
     * @param float $utcOffsetHours offset used to decide on which civil day an
     *                              astronomical event falls (7.0 for Vietnam)
     */
    public function __construct(private readonly float $utcOffsetHours = self::VIETNAM_UTC_OFFSET)
    {
        if (!is_finite($utcOffsetHours) || $utcOffsetHours < -12.0 || $utcOffsetHours > 14.0) {
            throw new \InvalidArgumentException('The UTC offset must be between -12 and +14 hours.');
        }
    }

    public function utcOffset(): float
    {
        return $this->utcOffsetHours;
    }

    /**
     * Converts a solar date to the lunar calendar.
     *
     * @throws InvalidDateException when the solar date does not exist
     * @throws OutOfRangeException  outside 1900-01-01 .. 2199-12-31
     */
    public function fromSolar(int $year, int $month, int $day): LunarDate
    {
        return $this->fromSolarDate(SolarDate::of($year, $month, $day));
    }

    /**
     * Converts the calendar date of a DateTime (in its own time zone).
     */
    public function fromDateTime(\DateTimeInterface $dateTime): LunarDate
    {
        return $this->fromSolarDate(SolarDate::fromDateTime($dateTime));
    }

    public function fromSolarDate(SolarDate $date): LunarDate
    {
        if ($date->year < self::MIN_YEAR || $date->year > self::MAX_YEAR) {
            throw new OutOfRangeException(sprintf(
                'Solar date %s is outside the supported range %d-%d.',
                $date,
                self::MIN_YEAR,
                self::MAX_YEAR,
            ));
        }

        $jdn = $date->julianDayNumber();
        $lunarYear = $this->buildYear($date->year);
        if ($jdn < $lunarYear->newYearDay()->julianDayNumber()) {
            $lunarYear = $this->buildYear($date->year - 1);
        }

        foreach ($lunarYear->months as $month) {
            $first = $month->firstDay->julianDayNumber();
            if ($jdn >= $first && $jdn < $first + $month->length) {
                return new LunarDate(
                    $month->year,
                    $month->number,
                    $jdn - $first + 1,
                    $month->isLeap,
                    $jdn,
                    $month->length,
                );
            }
        }

        throw new \LogicException(sprintf('No lunar month contains %s.', $date)); // @codeCoverageIgnore
    }

    /**
     * Builds a validated lunar date.
     *
     * @throws InvalidDateException when the date does not exist in that year
     * @throws OutOfRangeException  when the year is outside 1900..2199
     */
    public function lunarDate(int $year, int $month, int $day, bool $leapMonth = false): LunarDate
    {
        $lunarYear = $this->year($year);
        if ($month < 1 || $month > 12) {
            throw new InvalidDateException(sprintf('Lunar month must be 1-12, got %d.', $month));
        }
        $lunarMonth = $lunarYear->month($month, $leapMonth);
        if ($lunarMonth === null) {
            throw new InvalidDateException(sprintf('Lunar year %d has no leap month %d.', $year, $month));
        }
        if ($day < 1 || $day > $lunarMonth->length) {
            throw new InvalidDateException(sprintf(
                'Lunar month %d%s/%d has %d days, got day %d.',
                $month,
                $leapMonth ? ' (leap)' : '',
                $year,
                $lunarMonth->length,
                $day,
            ));
        }
        $jdn = $lunarMonth->firstDay->julianDayNumber() + $day - 1;

        return new LunarDate($year, $month, $day, $leapMonth, $jdn, $lunarMonth->length);
    }

    /**
     * Converts a lunar date to the solar calendar.
     *
     * @throws InvalidDateException
     * @throws OutOfRangeException
     */
    public function toSolar(int $year, int $month, int $day, bool $leapMonth = false): SolarDate
    {
        return $this->lunarDate($year, $month, $day, $leapMonth)->toSolar();
    }

    /**
     * Whether the lunar date exists (e.g. day 30 of a 29-day month does not).
     * Years outside the supported range are reported as invalid.
     */
    public function isValid(int $year, int $month, int $day, bool $leapMonth = false): bool
    {
        try {
            $this->lunarDate($year, $month, $day, $leapMonth);
        } catch (InvalidDateException | OutOfRangeException) {
            return false;
        }

        return true;
    }

    /**
     * Parses "YYYY-MM-DD" or, for a leap month, "YYYY-LMM-DD" (as produced by
     * {@see LunarDate::__toString()}). Month and day may have one digit.
     *
     * @throws InvalidDateException
     * @throws OutOfRangeException
     */
    public function parse(string $value): LunarDate
    {
        if (preg_match('/^(\d{4})-(L?)(\d{1,2})-(\d{1,2})$/i', trim($value), $m) !== 1) {
            throw new InvalidDateException(sprintf(
                '"%s" is not a lunar date in YYYY-MM-DD or YYYY-LMM-DD form.',
                $value,
            ));
        }

        return $this->lunarDate((int) $m[1], (int) $m[3], (int) $m[4], $m[2] !== '');
    }

    /**
     * All months of a lunar year.
     *
     * @throws OutOfRangeException
     */
    public function year(int $year): LunarYear
    {
        if ($year < self::MIN_YEAR || $year > self::MAX_YEAR) {
            throw new OutOfRangeException(sprintf(
                'Lunar year %d is outside the supported range %d-%d.',
                $year,
                self::MIN_YEAR,
                self::MAX_YEAR,
            ));
        }

        return $this->buildYear($year);
    }

    /**
     * Number of the leap month of a lunar year, or null for a 12-month year.
     */
    public function leapMonth(int $year): ?int
    {
        return $this->year($year)->leapMonth();
    }

    /**
     * Tết Nguyên Đán (lunar 1/1) of the given year.
     */
    public function newYearDay(int $year): SolarDate
    {
        return $this->year($year)->newYearDay();
    }

    /**
     * The 24 solar terms that begin in a solar year, in chronological order
     * (Tiểu hàn in early January through Đông chí in late December).
     *
     * @return list<SolarTermEvent>
     */
    public function solarTerms(int $year): array
    {
        $this->assertSolarYear($year);
        $events = [];
        $estimate = Astronomy::jdnFromGregorian($year, 1, 6) - 0.5;
        for ($i = 0; $i < 24; ++$i) {
            $term = SolarTerm::from((SolarTerm::TieuHan->value + $i) % 24);
            $instant = Astronomy::sunReachesLongitude($term->longitude(), $estimate + $i * 365.2422 / 24.0);
            $events[] = new SolarTermEvent(
                $term,
                SolarDate::fromJulianDayNumber(Astronomy::localJdn($instant, $this->utcOffsetHours)),
                self::instantToDateTime($instant),
            );
        }

        return $events;
    }

    /**
     * The solar term in effect on a solar date. A term that begins during the
     * day counts for that whole day.
     */
    public function solarTermOn(int $year, int $month, int $day): SolarTerm
    {
        $date = SolarDate::of($year, $month, $day);
        $this->assertSolarYear($date->year);
        $endOfDay = Astronomy::localMidnight($date->julianDayNumber() + 1, $this->utcOffsetHours);

        return SolarTerm::fromLongitude(Astronomy::sunLongitude($endOfDay));
    }

    private function assertSolarYear(int $year): void
    {
        if ($year < self::MIN_YEAR || $year > self::MAX_YEAR) {
            throw new OutOfRangeException(sprintf(
                'Year %d is outside the supported range %d-%d.',
                $year,
                self::MIN_YEAR,
                self::MAX_YEAR,
            ));
        }
    }

    private static function instantToDateTime(float $jdUt): \DateTimeImmutable
    {
        $seconds = (int) round(($jdUt - 2440587.5) * 86400.0);

        return new \DateTimeImmutable('@' . $seconds);
    }

    /**
     * Lunar year without range checks (1899 is needed for January 1900).
     */
    private function buildYear(int $year): LunarYear
    {
        if (isset($this->years[$year])) {
            return $this->years[$year];
        }

        // Months 1-10 come from the span that starts at the solstice of the
        // previous solar year, months 11-12 from the span of this solar year.
        $previous = $this->span($year - 1);
        $current = $this->span($year);

        $months = [];
        foreach ([[$previous, false], [$current, true]] as [$span, $lateMonths]) {
            foreach ($span['labels'] as $i => [$number, $leap]) {
                if (($number >= 11) !== $lateMonths) {
                    continue;
                }
                $start = $span['starts'][$i];
                $months[] = new LunarMonth(
                    $year,
                    $number,
                    $leap,
                    SolarDate::fromJulianDayNumber($start),
                    $span['starts'][$i + 1] - $start,
                );
            }
        }

        return $this->years[$year] = new LunarYear($year, $months);
    }

    /**
     * Months from month 11 of solar year $year up to (excluding) month 11 of
     * the next year. "starts" holds one more entry than "labels": the start of
     * the next month 11.
     *
     * @return array{starts: list<int>, labels: list<array{int, bool}>}
     */
    private function span(int $year): array
    {
        if (isset($this->spans[$year])) {
            return $this->spans[$year];
        }

        $first = $this->month11Start($year);
        $end = $this->month11Start($year + 1);

        $k = Astronomy::lunationAtOrBefore(Astronomy::localMidnight($first + 1, $this->utcOffsetHours));
        $starts = [];
        do {
            $start = Astronomy::localJdn(Astronomy::newMoon($k), $this->utcOffsetHours);
            $starts[] = $start;
            ++$k;
        } while ($start < $end);

        $count = count($starts) - 1;
        if ($count !== 12 && $count !== 13) {
            // @codeCoverageIgnoreStart
            throw new \LogicException(sprintf('Unexpected %d months after the %d solstice.', $count, $year));
            // @codeCoverageIgnoreEnd
        }

        $leapIndex = null;
        if ($count === 13) {
            for ($i = 1; $i < 13; ++$i) {
                if (!$this->hasPrincipalTerm($starts[$i], $starts[$i + 1])) {
                    $leapIndex = $i;
                    break;
                }
            }
            if ($leapIndex === null) {
                // @codeCoverageIgnoreStart
                throw new \LogicException(sprintf('No month without a principal term after the %d solstice.', $year));
                // @codeCoverageIgnoreEnd
            }
        }

        $labels = [];
        $number = 10;
        for ($i = 0; $i < $count; ++$i) {
            $leap = $i === $leapIndex;
            if (!$leap) {
                $number = $number % 12 + 1;
            }
            $labels[] = [$number, $leap];
        }

        return $this->spans[$year] = ['starts' => $starts, 'labels' => $labels];
    }

    /**
     * Whether a principal term (solar longitude multiple of 30°) begins on a
     * civil day in [$startJdn, $endJdn).
     */
    private function hasPrincipalTerm(int $startJdn, int $endJdn): bool
    {
        $atStart = Astronomy::sunLongitude(Astronomy::localMidnight($startJdn, $this->utcOffsetHours));
        $atEnd = Astronomy::sunLongitude(Astronomy::localMidnight($endJdn, $this->utcOffsetHours));

        return (int) floor($atStart / 30.0) !== (int) floor($atEnd / 30.0);
    }

    /**
     * Civil day on which month 11 (the month containing the December
     * solstice) of a solar year begins.
     */
    private function month11Start(int $year): int
    {
        if (isset($this->month11Starts[$year])) {
            return $this->month11Starts[$year];
        }

        $solstice = Astronomy::sunReachesLongitude(270.0, Astronomy::jdnFromGregorian($year, 12, 21) + 0.0);
        $solsticeDay = Astronomy::localJdn($solstice, $this->utcOffsetHours);
        $k = Astronomy::lunationAtOrBefore(Astronomy::localMidnight($solsticeDay + 1, $this->utcOffsetHours));

        return $this->month11Starts[$year] = Astronomy::localJdn(Astronomy::newMoon($k), $this->utcOffsetHours);
    }
}
