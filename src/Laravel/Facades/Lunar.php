<?php

declare(strict_types=1);

namespace VnLunar\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use VnLunar\LunarCalendar;

/**
 * @method static \VnLunar\LunarDate fromSolar(int $year, int $month, int $day)
 * @method static \VnLunar\LunarDate fromDateTime(\DateTimeInterface $dateTime)
 * @method static \VnLunar\SolarDate toSolar(int $year, int $month, int $day, bool $leapMonth = false)
 * @method static \VnLunar\LunarDate lunarDate(int $year, int $month, int $day, bool $leapMonth = false)
 * @method static \VnLunar\LunarDate parse(string $value)
 * @method static bool isValid(int $year, int $month, int $day, bool $leapMonth = false)
 * @method static \VnLunar\LunarYear year(int $year)
 * @method static int|null leapMonth(int $year)
 * @method static \VnLunar\SolarDate newYearDay(int $year)
 * @method static list<\VnLunar\SolarTermEvent> solarTerms(int $year)
 * @method static \VnLunar\SolarTerm solarTermOn(int $year, int $month, int $day)
 *
 * @see LunarCalendar
 */
final class Lunar extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return LunarCalendar::class;
    }
}
