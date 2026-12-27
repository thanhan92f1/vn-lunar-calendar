<?php

declare(strict_types=1);

namespace VnLunar;

/**
 * The 24 solar terms (tiết khí). The backing value is the index counted from
 * the March equinox; the term begins when the Sun's apparent ecliptic
 * longitude reaches value × 15 degrees.
 */
enum SolarTerm: int
{
    case XuanPhan = 0;
    case ThanhMinh = 1;
    case CocVu = 2;
    case LapHa = 3;
    case TieuMan = 4;
    case MangChung = 5;
    case HaChi = 6;
    case TieuThu = 7;
    case DaiThu = 8;
    case LapThu = 9;
    case XuThu = 10;
    case BachLo = 11;
    case ThuPhan = 12;
    case HanLo = 13;
    case SuongGiang = 14;
    case LapDong = 15;
    case TieuTuyet = 16;
    case DaiTuyet = 17;
    case DongChi = 18;
    case TieuHan = 19;
    case DaiHan = 20;
    case LapXuan = 21;
    case VuThuy = 22;
    case KinhTrap = 23;

    /**
     * Solar longitude in degrees at which the term begins.
     */
    public function longitude(): int
    {
        return $this->value * 15;
    }

    /**
     * Principal terms (trung khí) sit on multiples of 30 degrees; a lunar
     * month without one becomes the leap month.
     */
    public function isPrincipal(): bool
    {
        return $this->value % 2 === 0;
    }

    /**
     * Vietnamese name, e.g. "Đông chí".
     */
    public function label(): string
    {
        return match ($this) {
            self::XuanPhan => 'Xuân phân',
            self::ThanhMinh => 'Thanh minh',
            self::CocVu => 'Cốc vũ',
            self::LapHa => 'Lập hạ',
            self::TieuMan => 'Tiểu mãn',
            self::MangChung => 'Mang chủng',
            self::HaChi => 'Hạ chí',
            self::TieuThu => 'Tiểu thử',
            self::DaiThu => 'Đại thử',
            self::LapThu => 'Lập thu',
            self::XuThu => 'Xử thử',
            self::BachLo => 'Bạch lộ',
            self::ThuPhan => 'Thu phân',
            self::HanLo => 'Hàn lộ',
            self::SuongGiang => 'Sương giáng',
            self::LapDong => 'Lập đông',
            self::TieuTuyet => 'Tiểu tuyết',
            self::DaiTuyet => 'Đại tuyết',
            self::DongChi => 'Đông chí',
            self::TieuHan => 'Tiểu hàn',
            self::DaiHan => 'Đại hàn',
            self::LapXuan => 'Lập xuân',
            self::VuThuy => 'Vũ thủy',
            self::KinhTrap => 'Kinh trập',
        };
    }

    /**
     * Common English rendering, e.g. "Winter Solstice".
     */
    public function englishLabel(): string
    {
        return match ($this) {
            self::XuanPhan => 'Spring Equinox',
            self::ThanhMinh => 'Pure Brightness',
            self::CocVu => 'Grain Rain',
            self::LapHa => 'Start of Summer',
            self::TieuMan => 'Grain Buds',
            self::MangChung => 'Grain in Ear',
            self::HaChi => 'Summer Solstice',
            self::TieuThu => 'Minor Heat',
            self::DaiThu => 'Major Heat',
            self::LapThu => 'Start of Autumn',
            self::XuThu => 'End of Heat',
            self::BachLo => 'White Dew',
            self::ThuPhan => 'Autumn Equinox',
            self::HanLo => 'Cold Dew',
            self::SuongGiang => 'Frost Descent',
            self::LapDong => 'Start of Winter',
            self::TieuTuyet => 'Minor Snow',
            self::DaiTuyet => 'Major Snow',
            self::DongChi => 'Winter Solstice',
            self::TieuHan => 'Minor Cold',
            self::DaiHan => 'Major Cold',
            self::LapXuan => 'Start of Spring',
            self::VuThuy => 'Rain Water',
            self::KinhTrap => 'Awakening of Insects',
        };
    }

    /**
     * Term in effect for a solar longitude in degrees.
     */
    public static function fromLongitude(float $degrees): self
    {
        $normalized = fmod(fmod($degrees, 360.0) + 360.0, 360.0);

        return self::from(((int) floor($normalized / 15.0)) % 24);
    }
}
