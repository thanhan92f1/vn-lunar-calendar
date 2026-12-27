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
 * With the Chinese meridian (UTC+8, Beijing mean time before 1929) the same
 * algorithm must reproduce the Chinese table.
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
     * 1903, 1935, 1965, 1969: the new moon falls between 16:00 and 17:00 UT,
     * i.e. before midnight at UTC+7 but after midnight at UTC+8. Printed
     * almanacs of 1903-1965 still followed the Chinese (UTC+8) calendar; the
     * library applies the modern UTC+7 rule throughout, see the README.
     */
    private const VIETNAM_DIFFERENCES = [
        1903 => '1903-01-28',
        1935 => '1935-02-03',
        1965 => '1965-02-01',
        1968 => '1968-01-29',
        1969 => '1969-02-16',
        1985 => '1985-01-21',
        2007 => '2007-02-17',
        2030 => '2030-02-02',
        2053 => '2053-02-18',
    ];

    /**
     * Until 1928 the Chinese calendar was reckoned in Beijing local mean time
     * (116°24' E); UTC+8 has been used since 1929.
     */
    private const BEIJING_MEAN_TIME = 116.4 / 15.0;

    private static ?LunarCalendar $vietnam = null;
    private static ?LunarCalendar $china = null;
    private static ?LunarCalendar $beijing = null;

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
    public function testReproducesTheChineseCalendar(int $year, string $expected): void
    {
        if ($year < 1929) {
            $calendar = self::$beijing ??= new LunarCalendar(self::BEIJING_MEAN_TIME);
        } else {
            $calendar = self::$china ??= new LunarCalendar(LunarCalendar::CHINA_UTC_OFFSET);
        }

        self::assertSame($expected, (string) $calendar->newYearDay($year));
    }

    #[DataProvider('chineseNewYear')]
    public function testVietnameseNewYear(int $year, string $chinese): void
    {
        self::$vietnam ??= new LunarCalendar();
        $expected = self::VIETNAM_DIFFERENCES[$year] ?? $chinese;

        self::assertSame($expected, (string) self::$vietnam->newYearDay($year));
    }
}
