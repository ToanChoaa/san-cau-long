<?php

namespace App\Services\DatSan;

use App\Models\CoSoSan;
use App\Models\San;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Dựng lưới giờ của một cơ sở trong một ngày: mỗi sân đang HOAT_DONG x mỗi ô 30 phút
 * từ giờ mở cửa đến giờ đóng cửa. CHỈ ĐỌC, không khóa gì.
 *
 * Lưới chỉ để hiển thị: khi bấm đặt, DatSanService vẫn kiểm tra lại trong transaction có khóa.
 * Quy tắc "ô bị chiếm" giống hệt DatSanService (giữ chỗ quá hạn coi như đã trả sân).
 */
class LuoiGioService
{
    public const TRONG = 'TRONG';

    public const DA_DAT = 'DA_DAT';

    public const DANG_GIU = 'DANG_GIU';

    public const KHOA = 'KHOA';

    public const DA_QUA = 'DA_QUA';

    public const BUOC_PHUT = 30;

    /**
     * @return array{
     *     cacO: array<int, array{phut: int, nhan: string}>,
     *     sans: array<int, array{san: San, trangThai: array<int, string>}>
     * }
     */
    public function dungLuoi(CoSoSan $coSo, string $ngay): array
    {
        $moCua = $this->gioSangPhut($coSo->gio_mo_cua);
        $dongCua = $this->gioSangPhut($coSo->gio_dong_cua);

        $cacO = [];
        for ($p = $moCua; $p + self::BUOC_PHUT <= $dongCua; $p += self::BUOC_PHUT) {
            $cacO[] = ['phut' => $p, 'nhan' => sprintf('%02d:%02d', intdiv($p, 60), $p % 60)];
        }

        $sans = $coSo->sans()->where('trang_thai', San::TRANG_THAI_HOAT_DONG)->orderBy('so_san')->get();
        $maSans = $sans->pluck('ma_san');

        $chiTiets = DB::table('chi_tiet_dat_san as ct')
            ->join('don_dat_san as d', 'd.ma_don_dat', '=', 'ct.ma_don_dat')
            ->whereIn('ct.ma_san', $maSans)
            ->whereDate('ct.ngay_choi', $ngay)
            ->whereIn('ct.trang_thai', DatSanService::TRANG_THAI_CHIEM_SAN)
            ->where(function ($q) {
                $q->where('ct.trang_thai', '<>', 'GIU_CHO')
                    ->orWhere('d.thoi_gian_het_han_giu_cho', '>', now());
            })
            ->get(['ct.ma_san', 'ct.gio_bat_dau', 'ct.gio_ket_thuc', 'ct.trang_thai']);

        $lichKhoas = DB::table('lich_khoa_san')
            ->whereIn('ma_san', $maSans)
            ->whereDate('ngay', $ngay)
            ->get(['ma_san', 'gio_bat_dau', 'gio_ket_thuc']);

        $laHomNay = $ngay === now()->toDateString();
        $phutHienTai = now()->hour * 60 + now()->minute;

        $ketQua = [];
        foreach ($sans as $san) {
            $trangThai = [];

            foreach ($cacO as $o) {
                $tu = $o['phut'];
                $den = $tu + self::BUOC_PHUT;
                $trangThai[$tu] = self::TRONG;

                if ($laHomNay && $tu <= $phutHienTai) {
                    $trangThai[$tu] = self::DA_QUA;

                    continue;
                }

                foreach ($lichKhoas->where('ma_san', $san->ma_san) as $k) {
                    if ($k->gio_bat_dau === null || ($this->gioSangPhut($k->gio_bat_dau) < $den && $this->gioSangPhut($k->gio_ket_thuc) > $tu)) {
                        $trangThai[$tu] = self::KHOA;
                    }
                }

                if ($trangThai[$tu] !== self::TRONG) {
                    continue;
                }

                foreach ($chiTiets->where('ma_san', $san->ma_san) as $ct) {
                    if ($this->gioSangPhut($ct->gio_bat_dau) < $den && $this->gioSangPhut($ct->gio_ket_thuc) > $tu) {
                        $trangThai[$tu] = $ct->trang_thai === 'GIU_CHO' ? self::DANG_GIU : self::DA_DAT;
                    }
                }
            }

            $ketQua[] = ['san' => $san, 'trangThai' => $trangThai];
        }

        return ['cacO' => $cacO, 'sans' => $ketQua];
    }

    /** Các ngày khách được chọn: hôm nay -> hôm nay + 30. */
    public function cacNgayDatDuoc(): array
    {
        $ngays = [];
        for ($i = 0; $i <= DatSanService::SO_NGAY_DAT_TRUOC_TOI_DA; $i++) {
            $ngays[] = now()->startOfDay()->addDays($i);
        }

        return $ngays;
    }

    private function gioSangPhut(string $gio): int
    {
        $phan = explode(':', $gio);

        return (int) $phan[0] * 60 + (int) ($phan[1] ?? 0);
    }

    /** Ngày hợp lệ để hiển thị lưới (Y-m-d, trong khoảng được đặt), ngược lại trả hôm nay. */
    public function chuanHoaNgay(?string $ngay): string
    {
        $homNay = now()->toDateString();

        if (! $ngay || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngay)) {
            return $homNay;
        }

        try {
            $d = Carbon::createFromFormat('!Y-m-d', $ngay);
        } catch (\Throwable) {
            return $homNay;
        }

        $toiDa = now()->addDays(DatSanService::SO_NGAY_DAT_TRUOC_TOI_DA)->toDateString();

        return ($d->toDateString() < $homNay || $d->toDateString() > $toiDa) ? $homNay : $d->toDateString();
    }
}
