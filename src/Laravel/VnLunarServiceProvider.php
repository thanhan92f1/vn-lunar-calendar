<?php

declare(strict_types=1);

namespace VnLunar\Laravel;

use Carbon\Carbon;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Factory;
use VnLunar\Carbon\LunarMacros;
use VnLunar\Holidays\NationalDayExtra;
use VnLunar\Holidays\PublicHolidays;
use VnLunar\Laravel\Rules\LunarDateRule;
use VnLunar\LunarCalendar;

final class VnLunarServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/vn-lunar.php', 'vn-lunar');

        $this->app->singleton(LunarCalendar::class, static function (Application $app): LunarCalendar {
            /** @var Repository $config */
            $config = $app->make('config');

            return new LunarCalendar((float) $config->get('vn-lunar.utc_offset', LunarCalendar::VIETNAM_UTC_OFFSET));
        });

        $this->app->singleton(PublicHolidays::class, static function (Application $app): PublicHolidays {
            /** @var Repository $config */
            $config = $app->make('config');

            return new PublicHolidays(
                $app->make(LunarCalendar::class),
                (int) $config->get('vn-lunar.holidays.tet_days_before_new_year', 1),
                NationalDayExtra::from((string) $config->get('vn-lunar.holidays.national_day_extra', 'auto')),
            );
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../../config/vn-lunar.php' => $this->app->configPath('vn-lunar.php'),
        ], 'vn-lunar-config');

        $calendar = $this->app->make(LunarCalendar::class);

        if (class_exists(Carbon::class)) {
            LunarMacros::register($calendar);
        }

        $this->callAfterResolving('validator', static function (Factory $validator) use ($calendar): void {
            $validator->extend(
                'lunar_date',
                static fn (string $attribute, mixed $value): bool => LunarDateRule::isValid($calendar, $value),
                'The :attribute must be a valid Vietnamese lunar date.',
            );
        });
    }
}
