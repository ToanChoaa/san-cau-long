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
 * - Ghi đúng SỐ TIỀN THỰC NHẬN vào thanh_toan (DA_THANH_TOAN). Doanh thu chỉ tính từ đây,
 *   nên đơn hết hạn / chưa trả tiền không bao giờ làm tăng doanh thu.
 * - Được trả một phần (TIỀN CỌC) rồi trả nốt sau: mỗi lần là 1 dòng thanh_toan.
 * - Lần xác nhận đầu tiên chuyển đơn GIU_CHO -> DA_XAC_NHAN và chi tiết GIU_CHO -> DA_DAT,
 *   nên đơn đã có cọc không bị cron cho hết hạn nữa.
 * - Không bao giờ xóa / sửa dòng thanh_toan cũ: nếu đơn bị hủy sau đó, tiền cọc vẫn còn lưu.
 */
class XacNhanThanhToanService
{
    public const TIEN_MAT = 'TIEN_MAT';

    public const CHUYEN_KHOAN = 'CHUYEN_KHOAN';

    /**
     * @return ThanhToan|null null khi đơn 0 đồng (giảm 100%) được xác nhận mà không cần thu tiền
     *
     * @throws ThanhToanKhongHopLeException
     * @throws KhongCoQuyenDatSanException
     */
    public function xacNhan(DonDatSan $don, NguoiDung $nguoiXacNhan, float $soTien, string $phuongThuc, ?string $maGiaoDich = null): ?ThanhToan
    {
        if (! in_array($phuongThuc, [self::TIEN_MAT, self::CHUYEN_KHOAN], true)) {
            throw new ThanhToanKhongHopLeException('Phương thức thanh toán không hợp lệ.');
        }

        $coSo = $don->coSo();
        if (! $coSo || ! $nguoiXacNhan->coQuyenTrenCoSo($coSo)) {
            throw new KhongCoQuyenDatSanException('Bạn không có quyền xác nhận thanh toán cho đơn của cơ sở này.');
        }

        $soTien = round($soTien, 2);

        return DB::transaction(function () use ($don, $nguoiXacNhan, $soTien, $phuongThuc, $maGiaoDich) {
            /** @var DonDatSan $don */
            $don = DonDatSan::query()->whereKey($don->getKey())->lockForUpdate()->firstOrFail();

            if (in_array($don->trang_thai, ['DA_HUY', 'HET_HAN'], true)) {
                throw new ThanhToanKhongHopLeException("Đơn {$don->ma_don_code} đã hủy hoặc hết hạn, không thể ghi nhận thanh toán.");
            }

            if ($don->daQuaHanGiuCho()) {
                throw new ThanhToanKhongHopLeException("Đơn {$don->ma_don_code} đã quá thời gian giữ chỗ. Hãy tạo đơn mới cho khách.");
            }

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
                    number_format($soTien, 0, ',', '.'),
                    number_format($conLai, 0, ',', '.'),
                ));
            }

            $thanhToan = null;
            if ($soTien > 0) {
                $thanhToan = ThanhToan::create([
                    'ma_don_dat' => $don->ma_don_dat,
                    'phuong_thuc' => $phuongThuc,
                    'so_tien' => $soTien,
                    'trang_thai' => 'DA_THANH_TOAN',
                    'ma_giao_dich' => $maGiaoDich,
                    'noi_dung_chuyen_khoan' => $phuongThuc === self::CHUYEN_KHOAN ? self::noiDungChuyenKhoan($don) : null,
                    'ma_nguoi_xac_nhan' => $nguoiXacNhan->ma_nguoi_dung,
                    'thoi_gian_thanh_toan' => now(),
                ]);
            }

            // Lần nhận tiền đầu tiên (cọc hoặc trả đủ) => chốt đơn, không còn hết hạn.
            if ($don->trang_thai === 'GIU_CHO') {
                $don->update(['trang_thai' => 'DA_XAC_NHAN']);
                ChiTietDatSan::where('ma_don_dat', $don->ma_don_dat)
                    ->where('trang_thai', 'GIU_CHO')
                    ->update(['trang_thai' => 'DA_DAT']);
            }

            return $thanhToan;
        });
    }

    /** Nội dung chuyển khoản chuẩn để đối soát: "THANHTOAN <mã đơn>". */
    public static function noiDungChuyenKhoan(DonDatSan $don): string
    {
        return 'THANHTOAN '.$don->ma_don_code;
    }
}
