# vn-lunar-calendar

[![CI](https://github.com/thanhan92f1/vn-lunar-calendar/actions/workflows/ci.yml/badge.svg)](https://github.com/thanhan92f1/vn-lunar-calendar/actions/workflows/ci.yml)

Vietnamese lunar calendar (âm lịch) for PHP 8.2+: solar ⇄ lunar date
conversion computed for Vietnam's time zone (UTC+7), can-chi names, leap
months, the 24 solar terms (tiết khí) and Vietnamese public holidays, with an
optional Carbon / Laravel integration. No lookup tables, no dependencies.

## Why

Vietnamese software needs lunar dates for Tết, death anniversaries (giỗ),
Giỗ Tổ Hùng Vương, payroll and leave calendars, but:

1. Most packages port the **Chinese** calendar. Vietnam computes the calendar
   at the 105°E meridian (UTC+7), China at 120°E (UTC+8), so the two calendars
   disagree on some dates: Tết 1985 was on 21 January in Vietnam and on
   20 February in China, Tết 2007 and 2030 are one day apart, and in 1987
   Vietnam had a leap 7th month while China had a leap 6th month.
2. Holiday lists are usually hard-coded per year, although Tết and Giỗ Tổ
   move with the lunar calendar and the Labour Code keeps changing (2/9 became
   two days in 2021, 24/11 was added in 2026 and 27/7 from 2027).

This library computes everything from astronomical formulas for the
documented range 1900–2199 and checks the result against published tables.

## Installation

```bash
composer require thanhan92f1/vn-lunar-calendar
```

Laravel picks up the service provider and the `Lunar` facade automatically.
The package is not on Packagist yet; until then add the GitHub repository as a
[VCS repository](https://getcomposer.org/doc/05-repositories.md#vcs) or use
the dist zip from the [releases page](https://github.com/thanhan92f1/vn-lunar-calendar/releases).

## Usage

### Conversion

```php
use VnLunar\LunarCalendar;

$calendar = new LunarCalendar();            // UTC+7, the Vietnamese calendar

$lunar = $calendar->fromSolar(2025, 1, 29);
echo $lunar;                                 // 2025-01-01
echo $lunar->toVietnamese();                 // Ngày 1 tháng 1 năm Ất Tỵ
echo $lunar->yearCanChi();                   // Ất Tỵ
echo $lunar->monthCanChi();                  // Mậu Dần
echo $lunar->dayCanChi();                    // Mậu Tuất
echo $lunar->zodiac();                       // Rắn
echo $lunar->monthName();                    // Giêng

// Leap months are explicit.
$calendar->fromSolar(2023, 4, 5);            // 2023-L02-15 (15 tháng 2 nhuận)
echo $calendar->toSolar(2023, 2, 15, leapMonth: true);   // 2023-04-05
echo $calendar->toSolar(2025, 3, 10);        // 2025-04-07, Giỗ Tổ Hùng Vương

$calendar->fromDateTime(new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')));
$calendar->parse('2023-L02-15');             // LunarDate, round-trips with __toString()
$calendar->isValid(2024, 2, 30);             // false when month 2 has 29 days
```

### Years, leap months and Tết

```php
echo $calendar->newYearDay(2026);            // 2026-02-17
$calendar->leapMonth(2025);                  // 6
$calendar->leapMonth(2026);                  // null

foreach ($calendar->year(2025)->months as $month) {
    printf("%d%s: %s, %d days\n", $month->number, $month->isLeap ? ' nhuận' : '', $month->firstDay, $month->length);
}
```

### Solar terms (tiết khí)

```php
foreach ($calendar->solarTerms(2025) as $event) {
    echo $event->term->label(), ' ', $event->date, ' ', $event->instant->format(DATE_ATOM), PHP_EOL;
}
// Tiểu hàn 2025-01-05 ... through Đông chí 2025-12-21

$calendar->solarTermOn(2025, 9, 23);         // SolarTerm::ThuPhan (the equinox is at 01:19 in Vietnam)
```

### Public holidays

```php
use VnLunar\Holidays\PublicHolidays;
use VnLunar\Holidays\NationalDayExtra;

$holidays = new PublicHolidays();

foreach ($holidays->forYear(2027) as $holiday) {
    echo $holiday->date, ' ', $holiday->name(), PHP_EOL;          // 13 days in 2027
}

$holidays->isHoliday(new DateTimeImmutable('2026-11-24'));          // true, Ngày Văn hóa Việt Nam
$holidays->holidayOn(VnLunar\SolarDate::of(2026, 4, 26))?->kind;     // HolidayKind::HungKings

// Days off in lieu when a holiday falls on a weekly rest day (Sat+Sun by default).
foreach ($holidays->compensatoryDays(2023) as $day) {
    echo $day->date, ' for ', $day->holiday->name(), PHP_EOL;
}
// 2023-01-02, 2023-01-26, 2023-01-27, 2023-05-02, 2023-05-03, 2023-09-04
$holidays->compensatoryDays(2023, weeklyRestDays: [7]);             // Sunday-only businesses

// The Prime Minister fixes the five Tết days and the second 2/9 day every year.
$custom = new PublicHolidays(tetDaysBeforeNewYear: 2, nationalDayExtra: NationalDayExtra::After);
```

| Holiday | Days | Since |
|---|---|---|
| Tết Dương lịch, 1/1 | 1 | |
| Tết Nguyên Đán (lunar New Year) | 5 | |
| Giỗ Tổ Hùng Vương, 10/3 lunar | 1 | |
| Ngày Chiến thắng, 30/4 | 1 | |
| Quốc tế Lao động, 1/5 | 1 | |
| Quốc khánh, 2/9 | 1, then 2 (2/9 + an adjacent day) | 2021, Labour Code 2019 Art. 112 |
| Ngày Văn hóa Việt Nam, 24/11 | 1 | 2026, Resolution 28/2026/QH16 |
| Ngày Thương binh, liệt sĩ, 27/7 | 1 | 2027, Law 52/2026/QH16 |

Holidays are available from 2013 (Labour Code 2012) onwards.

### Carbon

```php
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use VnLunar\Carbon\LunarMacros;

LunarMacros::register();                     // done for you in Laravel

Carbon::parse('2025-01-29')->toLunar();      // LunarDate 2025-01-01
Carbon::fromLunar(2023, 2, 15, true, 'Asia/Ho_Chi_Minh');   // Carbon 2023-04-05 00:00 +07:00
CarbonImmutable::fromLunar(2025, 3, 10);     // CarbonImmutable 2025-04-07
```

`toLunar()` uses the calendar date of the instance in its own time zone.

### Laravel

```php
use VnLunar\Laravel\Facades\Lunar;
use VnLunar\Laravel\Rules\LunarDateRule;

Lunar::newYearDay(2026);

$request->validate([
    'death_anniversary' => ['required', new LunarDateRule()],   // "2025-03-10" or "2023-L02-15"
    'other' => 'required|lunar_date',
]);
```

The rule also accepts arrays such as `['year' => 2023, 'month' => 2, 'day' => 15, 'leap' => true]`.
Publish the configuration (UTC offset, holiday defaults) with:

```bash
php artisan vendor:publish --tag=vn-lunar-config
```

Tested with Laravel 12 on PHP 8.2, 8.3 and 8.4.

## How it works

The method is the one documented by Hồ Ngọc Đức in
[Computing the Vietnamese lunar calendar](https://xemamlich.uhm.vn/calrules_en.html):

1. A month starts on the civil day (in UTC+7) that contains a new moon.
2. The month containing the December solstice is month 11.
3. When 13 months lie between two consecutive month-11s, the first month
   after the first solstice without a principal term (trung khí) is the leap
   month and repeats the previous month's number.

The astronomy is implemented from Jean Meeus, *Astronomical Algorithms*
(2nd ed.): true new moons from chapter 49 including the planetary terms, the
Sun's apparent longitude from the abridged VSOP87 series with nutation and
aberration, and ΔT from the Espenak–Meeus polynomials. Solar terms come out
within about a minute of the published times.

### Verification

The test suite (500+ tests, about 236 000 assertions) checks:

1. Lunar New Year for **every year 1900–2100** against the Hong Kong
   Observatory conversion tables. With the Chinese meridian the algorithm
   reproduces the table exactly; with UTC+7 it differs only in the years
   where a new moon falls between 16:00 and 17:00 UT (1903, 1935, 1965, 1969,
   2007, 2030, 2053) or where the solstice moves (1968, 1985).
2. Leap months (1984/1985/1987 Vietnamese vs Chinese, 2001–2031), Hồ Ngọc
   Đức's worked examples, Giỗ Tổ dates 2023–2026.
3. Round-trip conversion and month continuity for **every day 1900–2199**,
   year structure (12/13 months, 353–355 / 383–385 days, Tết between 21/1
   and 20/2), at both UTC+7 and UTC+8.
4. Equinoxes and solstices 2023–2025 against USNO times, Meeus' worked
   examples, holiday schedules 2020–2027 and the 2023 compensatory days.

## Limitations

1. Range 1900–2199 (solar dates); holidays 2013–2199.
2. The library applies the modern UTC+7 rule to every year. Printed almanacs
   before 1968 (North) and 1976 (South) followed UTC+8, i.e. the Chinese
   dates; use `new LunarCalendar(8.0)` to reproduce them.
3. Like every astronomical calendar, a new moon or principal term within
   seconds of local midnight could land on the other day than in an official
   almanac computed with a different ephemeris. None occurs in the tested
   1900–2100 table.
4. The exact five Tết days and the second National Day are decided by the
   Prime Minister each year; the defaults are a heuristic that matches
   2021–2026. Day swaps (làm bù) announced by the government are not modelled,
   and compensatory days follow the general rule of Art. 111(3).
5. Holidays reflect the law as of December 2026. Foreign employees' extra
   days (their national day and New Year) are not included.
6. Leap months share the can-chi of the regular month they follow.

Vietnamese tax codes, ID numbers, phone numbers, money and provinces are out
of scope; see [laravel-vietnam-toolkit](https://github.com/thanhan92f1/laravel-vietnam-toolkit).

## Development

```bash
composer install
composer test && composer analyse && composer lint
```

See [CONTRIBUTING.md](CONTRIBUTING.md). Security issues: [SECURITY.md](SECURITY.md).

## Credits

Calendar rules as described by Hồ Ngọc Đức; astronomical formulas from Jean
Meeus, *Astronomical Algorithms*; VSOP87 by P. Bretagnon and G. Francou;
ΔT polynomials by F. Espenak and J. Meeus. The code is an independent
implementation.

## License

MIT, see [LICENSE](LICENSE).
