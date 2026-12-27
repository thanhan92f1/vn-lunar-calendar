<?php

declare(strict_types=1);

namespace VnLunar\Exception;

/**
 * Thrown for dates that do not exist, such as 30/2 (solar) or a lunar day 30
 * in a 29-day month, or a leap month that the given year does not have.
 */
final class InvalidDateException extends \InvalidArgumentException
{
}
