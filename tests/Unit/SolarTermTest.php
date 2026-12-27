<?php

declare(strict_types=1);

namespace VnLunar\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use VnLunar\LunarCalendar;
use VnLunar\SolarTerm;

final class SolarTermTest extends TestCase
{
    /**
     * Equinoxes and solstices (USNO times in UT) and the resulting civil date
     * in Vietnam (UTC+7). Several cross midnight in UTC+7.
     *
     * @return iterable<string, array{SolarTerm, string, string}>
     */
    public static function seasons(): iterable
    {
        yield '2023 March equinox' => [SolarTerm::XuanPhan, '2023-03-20T21:24Z', '2023-03-21'];
        yield '2023 June solstice' => [SolarTerm::HaChi, '2023-06-21T14:58Z', '2023-06-21'];
        yield '2023 September equinox' => [SolarTerm::ThuPhan, '2023-09-23T06:50Z', '2023-09-23'];
        yield '2023 December solstice' => [SolarTerm::DongChi, '2023-12-22T03:27Z', '2023-12-22'];
        yield '2024 March equinox' => [SolarTerm::XuanPhan, '2024-03-20T03:06Z', '2024-03-20'];
        yield '2024 June solstice' => [SolarTerm::HaChi, '2024-06-20T20:51Z', '2024-06-21'];
        yield '2024 September equinox' => [SolarTerm::ThuPhan, '2024-09-22T12:44Z', '2024-09-22'];
        yield '2024 December solstice' => [SolarTerm::DongChi, '2024-12-21T09:21Z', '2024-12-21'];
        yield '2025 March equinox' => [SolarTerm::XuanPhan, '2025-03-20T09:01Z', '2025-03-20'];
        yield '2025 June solstice' => [SolarTerm::HaChi, '2025-06-21T02:42Z', '2025-06-21'];
        yield '2025 September equinox' => [SolarTerm::ThuPhan, '2025-09-22T18:19Z', '2025-09-23'];
        yield '2025 December solstice' => [SolarTerm::DongChi, '2025-12-21T15:03Z', '2025-12-21'];
    }

    #[DataProvider('seasons')]
    public function testSeasonMarkers(SolarTerm $term, string $instant, string $localDate): void
    {
        $expected = new \DateTimeImmutable($instant);
        $events = (new LunarCalendar())->solarTerms((int) $expected->format('Y'));
        $found = null;
        foreach ($events as $event) {
            if ($event->term === $term) {
                $found = $event;
            }
        }
        self::assertNotNull($found);
        self::assertSame($localDate, (string) $found->date);
        self::assertLessThan(180, abs($found->instant->getTimestamp() - $expected->getTimestamp()));
    }

    public function testTwentyFourTermsInOrder(): void
    {
        $events = (new LunarCalendar())->solarTerms(2026);
        self::assertCount(24, $events);
        self::assertSame(SolarTerm::TieuHan, $events[0]->term);
        self::assertSame(SolarTerm::DongChi, $events[23]->term);
        for ($i = 1; $i < 24; ++$i) {
            self::assertGreaterThan($events[$i - 1]->instant, $events[$i]->instant);
            self::assertSame(2026, $events[$i]->date->year);
        }
    }

    public function testTermOnADay(): void
    {
        $calendar = new LunarCalendar();
        self::assertSame(SolarTerm::DaiTuyet, $calendar->solarTermOn(2025, 12, 20));
        self::assertSame(SolarTerm::DongChi, $calendar->solarTermOn(2025, 12, 21));
        self::assertSame(SolarTerm::BachLo, $calendar->solarTermOn(2025, 9, 22));
        self::assertSame(SolarTerm::ThuPhan, $calendar->solarTermOn(2025, 9, 23));
        self::assertSame(SolarTerm::ThuPhan, (new LunarCalendar(0.0))->solarTermOn(2025, 9, 22));
    }

    public function testTermMetadata(): void
    {
        self::assertSame(270, SolarTerm::DongChi->longitude());
        self::assertTrue(SolarTerm::DongChi->isPrincipal());
        self::assertFalse(SolarTerm::LapXuan->isPrincipal());
        self::assertSame('Lập xuân', SolarTerm::LapXuan->label());
        self::assertSame('Start of Spring', SolarTerm::LapXuan->englishLabel());
        self::assertSame(SolarTerm::KinhTrap, SolarTerm::fromLongitude(-1.0));
        self::assertSame(SolarTerm::XuanPhan, SolarTerm::fromLongitude(360.0));
        self::assertCount(12, array_filter(SolarTerm::cases(), static fn (SolarTerm $t): bool => $t->isPrincipal()));
    }
}
