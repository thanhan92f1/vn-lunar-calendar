<?php

declare(strict_types=1);

namespace VnLunar;

use VnLunar\Exception\InvalidDateException;
use VnLunar\Internal\Astronomy;

/**
 * A civil (Gregorian) calendar date without time or time zone.
 */
final readonly class SolarDate implements \Stringable
{
    public int $year;
    public int $month;
    public int $day;

    private function __construct(int $year, int $month, int $day)
    {
        $this->year = $year;
        $this->month = $month;
        $this->day = $day;
    }

    /**
     * @throws InvalidDateException when the date does not exist
     */
    public static function of(int $year, int $month, int $day): self
    {
        if ($year < 1 || !checkdate($month, $day, $year)) {
            throw new InvalidDateException(
                sprintf('%04d-%02d-%02d is not a valid Gregorian date.', $year, $month, $day),
            );
        }

        return new self($year, $month, $day);
    }

    /**
     * Parses an ISO 8601 calendar date such as "2025-01-29".
     *
     * @throws InvalidDateException
     */
    public static function parse(string $value): self
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($value), $m) !== 1) {
            throw new InvalidDateException(sprintf('"%s" is not a YYYY-MM-DD date.', $value));
        }

        return self::of((int) $m[1], (int) $m[2], (int) $m[3]);
    }

    /**
     * Takes the calendar date of the given object in its own time zone.
     */
    public static function fromDateTime(\DateTimeInterface $dateTime): self
    {
        return new self((int) $dateTime->format('Y'), (int) $dateTime->format('n'), (int) $dateTime->format('j'));
    }

    public static function fromJulianDayNumber(int $jdn): self
    {
        [$year, $month, $day] = Astronomy::gregorianFromJdn($jdn);

        return new self($year, $month, $day);
    }

    public function julianDayNumber(): int
    {
        return Astronomy::jdnFromGregorian($this->year, $this->month, $this->day);
    }

    /**
     * ISO-8601 day of week: 1 = Monday ... 7 = Sunday.
     */
    public function dayOfWeek(): int
    {
        return $this->julianDayNumber() % 7 + 1;
    }

    public function addDays(int $days): self
    {
        return self::fromJulianDayNumber($this->julianDayNumber() + $days);
    }

    /**
     * Midnight of this date in the given time zone (PHP's default zone when null).
     */
    public function toDateTimeImmutable(\DateTimeZone|string|null $timezone = null): \DateTimeImmutable
    {
        if (is_string($timezone)) {
            $timezone = new \DateTimeZone($timezone);
        }
        $timezone ??= new \DateTimeZone(date_default_timezone_get());

        return (new \DateTimeImmutable('now', $timezone))
            ->setDate($this->year, $this->month, $this->day)
            ->setTime(0, 0);
    }

    /**
     * Negative, zero or positive like the spaceship operator.
     */
    public function compare(self $other): int
    {
        return [$this->year, $this->month, $this->day] <=> [$other->year, $other->month, $other->day];
    }

    public function equals(self $other): bool
    {
        return $this->compare($other) === 0;
    }

    public function __toString(): string
    {
        return sprintf('%04d-%02d-%02d', $this->year, $this->month, $this->day);
    }
}
