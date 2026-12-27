# vn-lunar-calendar

Vietnamese lunar calendar (âm lịch) for PHP 8.2+: solar ⇄ lunar date
conversion computed for Vietnam's time zone (UTC+7), can-chi names, leap
months, the 24 solar terms (tiết khí) and Vietnamese public holidays, with an
optional Carbon / Laravel integration.

> Status: under construction. The first release will be `v0.1.0`.

## Why

Vietnamese software needs lunar dates for Tết, death anniversaries (giỗ),
Giỗ Tổ Hùng Vương and payroll calendars, but:

1. Most packages port the Chinese calendar. Vietnam computes the calendar at
   the 105°E meridian (UTC+7), China at 120°E (UTC+8), so the two calendars
   disagree on some dates: Tết 1985 was on 21 January in Vietnam and on
   20 February in China; Tết 2007 was one day apart.
2. Holiday lists are usually hard-coded per year, even though two of them
   (Tết and Giỗ Tổ) move with the lunar calendar and the Labour Code keeps
   changing (2/9 became two days in 2021, 24/11 was added in 2026, 27/7 in
   2027).

This library computes everything from astronomical formulas, without lookup
tables, for the documented range 1900–2199.

## License

MIT, see [LICENSE](LICENSE).
