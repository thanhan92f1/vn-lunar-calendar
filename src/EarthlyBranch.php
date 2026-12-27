<?php

declare(strict_types=1);

namespace VnLunar;

/**
 * The twelve earthly branches (địa chi) and their Vietnamese zodiac animals.
 */
enum EarthlyBranch: int
{
    case Ty = 0;
    case Suu = 1;
    case Dan = 2;
    case Mao = 3;
    case Thin = 4;
    case Ti = 5;
    case Ngo = 6;
    case Mui = 7;
    case Than = 8;
    case Dau = 9;
    case Tuat = 10;
    case Hoi = 11;

    /**
     * Vietnamese name, e.g. "Tý".
     */
    public function label(): string
    {
        return match ($this) {
            self::Ty => 'Tý',
            self::Suu => 'Sửu',
            self::Dan => 'Dần',
            self::Mao => 'Mão',
            self::Thin => 'Thìn',
            self::Ti => 'Tỵ',
            self::Ngo => 'Ngọ',
            self::Mui => 'Mùi',
            self::Than => 'Thân',
            self::Dau => 'Dậu',
            self::Tuat => 'Tuất',
            self::Hoi => 'Hợi',
        };
    }

    /**
     * Vietnamese zodiac animal. Note that Mão is the cat in Vietnam (rabbit in
     * China) and Sửu is the water buffalo.
     */
    public function animal(): string
    {
        return match ($this) {
            self::Ty => 'Chuột',
            self::Suu => 'Trâu',
            self::Dan => 'Hổ',
            self::Mao => 'Mèo',
            self::Thin => 'Rồng',
            self::Ti => 'Rắn',
            self::Ngo => 'Ngựa',
            self::Mui => 'Dê',
            self::Than => 'Khỉ',
            self::Dau => 'Gà',
            self::Tuat => 'Chó',
            self::Hoi => 'Lợn',
        };
    }

    /**
     * English name of the Vietnamese zodiac animal.
     */
    public function animalEnglish(): string
    {
        return match ($this) {
            self::Ty => 'Rat',
            self::Suu => 'Buffalo',
            self::Dan => 'Tiger',
            self::Mao => 'Cat',
            self::Thin => 'Dragon',
            self::Ti => 'Snake',
            self::Ngo => 'Horse',
            self::Mui => 'Goat',
            self::Than => 'Monkey',
            self::Dau => 'Rooster',
            self::Tuat => 'Dog',
            self::Hoi => 'Pig',
        };
    }

    /**
     * Branch for any integer index; the index is taken modulo 12.
     */
    public static function fromIndex(int $index): self
    {
        return self::from((($index % 12) + 12) % 12);
    }
}
