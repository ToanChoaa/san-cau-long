<?php

namespace App\Services;

use App\Models\BangGiaSan;
use App\Models\San;
use Carbon\Carbon;

class KiemTraDoPhuGia
{
    /**
     * Kiểm tra độ phủ giờ của các khung giá đang hoạt động và có hiệu lực hôm nay
     * đối với một sân thuộc cơ sở.
     *
     * @param San $san
     * @return array Danh sách các cảnh báo khoảng hở hoặc thiếu khung giá
     */
    public function kiemTra(San $san): array
    {
        $coSo = $san->coSo;
        if (!$coSo) {
            return [];
        }

        // Chuyển giờ mở cửa và đóng cửa của cơ sở sang tổng số phút trong ngày
        $moCuaPhut = $this->gioSangPhut($coSo->gio_mo_cua);
        $dongCuaPhut = $this->gioSangPhut($coSo->gio_dong_cua);

        if ($dongCuaPhut <= $moCuaPhut) {
            return [];
        }

        $homNay = Carbon::today()->toDateString();

        // Lấy các khung giá đang hoạt động và có hiệu lực hôm nay
        $danhSachGia = $san->bangGiaSans()
            ->where('dang_hoat_dong', true)
            ->where(function ($query) use ($homNay) {
                $query->whereNull('tu_ngay')->orWhere('tu_ngay', '<=', $homNay);
            })
            ->where(function ($query) use ($homNay) {
                $query->whereNull('den_ngay')->orWhere('den_ngay', '>=', $homNay);
            })
            ->orderBy('gio_bat_dau')
            ->get();

        // Nhóm theo loai_ngay -> loai_khach
        $giaNhom = $danhSachGia
            ->groupBy('loai_ngay')
            ->map(function ($itemsTheoNgay) {
                return $itemsTheoNgay->groupBy('loai_khach');
            });

        $ketQua = [];

        // Duyệt theo đúng thứ tự cố định: NGAY_THUONG, CUOI_TUAN, NGAY_LE
        // và VANG_LAI, THANH_VIEN, CO_DINH
        foreach (BangGiaSan::DANH_SACH_LOAI_NGAY as $maLoaiNgay => $tenLoaiNgay) {
            foreach (BangGiaSan::DANH_SACH_LOAI_KHACH as $maLoaiKhach => $tenLoaiKhach) {
                $tienTo = "{$tenLoaiNgay} - {$tenLoaiKhach}";

                /** @var \Illuminate\Support\Collection|null $khungGias */
                $khungGias = $giaNhom->get($maLoaiNgay)?->get($maLoaiKhach);

                // Trường hợp 1: Hoàn toàn chưa có khung giá nào đang hoạt động và hiệu lực
                if (!$khungGias || $khungGias->isEmpty()) {
                    $ketQua[] = "{$tienTo}: Chưa có khung giá nào đang hoạt động và có hiệu lực.";
                    continue;
                }

                // Trường hợp 2: Có ít nhất một khung giá, duyệt tìm khoảng hở
                $daPhuDen = $moCuaPhut;

                foreach ($khungGias as $khung) {
                    $batDau = $this->gioSangPhut($khung->gio_bat_dau);
                    $ketThuc = $this->gioSangPhut($khung->gio_ket_thuc);

                    // Khung hoàn toàn nằm ngoài khoảng giờ mở/đóng cửa của cơ sở
                    if ($ketThuc <= $moCuaPhut || $batDau >= $dongCuaPhut) {
                        continue;
                    }

                    // Cắt khung về phạm vi hoạt động của cơ sở
                    $batDau = max($batDau, $moCuaPhut);
                    $ketThuc = min($ketThuc, $dongCuaPhut);

                    // Nếu có khoảng hở giữa mốc đã phủ đến và mốc bắt đầu của khung này
                    if ($batDau > $daPhuDen) {
                        $ketQua[] = "{$tienTo}: chưa có giá từ " . $this->phutSangGio($daPhuDen) . " đến " . $this->phutSangGio($batDau);
                    }

                    // Cập nhật mốc đã phủ đến
                    $daPhuDen = max($daPhuDen, $ketThuc);
                }

                // Kiểm tra khoảng hở ở cuối (từ mốc đã phủ đến lúc đóng cửa)
                if ($daPhuDen < $dongCuaPhut) {
                    $ketQua[] = "{$tienTo}: chưa có giá từ " . $this->phutSangGio($daPhuDen) . " đến " . $this->phutSangGio($dongCuaPhut);
                }
            }
        }

        return $ketQua;
    }

    /**
     * Chuyển chuỗi định dạng HH:MM hoặc HH:MM:SS sang số phút tính từ 00:00.
     */
    private function gioSangPhut(string $gio): int
    {
        $parts = explode(':', $gio);
        $h = isset($parts[0]) ? (int) $parts[0] : 0;
        $m = isset($parts[1]) ? (int) $parts[1] : 0;

        return $h * 60 + $m;
    }

    /**
     * Chuyển số phút tính từ 00:00 sang chuỗi định dạng HH:MM.
     */
    private function phutSangGio(int $phut): string
    {
        $h = intdiv($phut, 60);
        $m = $phut % 60;

        return sprintf('%02d:%02d', $h, $m);
    }
}
