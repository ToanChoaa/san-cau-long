<?php

namespace App\Services\DatSan;

use App\Exceptions\DatSan\KhongCoQuyenDatSanException;
use App\Exceptions\DatSan\ThanhToanKhongHopLeException;
use App\Models\ChiTietDatSan;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Models\ThanhToan;
use Illuminate\Support\Facades\DB;

/**
 * Nhân viên / chủ sân xác nhận đã nhận tiền cho một đơn đặt sân.
 *
 * - Ghi đúng SỐ TIỀN THỰC NHẬN vào thanh_toan (DA_THANH_TOAN). Mỗi lần nhận là 1 dòng,
 *   không bao giờ sửa / xóa dòng cũ.
 * - Được trả một phần (TIỀN CỌC, tối thiểu 50% tổng) rồi trả nốt sau.
 * - Lần xác nhận đầu tiên chuyển đơn GIU_CHO -> DA_XAC_NHAN và chi tiết GIU_CHO -> DA_DAT,
 *   nên đơn đã có cọc không bị cron cho hết hạn nữa.
 * - Đơn hủy / hết hạn: tiền đã nhận phải hoàn lại cho khách (HoanTienService) và không tính doanh thu.
 */
class XacNhanThanhToanService
{
    public const TIEN_MAT = 'TIEN_MAT';

    public const CHUYEN_KHOAN = 'CHUYEN_KHOAN';

    /** Lần nhận tiền đầu tiên phải đạt ít nhất 50% tổng tiền đơn (đã chốt). */
    public const TY_LE_COC_TOI_THIEU = 0.5;

    /** Tiền cọc tối thiểu của đơn, làm tròn lên đến đồng. */
    public static function tienCocToiThieu(DonDatSan $don): float
    {
        return (float) ceil((float) $don->tong_thanh_toan * self::TY_LE_COC_TOI_THIEU);
    }

    /**
     * @return ThanhToan|null null khi đơn 0 đồng (giảm 100%) được xác nhận mà không cần thu tiền
     *
     * @throws ThanhToanKhongHopLeException
     * @throws KhongCoQuyenDatSanException
     */
    public function xacNhan(DonDatSan $don, NguoiDung $nguoiXacNhan, float $soTien, string $phuongThuc, ?string $maGiaoDich = null): ?ThanhToan
    {
        $this->kiemTraPhuongThucVaQuyen($don, $nguoiXacNhan, $phuongThuc);
        $soTien = round($soTien, 2);

        $thanhToan = DB::transaction(function () use ($don, $nguoiXacNhan, $soTien, $phuongThuc, $maGiaoDich) {
            /** @var DonDatSan $don */
            $don = DonDatSan::query()->whereKey($don->getKey())->lockForUpdate()->firstOrFail();

            if ($don->laDonPhaiHoanTien()) {
                throw new ThanhToanKhongHopLeException("Đơn {$don->ma_don_code} đã hủy hoặc hết hạn, không thể ghi nhận thanh toán.");
            }

            if ($don->daQuaHanGiuCho()) {
                throw new ThanhToanKhongHopLeException("Đơn {$don->ma_don_code} đã quá thời gian giữ chỗ. Hãy tạo đơn mới cho khách.");
            }

            $daTra = $don->soTienDaTra();
            $conLai = $don->soTienConLai();

            if ($conLai <= 0 && $don->trang_thai !== 'GIU_CHO') {
                throw new ThanhToanKhongHopLeException("Đơn {$don->ma_don_code} đã được thanh toán đủ.");
            }

            if ($soTien < 0 || ($soTien == 0 && $conLai > 0)) {
                throw new ThanhToanKhongHopLeException('Số tiền nhận phải lớn hơn 0.');
            }

            if ($soTien > $conLai) {
                throw new ThanhToanKhongHopLeException(sprintf(
                    'Số tiền nhận (%s đ) vượt quá số còn phải thu (%s đ).',
                    $this->dinhDangTien($soTien),
                    $this->dinhDangTien($conLai),
                ));
            }

            $cocToiThieu = self::tienCocToiThieu($don);
            if ($daTra + $soTien < $cocToiThieu) {
                throw new ThanhToanKhongHopLeException(sprintf(
                    'Tiền cọc tối thiểu là %d%% tổng tiền (%s đ).',
                    (int) (self::TY_LE_COC_TOI_THIEU * 100),
                    $this->dinhDangTien($cocToiThieu),
                ));
            }

            $thanhToan = $soTien > 0 ? $this->taoThanhToan($don, $nguoiXacNhan, $soTien, $phuongThuc, $maGiaoDich) : null;

            // Lần nhận tiền đầu tiên (cọc hoặc trả đủ) => chốt đơn, không còn hết hạn.
            if ($don->trang_thai === 'GIU_CHO') {
                $don->update(['trang_thai' => 'DA_XAC_NHAN']);
                ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)
                    ->where('trang_thai', 'GIU_CHO')
                    ->update(['trang_thai' => 'DA_DAT']);
            }

            return $thanhToan;
        });

