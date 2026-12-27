<?php

declare(strict_types=1);

namespace VnLunar;

/**
 * A sexagenary (can-chi) name: one heavenly stem plus one earthly branch,
 * e.g. "Giáp Thìn".
 */
final readonly class CanChi implements \Stringable
{
    public function __construct(
        public HeavenlyStem $stem,
        public EarthlyBranch $branch,
    ) {
        if ($stem->value % 2 !== $branch->value % 2) {
            throw new \InvalidArgumentException(sprintf(
                '%s %s is not a valid sexagenary pair.',
                $stem->label(),
                $branch->label(),
            ));
        }
    }

    /**
     * Can-chi of a lunar year (the year in which its Tết falls).
     */
    public static function ofYear(int $lunarYear): self
    {
        return new self(HeavenlyStem::fromIndex($lunarYear + 6), EarthlyBranch::fromIndex($lunarYear + 8));
    }

    /**
     * Can-chi of a lunar month. Month 1 is always a Dần month; a leap month
     * shares the name of the regular month it follows.
     */
    public static function ofMonth(int $lunarYear, int $month): self
    {
        return new self(HeavenlyStem::fromIndex($lunarYear * 12 + $month + 3), EarthlyBranch::fromIndex($month + 1));
    }

    /**
     * Can-chi of a civil day given its Julian day number.
     */
    public static function ofDay(int $julianDayNumber): self
    {
        return new self(HeavenlyStem::fromIndex($julianDayNumber + 9), EarthlyBranch::fromIndex($julianDayNumber + 1));
    }

    /**
     * Position in the sexagenary cycle, 0 (Giáp Tý) to 59 (Quý Hợi).
     */
    public function cycleIndex(): int
    {
        // Solve i ≡ stem (mod 10), i ≡ branch (mod 12).
        return (6 * $this->stem->value - 5 * $this->branch->value + 60) % 60;
    }

    public function name(): string
    {
        return $this->stem->label() . ' ' . $this->branch->label();
    }

    public function equals(self $other): bool
    {
        return $this->stem === $other->stem && $this->branch === $other->branch;
    }

    public function __toString(): string
    {
        return $this->name();
    }
}
