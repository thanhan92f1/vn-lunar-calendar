<?php

declare(strict_types=1);

namespace VnLunar\Tests\Unit;

use PHPUnit\Framework\TestCase;
use VnLunar\Internal\Astronomy;

final class AstronomyTest extends TestCase
{
    public function testJulianDayNumbers(): void
    {
        self::assertSame(2451545, Astronomy::jdnFromGregorian(2000, 1, 1));
        self::assertSame(2415021, Astronomy::jdnFromGregorian(1900, 1, 1));
        self::assertSame(2299161, Astronomy::jdnFromGregorian(1582, 10, 15));
        self::assertSame([2000, 1, 1], Astronomy::gregorianFromJdn(2451545));
        self::assertSame([2199, 12, 31], Astronomy::gregorianFromJdn(Astronomy::jdnFromGregorian(2199, 12, 31)));
        self::assertSame([2024, 2, 29], Astronomy::gregorianFromJdn(Astronomy::jdnFromGregorian(2024, 2, 29)));
    }

    public function testLocalDayDependsOnTheOffset(): void
    {
        // 2000-01-06 18:00 UT
        $instant = 2451550.25;
        self::assertSame(Astronomy::jdnFromGregorian(2000, 1, 6), Astronomy::localJdn($instant, 0.0));
        self::assertSame(Astronomy::jdnFromGregorian(2000, 1, 7), Astronomy::localJdn($instant, 7.0));
        $midnight = Astronomy::localMidnight(Astronomy::jdnFromGregorian(2000, 1, 7), 6.0);
        self::assertEqualsWithDelta($instant, $midnight, 1e-9);
    }

    public function testNewMoonMatchesMeeusExample49a(): void
    {
        // Meeus, Astronomical Algorithms, example 49.a: k = -283, JDE 2443192.65118 (TT).
        $deltaT = Astronomy::deltaT(1977.13) / 86400.0;
        self::assertEqualsWithDelta(2443192.65118 - $deltaT, Astronomy::newMoon(-283), 0.0002);
    }

    public function testNewMoonOfJanuary2000(): void
    {
        // 2000-01-06 18:14 UT
        self::assertEqualsWithDelta(2451550.2597, Astronomy::newMoon(0), 0.001);
        self::assertSame(0, Astronomy::lunationAtOrBefore(2451551.0));
        self::assertSame(-1, Astronomy::lunationAtOrBefore(2451550.0));
    }

    public function testSunLongitudeMatchesMeeusExample25b(): void
    {
        // Meeus example 25.b (VSOP87): 1992-10-13.0 TT, apparent longitude 199°54'21.6".
        $jdUt = 2448908.5 - Astronomy::deltaT(1992.78) / 86400.0;
        self::assertEqualsWithDelta(199.9060, Astronomy::sunLongitude($jdUt), 0.0003);
    }

    public function testSunReachesLongitude(): void
    {
        // December solstice 2024: 2024-12-21 09:21 UT.
        $estimate = Astronomy::jdnFromGregorian(2024, 12, 18) + 0.0;
        $solstice = Astronomy::sunReachesLongitude(270.0, $estimate);
        $expected = Astronomy::jdnFromGregorian(2024, 12, 21) - 0.5 + (9 * 60 + 21) / 1440.0;
        self::assertEqualsWithDelta($expected, $solstice, 3 / 1440.0);
        self::assertEqualsWithDelta(270.0, Astronomy::sunLongitude($solstice), 1e-6);
    }

    public function testDeltaTIsContinuousAcrossPolynomialPieces(): void
    {
        foreach ([1900.0, 1920.0, 1941.0, 1961.0, 1986.0, 2005.0, 2050.0, 2150.0] as $boundary) {
            self::assertEqualsWithDelta(
                Astronomy::deltaT($boundary - 1e-6),
                Astronomy::deltaT($boundary),
                1.0,
                "Delta T jumps at $boundary",
            );
        }
        self::assertEqualsWithDelta(63.8, Astronomy::deltaT(2000.0), 0.2);
    }

    public function testNormalizeDegrees(): void
    {
        self::assertEqualsWithDelta(350.0, Astronomy::normalizeDegrees(-10.0), 1e-12);
        self::assertEqualsWithDelta(10.0, Astronomy::normalizeDegrees(730.0), 1e-12);
    }
}
