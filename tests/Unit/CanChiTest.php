<?php

declare(strict_types=1);

namespace VnLunar\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use VnLunar\CanChi;
use VnLunar\EarthlyBranch;
use VnLunar\HeavenlyStem;
use VnLunar\Internal\Astronomy;

final class CanChiTest extends TestCase
{
    /**
     * @return iterable<string, array{int, string, string}>
     */
    public static function years(): iterable
    {
        yield '1900' => [1900, 'Canh Tý', 'Chuột'];
        yield '1945' => [1945, 'Ất Dậu', 'Gà'];
        yield '1968' => [1968, 'Mậu Thân', 'Khỉ'];
        yield '1975' => [1975, 'Ất Mão', 'Mèo'];
        yield '1984' => [1984, 'Giáp Tý', 'Chuột'];
        yield '2000' => [2000, 'Canh Thìn', 'Rồng'];
        yield '2023' => [2023, 'Quý Mão', 'Mèo'];
        yield '2024' => [2024, 'Giáp Thìn', 'Rồng'];
        yield '2025' => [2025, 'Ất Tỵ', 'Rắn'];
        yield '2026' => [2026, 'Bính Ngọ', 'Ngựa'];
        yield '2199' => [2199, 'Kỷ Hợi', 'Lợn'];
    }

    #[DataProvider('years')]
    public function testYear(int $year, string $name, string $animal): void
    {
        $canChi = CanChi::ofYear($year);
        self::assertSame($name, $canChi->name());
        self::assertSame($name, (string) $canChi);
        self::assertSame($animal, $canChi->branch->animal());
    }

    public function testMonthOneIsAlwaysADanMonth(): void
    {
        // Giáp/Kỷ years start with Bính Dần, Ất/Canh with Mậu Dần, ...
        self::assertSame('Bính Dần', CanChi::ofMonth(2024, 1)->name());
        self::assertSame('Mậu Dần', CanChi::ofMonth(2025, 1)->name());
        self::assertSame('Canh Dần', CanChi::ofMonth(2026, 1)->name());
        self::assertSame('Đinh Sửu', CanChi::ofMonth(2024, 12)->name());
    }

    public function testDay(): void
    {
        self::assertSame('Mậu Ngọ', CanChi::ofDay(Astronomy::jdnFromGregorian(2000, 1, 1))->name());
        self::assertSame('Mậu Tuất', CanChi::ofDay(Astronomy::jdnFromGregorian(2025, 1, 29))->name());
        // The day cycle repeats every 60 days.
        $jdn = Astronomy::jdnFromGregorian(2024, 5, 17);
        self::assertTrue(CanChi::ofDay($jdn)->equals(CanChi::ofDay($jdn + 60)));
        self::assertFalse(CanChi::ofDay($jdn)->equals(CanChi::ofDay($jdn + 1)));
    }

    public function testCycleIndex(): void
    {
        self::assertSame(0, (new CanChi(HeavenlyStem::Giap, EarthlyBranch::Ty))->cycleIndex());
        self::assertSame(10, (new CanChi(HeavenlyStem::Giap, EarthlyBranch::Tuat))->cycleIndex());
        self::assertSame(59, (new CanChi(HeavenlyStem::Quy, EarthlyBranch::Hoi))->cycleIndex());
        self::assertSame(40, CanChi::ofYear(2024)->cycleIndex());
        for ($i = 0; $i < 60; ++$i) {
            self::assertSame($i, (new CanChi(HeavenlyStem::fromIndex($i), EarthlyBranch::fromIndex($i)))->cycleIndex());
        }
    }

    public function testRejectsMismatchedParity(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new CanChi(HeavenlyStem::Giap, EarthlyBranch::Suu);
    }

    public function testNegativeIndexesWrap(): void
    {
        self::assertSame(HeavenlyStem::Quy, HeavenlyStem::fromIndex(-1));
        self::assertSame(EarthlyBranch::Hoi, EarthlyBranch::fromIndex(-1));
        self::assertSame('Buffalo', EarthlyBranch::Suu->animalEnglish());
    }
}
