<?php

declare(strict_types=1);

namespace VnLunar\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use VnLunar\Exception\InvalidDateException;
use VnLunar\Exception\OutOfRangeException;
use VnLunar\LunarCalendar;
use VnLunar\SolarDate;

final class LunarCalendarTest extends TestCase
{
    private static ?LunarCalendar $calendar = null;

    private static function calendar(): LunarCalendar
    {
        return self::$calendar ??= new LunarCalendar();
    }

    /**
     * Giỗ Tổ Hùng Vương (10/3 lunar), as announced for those years.
     *
     * @return iterable<string, array{int, string}>
     */
    public static function hungKings(): iterable
    {
        yield '2023' => [2023, '2023-04-29'];
        yield '2024' => [2024, '2024-04-18'];
        yield '2025' => [2025, '2025-04-07'];
        yield '2026' => [2026, '2026-04-26'];
    }

    #[DataProvider('hungKings')]
    public function testHungKingsCommemoration(int $year, string $expected): void
    {
        self::assertSame($expected, (string) self::calendar()->toSolar($year, 3, 10));
        $lunar = self::calendar()->fromSolarDate(SolarDate::parse($expected));
        self::assertSame([$year, 3, 10, false], [$lunar->year, $lunar->month, $lunar->day, $lunar->isLeapMonth]);
    }

    /**
     * Leap months. 1984/1985 from Hồ Ngọc Đức's worked example; 1987 from the
     * Vietnamese almanac at https://www.xemlicham.com/am-lich/nam/1987 (leap
     * month 7 from 24/8/1987, while China had leap month 6); the others
     * agree with the Hong Kong Observatory tables.
     *
     * @return iterable<string, array{int, ?int}>
     */
    public static function leapMonths(): iterable
    {
        yield '1984 (China: leap 10)' => [1984, null];
        yield '1985 (Vietnam only)' => [1985, 2];
        yield '1987 (China: leap 6)' => [1987, 7];
        yield '2001' => [2001, 4];
        yield '2004' => [2004, 2];
        yield '2006' => [2006, 7];
        yield '2009' => [2009, 5];
        yield '2012' => [2012, 4];
        yield '2014' => [2014, 9];
        yield '2017' => [2017, 6];
        yield '2020' => [2020, 4];
        yield '2023' => [2023, 2];
        yield '2024' => [2024, null];
        yield '2025' => [2025, 6];
        yield '2026' => [2026, null];
        yield '2028' => [2028, 5];
        yield '2031' => [2031, 3];
    }

    #[DataProvider('leapMonths')]
    public function testLeapMonth(int $year, ?int $expected): void
    {
        self::assertSame($expected, self::calendar()->leapMonth($year));
        self::assertSame($expected !== null, self::calendar()->year($year)->isLeapYear());
    }

    public function testChineseCalendarHasLeap10In1984(): void
    {
        self::assertSame(10, (new LunarCalendar(LunarCalendar::CHINA_UTC_OFFSET))->leapMonth(1984));
        self::assertNull((new LunarCalendar(LunarCalendar::CHINA_UTC_OFFSET))->leapMonth(1985));
    }

    public function testVietnameseAndChineseLeapMonthsDifferIn1987(): void
    {
        self::assertSame('1987-08-24', (string) self::calendar()->toSolar(1987, 7, 1, true));
        self::assertSame(6, (new LunarCalendar(LunarCalendar::CHINA_UTC_OFFSET))->leapMonth(1987));
    }

    public function testWorkedExample1984And1985(): void
    {
        $y1984 = self::calendar()->year(1984);
        self::assertSame('1984-02-02', (string) $y1984->newYearDay());
        self::assertSame('1984-11-23', (string) $y1984->month(11)?->firstDay);
        self::assertSame('1984-12-21', (string) $y1984->month(11)?->lastDay());
        self::assertSame('1984-01-03', (string) self::calendar()->year(1983)->month(12)?->firstDay);

        $leap = self::calendar()->year(1985)->month(2, true);
        self::assertNotNull($leap);
        self::assertSame('1985-03-21', (string) $leap->firstDay);
        self::assertSame('1985-04-19', (string) $leap->lastDay());
        self::assertSame('1986-01-09', (string) self::calendar()->year(1985)->month(11)?->lastDay());
    }

    public function testRecentLeapMonthsStartOnTheRightDay(): void
    {
        self::assertSame('2020-05-23', (string) self::calendar()->toSolar(2020, 4, 1, true));
        self::assertSame('2023-03-22', (string) self::calendar()->toSolar(2023, 2, 1, true));
        self::assertSame('2023-04-19', (string) self::calendar()->year(2023)->month(2, true)?->lastDay());
        self::assertSame('2025-07-25', (string) self::calendar()->toSolar(2025, 6, 1, true));
    }

