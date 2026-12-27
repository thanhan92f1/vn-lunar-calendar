<?php

declare(strict_types=1);

namespace VnLunar;

/**
 * The ten heavenly stems (thiên can).
 */
enum HeavenlyStem: int
{
    case Giap = 0;
    case At = 1;
    case Binh = 2;
    case Dinh = 3;
    case Mau = 4;
    case Ky = 5;
    case Canh = 6;
    case Tan = 7;
    case Nham = 8;
    case Quy = 9;

    /**
     * Vietnamese name, e.g. "Giáp".
     */
    public function label(): string
    {
        return match ($this) {
            self::Giap => 'Giáp',
            self::At => 'Ất',
            self::Binh => 'Bính',
            self::Dinh => 'Đinh',
            self::Mau => 'Mậu',
            self::Ky => 'Kỷ',
            self::Canh => 'Canh',
            self::Tan => 'Tân',
            self::Nham => 'Nhâm',
            self::Quy => 'Quý',
        };
    }

    /**
     * Stem for any integer index; the index is taken modulo 10.
     */
    public static function fromIndex(int $index): self
    {
        return self::from((($index % 10) + 10) % 10);
    }
}
