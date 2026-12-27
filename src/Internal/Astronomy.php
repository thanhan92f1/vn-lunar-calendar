<?php

declare(strict_types=1);

namespace VnLunar\Internal;

/**
 * Low-level astronomy used by the calendar.
 *
 * All formulas follow Jean Meeus, "Astronomical Algorithms" (2nd ed., 1998):
 * chapter 7 (Julian day), chapters 22, 25 and 32 (solar coordinates) and
 * chapter 49 (phases of the Moon). Delta T uses the polynomial expressions
 * published by Espenak and Meeus for NASA's Five Millennium Canon of Solar
 * Eclipses.
 *
 * Julian days ("JD") are floats measured in Universal Time unless the name
 * says TT (Terrestrial/Dynamical Time). Julian day numbers ("JDN") are ints
 * and identify a civil day (JDN = JD at noon of that day).
 *
 * @internal
 */
final class Astronomy
{
    /** Mean synodic month in days (Meeus 49.1). */
    public const SYNODIC_MONTH = 29.530588861;

    /** Mean tropical year in days. */
    private const TROPICAL_YEAR = 365.242189;

    private const DEG = M_PI / 180.0;

    private function __construct()
    {
    }

    /**
     * Julian day number of a proleptic Gregorian calendar date.
     */
    public static function jdnFromGregorian(int $year, int $month, int $day): int
    {
        $a = intdiv(14 - $month, 12);
        $y = $year + 4800 - $a;
        $m = $month + 12 * $a - 3;

        return $day + intdiv(153 * $m + 2, 5) + 365 * $y
            + intdiv($y, 4) - intdiv($y, 100) + intdiv($y, 400) - 32045;
    }

    /**
     * Gregorian calendar date of a Julian day number.
     *
     * @return array{int, int, int} year, month, day
     */
    public static function gregorianFromJdn(int $jdn): array
    {
        $a = $jdn + 32044;
        $b = intdiv(4 * $a + 3, 146097);
        $c = $a - intdiv(146097 * $b, 4);
        $d = intdiv(4 * $c + 3, 1461);
        $e = $c - intdiv(1461 * $d, 4);
        $m = intdiv(5 * $e + 2, 153);

        $day = $e - intdiv(153 * $m + 2, 5) + 1;
        $month = $m + 3 - 12 * intdiv($m, 10);
        $year = 100 * $b + $d - 4800 + intdiv($m, 10);

        return [$year, $month, $day];
    }

    /**
     * Civil day (JDN) on which an instant falls in a zone with the given UTC offset.
     */
    public static function localJdn(float $jdUt, float $utcOffsetHours): int
    {
        return (int) floor($jdUt + 0.5 + $utcOffsetHours / 24.0);
    }

    /**
     * Instant (JD, UT) of local midnight at the start of a civil day.
     */
    public static function localMidnight(int $jdn, float $utcOffsetHours): float
    {
        return $jdn - 0.5 - $utcOffsetHours / 24.0;
    }

