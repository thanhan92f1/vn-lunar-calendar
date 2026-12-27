# Contributing

Thanks for taking the time to improve this library.

## Development setup

```bash
composer install
composer test      # PHPUnit
composer analyse   # PHPStan level 8
composer lint      # PHP_CodeSniffer, PSR-12
```

CI runs the same commands on PHP 8.2, 8.3 and 8.4.

## Reporting a wrong date

Calendar bugs are the most valuable reports. Please include:

1. the solar date and the lunar date you expected,
2. the source of the expected value (a printed Vietnamese almanac, the
   Hong Kong Observatory tables, a government announcement, ...),
3. the output of the library.

Fixes for date bugs must come with a regression test citing the source.

## Pull requests

1. Keep changes focused; one topic per pull request.
2. Add or update tests and the changelog (`## [Unreleased]`).
3. Make sure `composer test`, `composer analyse` and `composer lint` pass.

Public holidays follow Vietnamese law. When the law changes, please link the
legal text (law or resolution number and effective date) in the pull request.