        // Đơn tháng của lịch cố định: đóng tiền xong thì lịch HOAT_DONG ngay (không đợi lệnh định kỳ).
        if ($don->ma_lich_co_dinh && $don->lichCoDinh) {
            app(LichCoDinhService::class)->dongBoTrangThai($don->lichCoDinh);
        }

        return $thanhToan;
    }

    /**
     * Khách chuyển khoản SAU KHI đơn đã hủy / hết hạn: vẫn ghi lại để có dấu vết tiền đã về.
     * Đơn không được khôi phục; số tiền này trở thành "phải hoàn" (HoanTienService) và không tính doanh thu.
     *
     * @throws ThanhToanKhongHopLeException
     * @throws KhongCoQuyenDatSanException
     */
    public function ghiNhanTienSauKhiHuy(DonDatSan $don, NguoiDung $nguoiXacNhan, float $soTien, string $phuongThuc, ?string $maGiaoDich = null): ThanhToan
    {
        $this->kiemTraPhuongThucVaQuyen($don, $nguoiXacNhan, $phuongThuc);
        $soTien = round($soTien, 2);

        if ($soTien <= 0) {
            throw new ThanhToanKhongHopLeException('Số tiền nhận phải lớn hơn 0.');
        }

        return DB::transaction(function () use ($don, $nguoiXacNhan, $soTien, $phuongThuc, $maGiaoDich) {
            /** @var DonDatSan $don */
            $don = DonDatSan::query()->whereKey($don->getKey())->lockForUpdate()->firstOrFail();

            if ($don->daQuaHanGiuCho()) {
                throw new ThanhToanKhongHopLeException('Đơn đang được hệ thống chuyển sang hết hạn, vui lòng thử lại sau 1 phút.');
            }

            if (! $don->laDonPhaiHoanTien()) {
                throw new ThanhToanKhongHopLeException("Đơn {$don->ma_don_code} vẫn còn hiệu lực, hãy dùng chức năng xác nhận thanh toán.");
            }

            return $this->taoThanhToan($don, $nguoiXacNhan, $soTien, $phuongThuc, $maGiaoDich);
        });
    }

    /** Nội dung chuyển khoản chuẩn để đối soát: "THANHTOAN <mã đơn>". */
    public static function noiDungChuyenKhoan(DonDatSan $don): string
    {
        return 'THANHTOAN '.$don->ma_don_code;
    }

    private function kiemTraPhuongThucVaQuyen(DonDatSan $don, NguoiDung $nguoi, string $phuongThuc): void
    {
        if (! in_array($phuongThuc, [self::TIEN_MAT, self::CHUYEN_KHOAN], true)) {
            throw new ThanhToanKhongHopLeException('Phương thức thanh toán không hợp lệ.');
        }

        $coSo = $don->coSo();
        if (! $coSo || ! $nguoi->coQuyenTrenCoSo($coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền ghi nhận tiền cho đơn của cơ sở này.');
        }
    }

    private function taoThanhToan(DonDatSan $don, NguoiDung $nguoi, float $soTien, string $phuongThuc, ?string $maGiaoDich): ThanhToan
    {
        return ThanhToan::create([
            'ma_don_dat' => $don->ma_don_dat,
            'phuong_thuc' => $phuongThuc,
            'so_tien' => $soTien,
            'trang_thai' => 'DA_THANH_TOAN',
            'ma_giao_dich' => $maGiaoDich,
            'noi_dung_chuyen_khoan' => $phuongThuc === self::CHUYEN_KHOAN ? self::noiDungChuyenKhoan($don) : null,
            'ma_nguoi_xac_nhan' => $nguoi->ma_nguoi_dung,
            'thoi_gian_thanh_toan' => now(),
        ]);
    }

    private function dinhDangTien(float $soTien): string
    {
        return number_format($soTien, 0, ',', '.');
    }
}
