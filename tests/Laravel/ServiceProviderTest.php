<?php

declare(strict_types=1);

namespace VnLunar\Tests\Laravel;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use VnLunar\Holidays\PublicHolidays;
use VnLunar\Laravel\Facades\Lunar;
use VnLunar\Laravel\Rules\LunarDateRule;
use VnLunar\LunarCalendar;
use VnLunar\LunarDate;
use VnLunar\SolarDate;

final class ServiceProviderTest extends TestCase
{
    public function testSingletons(): void
    {
        $calendar = $this->app->make(LunarCalendar::class);
        self::assertSame($calendar, $this->app->make(LunarCalendar::class));
        self::assertSame(7.0, $calendar->utcOffset());
        $holidays = $this->app->make(PublicHolidays::class);
        self::assertSame($holidays, $this->app->make(PublicHolidays::class));
        self::assertTrue($holidays->isHoliday(SolarDate::of(2025, 9, 1)));
    }

    public function testFacade(): void
    {
        self::assertSame('2025-01-29', (string) Lunar::newYearDay(2025));
        self::assertSame(6, Lunar::leapMonth(2025));
    }

    public function testToLunarMacro(): void
    {
        $lunar = Carbon::parse('2025-01-29 08:00')->__call('toLunar', []);
        self::assertInstanceOf(LunarDate::class, $lunar);
        self::assertSame('2025-01-01', (string) $lunar);

        $immutable = CarbonImmutable::parse('2023-04-05')->__call('toLunar', []);
        self::assertInstanceOf(LunarDate::class, $immutable);
        self::assertSame('2023-L02-15', (string) $immutable);
    }

    public function testFromLunarMacroReturnsTheCalledClass(): void
    {
        $mutable = Carbon::__callStatic('fromLunar', [2023, 2, 15, true, 'Asia/Ho_Chi_Minh']);
        self::assertInstanceOf(Carbon::class, $mutable);
        self::assertSame('2023-04-05 00:00:00 +07:00', $mutable->format('Y-m-d H:i:s P'));

        $immutable = CarbonImmutable::__callStatic('fromLunar', [2025, 3, 10]);
        self::assertInstanceOf(CarbonImmutable::class, $immutable);
        self::assertSame('2025-04-07', $immutable->format('Y-m-d'));
    }

    public function testValidationRuleObject(): void
    {
        $rule = new LunarDateRule();
        $data = [
            'a' => '2023-L02-15',
            'b' => ['year' => 2023, 'month' => 2, 'day' => 29, 'leap' => true],
            'c' => ['year' => '2025', 'month' => '3', 'day' => '10'],
        ];
        self::assertTrue(Validator::make($data, ['a' => [$rule], 'b' => [$rule], 'c' => [$rule]])->passes());

        foreach (['2024-L02-01', '2024-13-01', 'tomorrow', '2025-1-31', 42] as $invalid) {
            $validator = Validator::make(['date' => $invalid], ['date' => [$rule]]);
            self::assertTrue($validator->fails(), var_export($invalid, true));
            self::assertSame(
                'The date must be a valid Vietnamese lunar date.',
                $validator->errors()->first('date'),
            );
        }
        self::assertTrue(Validator::make(
            ['d' => ['year' => 2025, 'month' => 1, 'day' => 1, 'leap' => 'maybe']],
            ['d' => [$rule]],
        )->fails());
    }

    public function testStringRule(): void
    {
        self::assertTrue(Validator::make(['d' => '2025-03-10'], ['d' => 'required|lunar_date'])->passes());
        $validator = Validator::make(['d' => '2025-02-30'], ['d' => 'required|lunar_date']);
        self::assertTrue($validator->fails());
        self::assertSame('The d must be a valid Vietnamese lunar date.', $validator->errors()->first('d'));
    }
}
