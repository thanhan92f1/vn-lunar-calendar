<?php

declare(strict_types=1);

namespace VnLunar\Laravel\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use VnLunar\LunarCalendar;

/**
 * Validates a lunar date given either as a string ("2025-03-10", or
 * "2023-L02-15" for a leap month) or as an array with the keys year, month,
 * day and optionally leap.
 *
 *     $request->validate(['anniversary' => ['required', new LunarDateRule()]]);
 *     $request->validate(['anniversary' => 'required|lunar_date']);
 */
final class LunarDateRule implements ValidationRule
{
    private readonly LunarCalendar $calendar;

    public function __construct(?LunarCalendar $calendar = null)
    {
        $this->calendar = $calendar ?? new LunarCalendar();
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!self::isValid($this->calendar, $value)) {
            $fail('The :attribute must be a valid Vietnamese lunar date.');
        }
    }

    public static function isValid(LunarCalendar $calendar, mixed $value): bool
    {
        if (is_string($value)) {
            return preg_match('/^(\d{4})-(L?)(\d{1,2})-(\d{1,2})$/i', trim($value), $m) === 1
                && $calendar->isValid((int) $m[1], (int) $m[3], (int) $m[4], $m[2] !== '');
        }

        if (is_array($value)) {
            foreach (['year', 'month', 'day'] as $key) {
                if (!isset($value[$key]) || filter_var($value[$key], FILTER_VALIDATE_INT) === false) {
                    return false;
                }
            }
            $leap = filter_var($value['leap'] ?? false, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
            if ($leap === null) {
                return false;
            }

            return $calendar->isValid((int) $value['year'], (int) $value['month'], (int) $value['day'], $leap);
        }

        return false;
    }
}
