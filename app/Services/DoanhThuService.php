<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Doanh thu đặt sân = TIỀN THỰC NHẬN (thanh_toan.trang_thai = DA_THANH_TOAN), theo thời điểm nhận tiền,
 * CHỈ của đơn còn hiệu lực (không phải DA_HUY / HET_HAN).
 *
 * Không bao giờ tính từ don_dat_san.tong_thanh_toan, vì vậy:
 *   - Đơn giữ chỗ rồi hết hạn (chưa trả đồng nào) => không góp vào doanh thu.
 *   - Đơn đã đặt cọc rồi bị hủy => tiền cọc là tiền PHẢI HOÀN cho khách (chính sách đã chốt),
 *     không tính doanh thu; xem tongPhaiHoan() và bảng hoan_tien.
 * Lưu ý: khi một đơn bị hủy, doanh thu các kỳ trước có tiền của đơn đó sẽ giảm tương ứng.
 */
class DoanhThuService
{
    public const TRANG_THAI_KHONG_TINH = ['DA_HUY', 'HET_HAN'];

    public function tongDaThu(CarbonInterface $tu, CarbonInterface $den, ?int $maCoSo = null): float
    {
        $query = DB::table('thanh_toan as tt')
            ->join('don_dat_san as d', 'd.ma_don_dat', '=', 'tt.ma_don_dat')
            ->where('tt.trang_thai', 'DA_THANH_TOAN')
            ->whereNotIn('d.trang_thai', self::TRANG_THAI_KHONG_TINH)
            ->whereBetween('tt.thoi_gian_thanh_toan', [$tu, $den]);

        $this->locTheoCoSo($query, $maCoSo);

        return round((float) $query->sum('tt.so_tien'), 2);
    }

    /** Tổng tiền sân còn nợ khách (đơn hủy / hết hạn: đã thu - đã hoàn). */
    public function tongPhaiHoan(?int $maCoSo = null): float
    {
        $daThu = DB::table('thanh_toan as tt')
            ->join('don_dat_san as d', 'd.ma_don_dat', '=', 'tt.ma_don_dat')
            ->where('tt.trang_thai', 'DA_THANH_TOAN')
            ->whereIn('d.trang_thai', self::TRANG_THAI_KHONG_TINH);
        $this->locTheoCoSo($daThu, $maCoSo);

        $daHoan = DB::table('hoan_tien as tt')
            ->join('don_dat_san as d', 'd.ma_don_dat', '=', 'tt.ma_don_dat');
        $this->locTheoCoSo($daHoan, $maCoSo);

        return round(max((float) $daThu->sum('tt.so_tien') - (float) $daHoan->sum('tt.so_tien'), 0), 2);
    }

    private function locTheoCoSo(Builder $query, ?int $maCoSo): void
    {
        if ($maCoSo === null) {
            return;
        }

        $query->whereExists(function ($q) use ($maCoSo) {
            $q->select(DB::raw(1))
                ->from('chi_tiet_dat_san as ct')
                ->join('san as s', 's.ma_san', '=', 'ct.ma_san')
                ->whereColumn('ct.ma_don_dat', 'tt.ma_don_dat')
                ->where('s.ma_co_so', $maCoSo);
        });
    }
}
