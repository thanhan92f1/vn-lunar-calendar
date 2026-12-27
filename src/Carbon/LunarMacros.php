<?php

declare(strict_types=1);

namespace VnLunar\Carbon;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use VnLunar\LunarCalendar;
use VnLunar\LunarDate;

/**
 * Registers Carbon macros:
 *
 *     Carbon::parse('2025-01-29')->toLunar();              // LunarDate 2025-01-01
 *     Carbon::fromLunar(2023, 2, 15, leapMonth: true);      // Carbon 2023-04-05 00:00
 *     CarbonImmutable::fromLunar(2025, 3, 10, false, 'Asia/Ho_Chi_Minh');
 *
 * Carbon 3 shares macros between Carbon and CarbonImmutable; fromLunar()
 * returns an instance of the class it is called on.
 */
final class LunarMacros
{
    private function __construct(private readonly LunarCalendar $calendar)
    {
    }

    public static function register(?LunarCalendar $calendar = null): void
    {
        (new self($calendar ?? new LunarCalendar()))->install();
    }

    private function install(): void
    {
        $calendar = $this->calendar;

        // Carbon rebinds $this to the date instance the macro is called on.
        Carbon::macro('toLunar', function () use ($calendar): LunarDate {
            /** @var CarbonInterface $date */
            $date = $this;

            return $calendar->fromDateTime($date);
        });

        // Carbon binds static macros to the class they are called on.
        Carbon::macro('fromLunar', function (
            int $year,
            int $month,
            int $day,
            bool $leapMonth = false,
            \DateTimeZone|string|null $timezone = null,
        ) use ($calendar): CarbonInterface {
            $date = $calendar->toSolar($year, $month, $day, $leapMonth)->toDateTimeImmutable($timezone);

            /** @var class-string<CarbonInterface> $class */
            $class = static::class; // @phpstan-ignore varTag.nativeType (the scope is rebound to the called class)

            return $class::instance($date);
        });
    }
}
