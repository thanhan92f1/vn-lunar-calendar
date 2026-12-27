<?php

declare(strict_types=1);

namespace VnLunar\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use VnLunar\LunarCalendar;

/**
 * Known-answer test: the first day of every lunar year 1900-2100.
 *
 * tests/Fixtures/cny.txt lists the Chinese New Year dates published by the
 * Hong Kong Observatory ("Gregorian-Lunar Calendar Conversion Table",
 * https://www.hko.gov.hk/en/gts/time/conversion1_text.htm, 1901-2100) and
 * compiled year by year at https://www.pinyin.info/chinese_new_year/.
 *
 * With a UTC+8 offset the same algorithm must reproduce the Chinese table.
 * With UTC+7 it must reproduce it except where the time zone moves a new
 * moon or the December solstice to another civil day; those years are
 * listed below with their sources.
 */
final class NewYearTableTest extends TestCase
{
    /**
     * Vietnamese Tết dates that differ from China.
     *
     * 1985, 2007, 2030, 2053: Hồ Ngọc Đức, "Computing the Vietnamese lunar
     * calendar", https://xemamlich.uhm.vn/calrules_en.html.
     * 1968: North Vietnam adopted UTC+7 for its calendar in August 1967 and
     * celebrated Tết Mậu Thân on 29 January 1968, one day before South
     * Vietnam and China (same source, "Âm lịch Việt Nam qua các thời kỳ").
     */
    private const VIETNAM_DIFFERENCES = [
        1968 => '1968-01-29',
        1985 => '1985-01-21',
        2007 => '2007-02-17',
        2030 => '2030-02-02',
        2053 => '2053-02-18',
    ];

    private static ?LunarCalendar $vietnam = null;
    private static ?LunarCalendar $china = null;

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function chineseNewYear(): iterable
    {
        $lines = file(__DIR__ . '/../Fixtures/cny.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        self::assertIsArray($lines);
        foreach ($lines as $line) {
            $year = (int) substr($line, 0, 4);
            yield (string) $year => [$year, $line];
        }
    }

    public function testFixtureCoversEveryYear(): void
    {
        $years = array_map(static fn (array $row): int => $row[0], iterator_to_array(self::chineseNewYear(), false));
        self::assertSame(range(1900, 2100), $years);
    }

    #[DataProvider('chineseNewYear')]
    public function testReproducesTheChineseCalendarAtUtcPlus8(int $year, string $expected): void
    {
        self::$china ??= new LunarCalendar(LunarCalendar::CHINA_UTC_OFFSET);

        self::assertSame($expected, (string) self::$china->newYearDay($year));
    }

    #[DataProvider('chineseNewYear')]
    public function testVietnameseNewYear(int $year, string $chinese): void
    {
        self::$vietnam ??= new LunarCalendar();
        $expected = self::VIETNAM_DIFFERENCES[$year] ?? $chinese;

        self::assertSame($expected, (string) self::$vietnam->newYearDay($year));
    }
}