    /**
     * Delta T = TT - UT in seconds, for a decimal year.
     *
     * Espenak & Meeus polynomials; the 1900-2200 pieces are the relevant ones,
     * the outer pieces only keep the function total.
     */
    public static function deltaT(float $year): float
    {
        if ($year < 1860.0) {
            $u = ($year - 1820.0) / 100.0;

            return -20.0 + 32.0 * $u * $u;
        }
        if ($year < 1900.0) {
            $t = $year - 1860.0;

            return 7.62 + 0.5737 * $t - 0.251754 * $t ** 2 + 0.01680668 * $t ** 3
                - 0.0004473624 * $t ** 4 + $t ** 5 / 233174.0;
        }
        if ($year < 1920.0) {
            $t = $year - 1900.0;

            return -2.79 + 1.494119 * $t - 0.0598939 * $t ** 2 + 0.0061966 * $t ** 3 - 0.000197 * $t ** 4;
        }
        if ($year < 1941.0) {
            $t = $year - 1920.0;

            return 21.20 + 0.84493 * $t - 0.076100 * $t ** 2 + 0.0020936 * $t ** 3;
        }
        if ($year < 1961.0) {
            $t = $year - 1950.0;

            return 29.07 + 0.407 * $t - $t ** 2 / 233.0 + $t ** 3 / 2547.0;
        }
        if ($year < 1986.0) {
            $t = $year - 1975.0;

            return 45.45 + 1.067 * $t - $t ** 2 / 260.0 - $t ** 3 / 718.0;
        }
        if ($year < 2005.0) {
            $t = $year - 2000.0;

            return 63.86 + 0.3345 * $t - 0.060374 * $t ** 2 + 0.0017275 * $t ** 3
                + 0.000651814 * $t ** 4 + 0.00002373599 * $t ** 5;
        }
        if ($year < 2050.0) {
            $t = $year - 2000.0;

            return 62.92 + 0.32217 * $t + 0.005589 * $t ** 2;
        }
        $u = ($year - 1820.0) / 100.0;
        if ($year < 2150.0) {
            return -20.0 + 32.0 * $u * $u - 0.5628 * (2150.0 - $year);
        }

        return -20.0 + 32.0 * $u * $u;
    }

    /**
     * Decimal year of a Julian day, precise enough for Delta T.
     */
    private static function decimalYear(float $jd): float
    {
        return 2000.0 + ($jd - 2451545.0) / self::TROPICAL_YEAR;
    }

    /**
     * Instant (JD, UT) of the true new moon with lunation number $k.
     *
     * k = 0 is the new moon of 6 January 2000; negative values go back in time.
     */
    public static function newMoon(int $k): float
    {
        $t = $k / 1236.85;
        $t2 = $t * $t;
        $t3 = $t2 * $t;
        $t4 = $t3 * $t;

        $jde = 2451550.09766 + self::SYNODIC_MONTH * $k
            + 0.00015437 * $t2 - 0.000000150 * $t3 + 0.00000000073 * $t4;

        $e = 1.0 - 0.002516 * $t - 0.0000074 * $t2;
        $sun = self::DEG * (2.5534 + 29.10535670 * $k - 0.0000014 * $t2 - 0.00000011 * $t3);
        $moon = self::DEG * (201.5643 + 385.81693528 * $k + 0.0107582 * $t2
            + 0.00001238 * $t3 - 0.000000058 * $t4);
        $f = self::DEG * (160.7108 + 390.67050284 * $k - 0.0016118 * $t2
            - 0.00000227 * $t3 + 0.000000011 * $t4);
        $omega = self::DEG * (124.7746 - 1.56375588 * $k + 0.0020672 * $t2 + 0.00000215 * $t3);

        $correction = -0.40720 * sin($moon)
            + 0.17241 * $e * sin($sun)
            + 0.01608 * sin(2 * $moon)
            + 0.01039 * sin(2 * $f)
            + 0.00739 * $e * sin($moon - $sun)
            - 0.00514 * $e * sin($moon + $sun)
            + 0.00208 * $e * $e * sin(2 * $sun)
            - 0.00111 * sin($moon - 2 * $f)
            - 0.00057 * sin($moon + 2 * $f)
            + 0.00056 * $e * sin(2 * $moon + $sun)
            - 0.00042 * sin(3 * $moon)
            + 0.00042 * $e * sin($sun + 2 * $f)
            + 0.00038 * $e * sin($sun - 2 * $f)
            - 0.00024 * $e * sin(2 * $moon - $sun)
            - 0.00017 * sin($omega)
            - 0.00007 * sin($moon + 2 * $sun)
            + 0.00004 * sin(2 * $moon - 2 * $f)
            + 0.00004 * sin(3 * $sun)
            + 0.00003 * sin($moon + $sun - 2 * $f)
            + 0.00003 * sin(2 * $moon + 2 * $f)
            - 0.00003 * sin($moon + $sun + 2 * $f)
            + 0.00003 * sin($moon - $sun + 2 * $f)
            - 0.00002 * sin($moon - $sun - 2 * $f)
            - 0.00002 * sin(3 * $moon + $sun)
            + 0.00002 * sin(4 * $moon);

        // Planetary arguments (degrees) and their coefficients (days).
        $planetary = [
            [299.77, 0.107408, 0.000325],
            [251.88, 0.016321, 0.000165],
            [251.83, 26.651886, 0.000164],
            [349.42, 36.412478, 0.000126],
            [84.66, 18.206239, 0.000110],
            [141.74, 53.303771, 0.000062],
            [207.14, 2.453732, 0.000060],
            [154.84, 7.306860, 0.000056],
            [34.52, 27.261239, 0.000047],
            [207.19, 0.121824, 0.000042],
            [291.34, 1.844379, 0.000040],
            [161.72, 24.198154, 0.000037],
            [239.56, 25.513099, 0.000035],
            [331.55, 3.592518, 0.000023],
        ];
        foreach ($planetary as $i => [$base, $rate, $coefficient]) {
            $argument = $base + $rate * $k;
            if ($i === 0) {
                $argument -= 0.009173 * $t2;
            }
            $correction += $coefficient * sin(self::DEG * $argument);
        }

        $jde += $correction;

        return $jde - self::deltaT(self::decimalYear($jde)) / 86400.0;
    }

