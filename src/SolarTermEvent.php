<?php

declare(strict_types=1);

namespace VnLunar;

/**
 * The beginning of a solar term: the exact instant and the local civil day.
 */
final readonly class SolarTermEvent
{
    public function __construct(
        public SolarTerm $term,
        public SolarDate $date,
        public \DateTimeImmutable $instant,
    ) {
    }
}
