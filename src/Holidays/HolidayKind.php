<?php

declare(strict_types=1);

namespace VnLunar\Holidays;

/**
 * Paid public holidays (ngày nghỉ lễ, tết hưởng nguyên lương).
 */
enum HolidayKind: string
{
    case NewYear = 'new_year';
    case LunarNewYear = 'lunar_new_year';
    case HungKings = 'hung_kings';
    case ReunificationDay = 'reunification_day';
    case LabourDay = 'labour_day';
    case WarInvalidsAndMartyrsDay = 'war_invalids_and_martyrs_day';
    case NationalDay = 'national_day';
    case CultureDay = 'culture_day';

    public function label(): string
    {
        return match ($this) {
            self::NewYear => 'Tết Dương lịch',
            self::LunarNewYear => 'Tết Nguyên Đán',
            self::HungKings => 'Giỗ Tổ Hùng Vương',
            self::ReunificationDay => 'Ngày Chiến thắng',
            self::LabourDay => 'Ngày Quốc tế Lao động',
            self::WarInvalidsAndMartyrsDay => 'Ngày Tổ quốc tri ân - Ngày Thương binh, liệt sĩ',
            self::NationalDay => 'Quốc khánh',
            self::CultureDay => 'Ngày Văn hóa Việt Nam',
        };
    }

    public function englishLabel(): string
    {
        return match ($this) {
            self::NewYear => "New Year's Day",
            self::LunarNewYear => 'Lunar New Year (Tết)',
            self::HungKings => 'Hùng Kings Commemoration Day',
            self::ReunificationDay => 'Reunification Day',
            self::LabourDay => 'International Labour Day',
            self::WarInvalidsAndMartyrsDay => 'War Invalids and Martyrs Day',
            self::NationalDay => 'National Day',
            self::CultureDay => 'Vietnamese Culture Day',
        };
    }

    /**
     * Whether the date follows the lunar calendar.
     */
    public function isLunar(): bool
    {
        return $this === self::LunarNewYear || $this === self::HungKings;
    }
}
