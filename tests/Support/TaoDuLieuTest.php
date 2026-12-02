<?php

namespace Tests\Support;

use App\Models\CoSoSan;
use App\Models\KhuyenMai;
use App\Models\NgayDacBiet;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\VaiTro;
use Illuminate\Support\Facades\DB;

/**
 * Helper tạo dữ liệu nhỏ cho test.
 * Dùng cùng trait DatabaseTransactions nên mọi thứ tự rollback sau mỗi test.
 */
trait TaoDuLieuTest
{
    private int $demDuLieu = 0;

    protected function duyNhat(): string
    {
        return (string) (++$this->demDuLieu).substr(uniqid(), -6);
    }

    protected function taoNguoiDung(string $maVaiTro, array $them = []): NguoiDung
    {
        $n = $this->duyNhat();

        $nguoiDung = new NguoiDung;
        $nguoiDung->forceFill(array_merge([
            'ma_vai_tro' => VaiTro::where('ma_code', $maVaiTro)->value('ma_vai_tro'),
            'ho_ten' => "Test {$maVaiTro} {$n}",
            'so_dien_thoai' => '09'.str_pad(substr($n, 0, 8), 8, '0'),
            'email' => strtolower($maVaiTro)."{$n}@test.local",
            'mat_khau_hash' => 'MatKhauTest123',
            'trang_thai' => 'ACTIVE',
        ], $them))->save();

        return $nguoiDung;
    }

    protected function taoCoSo(NguoiDung $chuSan, array $them = []): CoSoSan
    {
        $n = $this->duyNhat();

        return CoSoSan::create(array_merge([
            'ma_chu_san' => $chuSan->ma_nguoi_dung,
            'ma_co_so_code' => "CS-T{$n}",
            'ten_co_so' => "Cơ sở test {$n}",
            'dia_chi' => '1 Đường Test',
            'tinh_thanh' => 'TP. Hồ Chí Minh',
            'gio_mo_cua' => '05:00:00',
            'gio_dong_cua' => '22:00:00',
            'dang_hoat_dong' => true,
        ], $them));
    }

    protected function taoSan(CoSoSan $coSo, array $them = []): San
    {
        $soSan = ((int) $coSo->sans()->max('so_san')) + 1;

        return San::create(array_merge([
            'ma_co_so' => $coSo->ma_co_so,
            'ma_san_code' => "S{$soSan}-".$this->duyNhat(),
            'ten_san' => "Sân {$soSan}",
            'so_san' => $soSan,
            'loai_san' => 'TRONG_NHA',
            'trang_thai' => 'HOAT_DONG',
        ], $them));
    }

    /**
     * Tạo 1 đơn + 1 chi tiết đặt sân (chèn thẳng vào DB, không qua service đặt sân).
     * Trả về mã chi tiết.
     */
    protected function taoLuotDat(San $san, string $ngay, string $trangThai = 'DA_DAT', string $gioBatDau = '18:00:00', string $gioKetThuc = '19:00:00'): int
    {
        $khach = $this->taoNguoiDung(VaiTro::CUSTOMER);

        $maDon = DB::table('don_dat_san')->insertGetId([
            'ma_don_code' => 'T'.$this->duyNhat(),
            'ma_khach_hang' => $khach->ma_nguoi_dung,
            'trang_thai' => $trangThai === 'DA_DAT' ? 'DA_XAC_NHAN' : $trangThai,
            'thoi_gian_het_han_giu_cho' => now()->addMinutes(15),
        ]);

        return DB::table('chi_tiet_dat_san')->insertGetId([
            'ma_don_dat' => $maDon,
            'ma_san' => $san->ma_san,
            'ngay_choi' => $ngay,
            'gio_bat_dau' => $gioBatDau,
            'gio_ket_thuc' => $gioKetThuc,
            'trang_thai' => $trangThai,
        ]);
    }

    /** Tạo khuyến mãi; $coSo = null nghĩa là khuyến mãi toàn hệ thống. */
    protected function taoKhuyenMai(?CoSoSan $coSo = null, array $them = []): KhuyenMai
    {
        return KhuyenMai::create(array_merge([
            'ma_code' => 'KM'.strtoupper($this->duyNhat()),
            'ma_co_so' => $coSo?->ma_co_so,
            'ten_khuyen_mai' => 'Khuyến mãi test',
            'loai_giam' => 'PHAN_TRAM',
            'gia_tri_giam' => 10,
            'giam_toi_da' => 50000,
            'don_hang_toi_thieu' => 0,
            'ap_dung_cho' => 'TAT_CA',
            'tu_luc' => now()->subDay(),
            'den_luc' => now()->addMonth(),
            'dang_hoat_dong' => true,
        ], $them));
    }

    /** Tạo ngày đặc biệt; $coSo = null nghĩa là ngày chung cho mọi cơ sở. */
    protected function taoNgayDacBiet(?CoSoSan $coSo = null, ?string $ngay = null, array $them = []): NgayDacBiet
    {
        return NgayDacBiet::create(array_merge([
            'ma_co_so' => $coSo?->ma_co_so,
            'ngay' => $ngay ?? now()->addDays(1000 + (++$this->demDuLieu))->toDateString(), // bộ đếm: mỗi lần gọi một ngày khác, không ngẫu nhiên
            'ten_ngay' => 'Ngày test',
            'loai_ngay' => 'NGAY_LE',
            'ap_dung_gia_ngay_le' => true,
            'dang_hoat_dong' => true,
        ], $them));
    }

    /**
     * Bảng giá phủ 05:00-22:00 cho mọi loại ngày, khách VANG_LAI và THANH_VIEN.
     * Mỗi loại ngày có 2 khung: 05:00-16:00 (giá thấp) và 16:00-22:00 (giá cao điểm).
     *
     * @param  array<string, array{0: int, 1: int}>  $gia  loai_ngay => [giá thấp, giá cao điểm] cho VANG_LAI
     */
    protected function taoBangGiaDayDu(San $san, array $gia = [], int $giamThanhVien = 10000): void
    {
        $gia = array_merge([
            'NGAY_THUONG' => [60000, 100000],
            'CUOI_TUAN' => [70000, 110000],
            'NGAY_LE' => [150000, 150000],
        ], $gia);

        foreach ($gia as $loaiNgay => [$thap, $cao]) {
            foreach (['VANG_LAI' => 0, 'THANH_VIEN' => $giamThanhVien] as $loaiKhach => $giam) {
                foreach ([['05:00:00', '16:00:00', $thap], ['16:00:00', '22:00:00', $cao]] as [$tu, $den, $gia1]) {
                    DB::table('bang_gia_san')->insert([
                        'ma_san' => $san->ma_san,
                        'loai_ngay' => $loaiNgay,
                        'loai_khach' => $loaiKhach,
                        'gio_bat_dau' => $tu,
                        'gio_ket_thuc' => $den,
                        'gia_moi_gio' => $gia1 - $giam,
                        'dang_hoat_dong' => 1,
                    ]);
                }
            }
        }
    }
}
