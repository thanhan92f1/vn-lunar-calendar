<?php

declare(strict_types=1);

namespace VnLunar\Holidays;

/**
 * Which day next to 2 September is the second National Day holiday. The law
 * says "02/9 and one adjacent day (before or after)"; the Prime Minister
 * picks it every year.
 */
enum NationalDayExtra: string
{
    /**
     * Heuristic that reproduces the announced schedules of 2021-2026: the day
     * after when 2/9 is a Monday, Thursday or Sunday, otherwise the day before.
     */
    case Auto = 'auto';
    case Before = 'before';
    case After = 'after';
}
