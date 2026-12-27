<?php

declare(strict_types=1);

namespace VnLunar\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use VnLunar\Exception\OutOfRangeException;
use VnLunar\Holidays\CompensatoryDay;
use VnLunar\Holidays\Holiday;
use VnLunar\Holidays\HolidayKind;
use VnLunar\Holidays\NationalDayExtra;
use VnLunar\Holidays\PublicHolidays;
use VnLunar\SolarDate;

final class PublicHolidaysTest extends TestCase
{
    /**
     * @param list<Holiday> $holidays
     *
     * @return list<string>
     */
    private static function dates(array $holidays): array
    {
        return array_map(static fn (Holiday $h): string => (string) $h->date, $holidays);
    }

    /**
     * @param list<CompensatoryDay> $days
     *
     * @return list<string>
     */
    private static function compensatory(array $days): array
    {
        return array_map(static fn (CompensatoryDay $d): string => (string) $d->date, $days);
    }

    /**
     * @param list<Holiday> $holidays
     *
     * @return list<Holiday>
     */
    private static function ofKind(array $holidays, HolidayKind $kind): array
    {
        return array_values(array_filter($holidays, static fn (Holiday $h): bool => $h->kind === $kind));
    }

    public function testYear2025(): void
    {
        self::assertSame([
            '2025-01-01',
            '2025-01-28', '2025-01-29', '2025-01-30', '2025-01-31', '2025-02-01',
            '2025-04-07',
            '2025-04-30',
            '2025-05-01',
            '2025-09-01', '2025-09-02',
        ], self::dates((new PublicHolidays())->forYear(2025)));
    }

    public function testYear2026AddsCultureDay(): void
    {
        $holidays = (new PublicHolidays())->forYear(2026);
        self::assertCount(12, $holidays);
        $last = $holidays[count($holidays) - 1];
        self::assertSame(HolidayKind::CultureDay, $last->kind);
        self::assertSame('2026-11-24', (string) $last->date);
        self::assertSame('Ngày Văn hóa Việt Nam', $last->name());
        // Giỗ Tổ 2026 is Sunday 26 April.
        self::assertSame(HolidayKind::HungKings, (new PublicHolidays())->holidayOn(SolarDate::of(2026, 4, 26))?->kind);
    }

    public function testYear2027Has13Days(): void
    {
        $holidays = (new PublicHolidays())->forYear(2027);
        self::assertCount(13, $holidays);
        self::assertContains('2027-07-27', self::dates($holidays));
        self::assertNotContains('2026-07-27', self::dates((new PublicHolidays())->forYear(2026)));
    }

    public function testBefore2021NationalDayIsOneDay(): void
    {
        $holidays = (new PublicHolidays())->forYear(2020);
        self::assertCount(10, $holidays);
        $national = self::ofKind($holidays, HolidayKind::NationalDay);
        self::assertSame(['2020-09-02'], self::dates($national));
    }

    /**
     * Second National Day holiday as announced for 2021-2026.
     *
     * @return iterable<string, array{int, list<string>}>
     */
    public static function nationalDays(): iterable
    {
        yield '2021 Thursday' => [2021, ['2021-09-02', '2021-09-03']];
        yield '2022 Friday' => [2022, ['2022-09-01', '2022-09-02']];
        yield '2023 Saturday' => [2023, ['2023-09-01', '2023-09-02']];
        yield '2024 Monday' => [2024, ['2024-09-02', '2024-09-03']];
        yield '2025 Tuesday' => [2025, ['2025-09-01', '2025-09-02']];
        yield '2026 Wednesday' => [2026, ['2026-09-01', '2026-09-02']];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('nationalDays')]
    public function testNationalDayHeuristic(int $year, array $expected): void
    {
        $holidays = (new PublicHolidays())->forYear($year);
        $national = self::ofKind($holidays, HolidayKind::NationalDay);
        self::assertSame($expected, self::dates($national));
        self::assertSame([1, 2], array_map(static fn (Holiday $h): int => $h->dayIndex, $national));
    }