    /**
     * Lunation number of the last new moon at or before the given instant.
     */
    public static function lunationAtOrBefore(float $jdUt): int
    {
        $k = (int) floor(($jdUt - 2451550.09766) / self::SYNODIC_MONTH);
        while (self::newMoon($k) > $jdUt) {
            --$k;
        }
        while (self::newMoon($k + 1) <= $jdUt) {
            ++$k;
        }

        return $k;
    }

    /**
     * Apparent geocentric ecliptic longitude of the Sun in degrees [0, 360).
     *
     * Geometric longitude from the abridged VSOP87 series (Meeus ch. 32),
     * converted to the FK5 frame, plus nutation in longitude (Meeus ch. 22,
     * 0.5" approximation) and aberration (Meeus ch. 25).
     */
    public static function sunLongitude(float $jdUt): float
    {
        $jdTt = $jdUt + self::deltaT(self::decimalYear($jdUt)) / 86400.0;
        $t = ($jdTt - 2451545.0) / 36525.0;
        $tau = $t / 10.0;

        $geometric = Vsop87Earth::longitude($tau) / self::DEG + 180.0 - 0.09033 / 3600.0;

        $omega = self::DEG * (125.04452 - 1934.136261 * $t);
        $sunMean = self::DEG * (280.4665 + 36000.7698 * $t);
        $moonMean = self::DEG * (218.3165 + 481267.8813 * $t);
        $nutation = -17.20 * sin($omega) - 1.32 * sin(2 * $sunMean)
            - 0.23 * sin(2 * $moonMean) + 0.21 * sin(2 * $omega);

        $aberration = -20.4898 / Vsop87Earth::radius($tau);

        return self::normalizeDegrees($geometric + ($nutation + $aberration) / 3600.0);
    }

    /**
     * Instant (JD, UT) at which the Sun's apparent longitude reaches $longitude,
     * searching near the estimate $nearJd (must be within a few weeks).
     */
    public static function sunReachesLongitude(float $longitude, float $nearJd): float
    {
        $jd = $nearJd;
        for ($i = 0; $i < 50; ++$i) {
            $difference = self::signedDegrees($longitude - self::sunLongitude($jd));
            $step = $difference * self::TROPICAL_YEAR / 360.0;
            $jd += $step;
            if (abs($step) < 1e-7) {
                break;
            }
        }

        return $jd;
    }

    public static function normalizeDegrees(float $degrees): float
    {
        $result = fmod($degrees, 360.0);

        return $result < 0.0 ? $result + 360.0 : $result;
    }

    /**
     * Angle folded into (-180, 180].
     */
    private static function signedDegrees(float $degrees): float
    {
        $result = self::normalizeDegrees($degrees);

        return $result > 180.0 ? $result - 360.0 : $result;
    }
}