    public function testTetOffensive1968(): void
    {
        // North Vietnam (UTC+7) celebrated Tết on 29 January 1968, the South
        // (still on UTC+8) on 30 January.
        self::assertSame('1968-01-29', (string) self::calendar()->newYearDay(1968));
        self::assertSame('1968-01-30', (string) (new LunarCalendar(8.0))->newYearDay(1968));
    }

    public function testFromSolarBeforeTetBelongsToThePreviousYear(): void
    {
        $lunar = self::calendar()->fromSolar(2025, 1, 28);
        self::assertSame('2024-12-29', (string) $lunar);
        self::assertSame(29, $lunar->monthLength());

        $first = self::calendar()->fromSolar(1900, 1, 1);
        self::assertSame(1899, $first->year);
        self::assertSame(12, $first->month);
    }

    public function testLeapDateStringRoundTrip(): void
    {
        $date = self::calendar()->fromSolar(2023, 4, 5);
        self::assertTrue($date->isLeapMonth);
        self::assertSame('2023-L02-15', (string) $date);
        self::assertTrue(self::calendar()->parse('2023-L02-15')->equals($date));
        self::assertTrue(self::calendar()->parse('2023-l2-15')->equals($date));
        self::assertSame('Ngày 15 tháng 2 nhuận năm Quý Mão', $date->toVietnamese());
    }

    public function testCanChiOfTet2025(): void
    {
        $tet = self::calendar()->fromSolar(2025, 1, 29);
        self::assertSame('2025-01-01', (string) $tet);
        self::assertSame('Ất Tỵ', $tet->yearCanChi()->name());
        self::assertSame('Mậu Dần', $tet->monthCanChi()->name());
        self::assertSame('Mậu Tuất', $tet->dayCanChi()->name());
        self::assertSame('Rắn', $tet->zodiac());
        self::assertSame('Giêng', $tet->monthName());
    }

    public function testValidation(): void
    {
        self::assertTrue(self::calendar()->isValid(2023, 2, 29, true));
        self::assertFalse(self::calendar()->isValid(2024, 2, 1, true));
        self::assertFalse(self::calendar()->isValid(2024, 13, 1));
        self::assertFalse(self::calendar()->isValid(2024, 1, 0));
        self::assertFalse(self::calendar()->isValid(1899, 1, 1));

        $short = null;
        foreach (self::calendar()->year(2024)->months as $month) {
            if ($month->length === 29) {
                $short = $month;
                break;
            }
        }
        self::assertNotNull($short);
        self::assertFalse(self::calendar()->isValid(2024, $short->number, 30, $short->isLeap));
        self::assertFalse($short->isFull());
    }

    public function testInvalidLeapMonthThrows(): void
    {
        $this->expectException(InvalidDateException::class);
        self::calendar()->toSolar(2024, 2, 1, true);
    }

    public function testInvalidSolarDateThrows(): void
    {
        $this->expectException(InvalidDateException::class);
        self::calendar()->fromSolar(2023, 2, 29);
    }

    public function testMalformedStringThrows(): void
    {
        $this->expectException(InvalidDateException::class);
        self::calendar()->parse('15/2/2023');
    }

    /**
     * @return iterable<string, array{callable(LunarCalendar): mixed}>
     */
    public static function outOfRange(): iterable
    {
        yield 'solar 1899' => [static fn (LunarCalendar $c): mixed => $c->fromSolar(1899, 12, 31)];
        yield 'solar 2200' => [static fn (LunarCalendar $c): mixed => $c->fromSolar(2200, 1, 1)];
        yield 'lunar 2200' => [static fn (LunarCalendar $c): mixed => $c->toSolar(2200, 1, 1)];
        yield 'year 1899' => [static fn (LunarCalendar $c): mixed => $c->year(1899)];
        yield 'solar terms 2200' => [static fn (LunarCalendar $c): mixed => $c->solarTerms(2200)];
    }

    /**
     * @param callable(LunarCalendar): mixed $call
     */
    #[DataProvider('outOfRange')]
    public function testOutOfRange(callable $call): void
    {
        $this->expectException(OutOfRangeException::class);
        $call(self::calendar());
    }

    public function testRejectsAbsurdOffsets(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new LunarCalendar(15.0);
    }

    public function testFromDateTimeUsesTheLocalCalendarDate(): void
    {
        $date = new \DateTimeImmutable('2025-01-28 23:30:00', new \DateTimeZone('Asia/Ho_Chi_Minh'));
        self::assertSame('2024-12-29', (string) self::calendar()->fromDateTime($date));
        $tokyo = $date->setTimezone(new \DateTimeZone('Asia/Tokyo'));
        self::assertSame('2025-01-01', (string) self::calendar()->fromDateTime($tokyo));
    }
}
