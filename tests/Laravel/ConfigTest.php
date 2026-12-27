<?php

declare(strict_types=1);

namespace VnLunar\Tests\Laravel;

use VnLunar\Holidays\PublicHolidays;
use VnLunar\LunarCalendar;
use VnLunar\SolarDate;

final class ConfigTest extends TestCase
{
    /**
     * @param \Illuminate\Foundation\Application $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('vn-lunar.utc_offset', 8.0);
        $app['config']->set('vn-lunar.holidays.national_day_extra', 'after');
        $app['config']->set('vn-lunar.holidays.tet_days_before_new_year', 0);
    }

    public function testConfigurationIsApplied(): void
    {
        $calendar = $this->app?->make(LunarCalendar::class);
        self::assertInstanceOf(LunarCalendar::class, $calendar);
        self::assertSame(8.0, $calendar->utcOffset());
        // UTC+8 gives the Chinese date for Tết 2007.
        self::assertSame('2007-02-18', (string) $calendar->newYearDay(2007));

        $holidays = $this->app?->make(PublicHolidays::class);
        self::assertInstanceOf(PublicHolidays::class, $holidays);
        self::assertTrue($holidays->isHoliday(SolarDate::of(2025, 9, 3)));
        self::assertFalse($holidays->isHoliday(SolarDate::of(2025, 1, 28)));
    }
}
