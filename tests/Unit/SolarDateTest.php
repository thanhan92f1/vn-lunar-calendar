<?php

declare(strict_types=1);

namespace VnLunar\Tests\Unit;

use PHPUnit\Framework\TestCase;
use VnLunar\Exception\InvalidDateException;
use VnLunar\SolarDate;

final class SolarDateTest extends TestCase
{
    public function testBasics(): void
    {
        $date = SolarDate::of(2000, 1, 1);
        self::assertSame('2000-01-01', (string) $date);
        self::assertSame(2451545, $date->julianDayNumber());
        self::assertSame(6, $date->dayOfWeek());
        self::assertSame('2000-03-01', (string) SolarDate::of(2000, 2, 28)->addDays(2));
        self::assertSame(7, SolarDate::of(2026, 12, 27)->dayOfWeek());
        self::assertTrue(SolarDate::parse('2025-01-29')->equals(SolarDate::of(2025, 1, 29)));
        self::assertSame(-1, SolarDate::of(2025, 1, 28)->compare(SolarDate::of(2025, 1, 29)));
    }

    public function testDateTimeConversion(): void
    {
        $dateTime = SolarDate::of(2025, 4, 30)->toDateTimeImmutable('Asia/Ho_Chi_Minh');
        self::assertSame('2025-04-30T00:00:00+07:00', $dateTime->format(DATE_ATOM));
        $back = SolarDate::fromDateTime(new \DateTimeImmutable('2025-04-30 23:59:59', new \DateTimeZone('UTC')));
        self::assertSame('2025-04-30', (string) $back);
    }

    public function testRejectsInvalidDates(): void
    {
        $this->expectException(InvalidDateException::class);
        SolarDate::of(2025, 2, 29);
    }

    public function testRejectsMalformedStrings(): void
    {
        $this->expectException(InvalidDateException::class);
        SolarDate::parse('29/01/2025');
    }
}