    public function testNationalDayOverride(): void
    {
        $holidays = new PublicHolidays(nationalDayExtra: NationalDayExtra::After);
        self::assertTrue($holidays->isHoliday(SolarDate::of(2025, 9, 3)));
        self::assertFalse($holidays->isHoliday(SolarDate::of(2025, 9, 1)));
        $before = new PublicHolidays(nationalDayExtra: NationalDayExtra::Before);
        self::assertTrue($before->isHoliday(SolarDate::of(2024, 9, 1)));
    }

    public function testTetDistribution(): void
    {
        $tet = static fn (PublicHolidays $p): array => self::dates(
            self::ofKind($p->forYear(2026), HolidayKind::LunarNewYear),
        );
        self::assertSame(
            ['2026-02-16', '2026-02-17', '2026-02-18', '2026-02-19', '2026-02-20'],
            $tet(new PublicHolidays()),
        );
        self::assertSame(
            ['2026-02-14', '2026-02-15', '2026-02-16', '2026-02-17', '2026-02-18'],
            $tet(new PublicHolidays(null, 3)),
        );
        self::assertSame(
            ['2026-02-17', '2026-02-18', '2026-02-19', '2026-02-20', '2026-02-21'],
            $tet(new PublicHolidays(null, 0)),
        );
        self::assertTrue(HolidayKind::LunarNewYear->isLunar());
        self::assertFalse(HolidayKind::NationalDay->isLunar());
    }

    public function testHolidayOnAcceptsDateTime(): void
    {
        $holidays = new PublicHolidays();
        $moment = new \DateTimeImmutable('2025-04-30 10:00', new \DateTimeZone('Asia/Ho_Chi_Minh'));
        $holiday = $holidays->holidayOn($moment);
        self::assertNotNull($holiday);
        self::assertSame(HolidayKind::ReunificationDay, $holiday->kind);
        self::assertSame('Reunification Day', $holiday->kind->englishLabel());
        self::assertNull($holidays->holidayOn(SolarDate::of(2025, 4, 29)));
    }

    public function testCompensatoryDays2023(): void
    {
        // Matches the 2023 schedule: 2/1, Tết 26-27/1, 2-3/5, 4/9.
        self::assertSame(
            ['2023-01-02', '2023-01-26', '2023-01-27', '2023-05-02', '2023-05-03', '2023-09-04'],
            self::compensatory((new PublicHolidays())->compensatoryDays(2023)),
        );
        self::assertSame(
            ['2023-01-02', '2023-01-26', '2023-05-02'],
            self::compensatory((new PublicHolidays())->compensatoryDays(2023, [7])),
        );
    }

    public function testCompensatoryDays2026(): void
    {
        $days = (new PublicHolidays())->compensatoryDays(2026);
        self::assertSame(['2026-04-27'], self::compensatory($days));
        self::assertSame(HolidayKind::HungKings, $days[0]->holiday->kind);
    }

    public function testCompensatoryDaysRejectsBadWeekdays(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new PublicHolidays())->compensatoryDays(2025, [0]);
    }

    public function testCompensatoryDaysNeedsAWorkingDay(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new PublicHolidays())->compensatoryDays(2025, [1, 2, 3, 4, 5, 6, 7]);
    }

    public function testRejectsYearsBeforeTheSupportedLaw(): void
    {
        $this->expectException(OutOfRangeException::class);
        (new PublicHolidays())->forYear(2012);
    }

    public function testRejectsBadTetDistribution(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new PublicHolidays(null, 5);
    }

    public function testEveryYearHasTheExpectedNumberOfDays(): void
    {
        $holidays = new PublicHolidays();
        for ($year = PublicHolidays::MIN_YEAR; $year <= 2199; ++$year) {
            $expected = match (true) {
                $year >= 2027 => 13,
                $year === 2026 => 12,
                $year >= 2021 => 11,
                default => 10,
            };
            $list = $holidays->forYear($year);
            self::assertCount($expected, $list, "holidays in $year");
            foreach ($list as $holiday) {
                self::assertSame($year, $holiday->date->year, "holiday in $year");
            }
        }
    }
}
