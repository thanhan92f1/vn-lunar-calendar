<?php

declare(strict_types=1);

namespace VnLunar\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use VnLunar\Internal\Astronomy;
use VnLunar\LunarCalendar;
use VnLunar\SolarDate;

/**
 * Property tests over the whole supported range, every single day.
 */
final class RoundTripTest extends TestCase
{
    /**
     * @return iterable<string, array{float}>
     */
    public static function offsets(): iterable
    {
        yield 'Vietnam UTC+7' => [LunarCalendar::VIETNAM_UTC_OFFSET];
        yield 'China UTC+8' => [LunarCalendar::CHINA_UTC_OFFSET];
    }

    #[DataProvider('offsets')]
    public function testEveryDayConvertsBackAndForth(float $offset): void
    {
        $calendar = new LunarCalendar($offset);
        $first = Astronomy::jdnFromGregorian(LunarCalendar::MIN_YEAR, 1, 1);
        $last = Astronomy::jdnFromGregorian(LunarCalendar::MAX_YEAR, 12, 31);
        $failures = [];
        $previous = null;

        for ($jdn = $first; $jdn <= $last; ++$jdn) {
            $solar = SolarDate::fromJulianDayNumber($jdn);
            $lunar = $calendar->fromSolarDate($solar);

            if ($lunar->julianDayNumber() !== $jdn || !$lunar->toSolar()->equals($solar)) {
                $failures[] = sprintf('%s -> %s does not map back', $solar, $lunar);
            }
            if ($lunar->year >= LunarCalendar::MIN_YEAR) {
                $back = $calendar->toSolar($lunar->year, $lunar->month, $lunar->day, $lunar->isLeapMonth);
                if (!$back->equals($solar)) {
                    $failures[] = sprintf('%s -> %s -> %s', $solar, $lunar, $back);
                }
            }
            if ($previous !== null) {
                $continues = $lunar->day === $previous->day + 1
                    && $lunar->month === $previous->month
                    && $lunar->isLeapMonth === $previous->isLeapMonth;
                $newMonth = $lunar->day === 1 && $previous->day === $previous->monthLength();
                if (!$continues && !$newMonth) {
                    $failures[] = sprintf('%s follows %s', $lunar, $previous);
                }
            }
            if (count($failures) > 20) {
                break;
            }
            $previous = $lunar;
        }

        self::assertSame([], $failures);
        $this->addToAssertionCount(max(0, $last - $first));
    }

    #[DataProvider('offsets')]
    public function testYearStructure(float $offset): void
    {
        $calendar = new LunarCalendar($offset);
        $leapYears = 0;

        for ($year = LunarCalendar::MIN_YEAR; $year <= LunarCalendar::MAX_YEAR; ++$year) {
            $lunarYear = $calendar->year($year);
            $count = count($lunarYear->months);
            $days = $lunarYear->lengthInDays();

            self::assertContains($count, [12, 13], "months in $year");
            if ($count === 13) {
                ++$leapYears;
                self::assertNotNull($lunarYear->leapMonth());
                self::assertGreaterThanOrEqual(383, $days, "days in $year");
                self::assertLessThanOrEqual(385, $days, "days in $year");
            } else {
                self::assertNull($lunarYear->leapMonth());
                self::assertGreaterThanOrEqual(353, $days, "days in $year");
                self::assertLessThanOrEqual(355, $days, "days in $year");
            }

            $numbers = [];
            foreach ($lunarYear->months as $month) {
                self::assertContains($month->length, [29, 30]);
                if (!$month->isLeap) {
                    $numbers[] = $month->number;
                }
            }
            self::assertSame(range(1, 12), $numbers, "month numbers in $year");

            // Tết always falls between 21 January and 20 February.
            $tet = $lunarYear->newYearDay();
            self::assertSame($year, $tet->year);
            self::assertTrue(
                ($tet->month === 1 && $tet->day >= 21) || ($tet->month === 2 && $tet->day <= 20),
                "Tết $year on $tet",
            );

            // The next year starts the day after this one ends.
            if ($year < LunarCalendar::MAX_YEAR) {
                self::assertSame(
                    $lunarYear->lastDay()->julianDayNumber() + 1,
                    $calendar->year($year + 1)->newYearDay()->julianDayNumber(),
                );
            }
        }

        // 7 leap years per 19-year Metonic cycle: about 110 in 300 years.
        self::assertGreaterThanOrEqual(108, $leapYears);
        self::assertLessThanOrEqual(112, $leapYears);
    }
}
