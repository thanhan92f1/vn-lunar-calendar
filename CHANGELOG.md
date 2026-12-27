# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.1.0] - 2026-12-27

### Added

- Solar ⇄ lunar conversion for 1900–2199 computed from Meeus' new-moon
  algorithm and the abridged VSOP87 solar longitude, following the
  Vietnamese calendar rules at UTC+7 (offset configurable, e.g. UTC+8 for the
  Chinese calendar).
- Leap months, month lengths, whole lunar years and Tết dates.
- Can-chi names for year, month and day; Vietnamese zodiac animals.
- The 24 solar terms (tiết khí) with exact instants and local dates.
- Vietnamese paid public holidays 2013–2199 (Labour Code 2012 and 2019,
  Resolution 28/2026/QH16, Law 52/2026/QH16) and a compensatory-day helper.
- Carbon macros `toLunar()` and `fromLunar()`.
- Laravel service provider, `Lunar` facade, `LunarDateRule` and the
  `lunar_date` validation rule.

[Unreleased]: https://github.com/thanhan92f1/vn-lunar-calendar/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/thanhan92f1/vn-lunar-calendar/releases/tag/v0.1.0
