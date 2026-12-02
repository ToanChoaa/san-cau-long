<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Doanh thu đặt sân = TIỀN THỰC NHẬN (thanh_toan.trang_thai = DA_THANH_TOAN), theo thời điểm nhận tiền.
 *
 * Không bao giờ tính từ don_dat_san.tong_thanh_toan, vì vậy:
 *   - Đơn giữ chỗ rồi hết hạn (chưa trả đồng nào) => không góp vào doanh thu.
 *   - Đơn đã đặt cọc rồi bị hủy => tiền cọc đã thu VẪN được tính (dòng thanh_toan không bị xóa).
 */
class DoanhThuService
{
    public function tongDaThu(CarbonInterface $tu, CarbonInterface $den, ?int $maCoSo = null): float
    {
        $query = DB::table('thanh_toan as tt')
            ->where('tt.trang_thai', 'DA_THANH_TOAN')
            ->whereNotNull('tt.ma_don_dat')
            ->whereBetween('tt.thoi_gian_thanh_toan', [$tu, $den]);

        if ($maCoSo !== null) {
            $query->whereExists(function ($q) use ($maCoSo) {
                $q->select(DB::raw(1))
                    ->from('chi_tiet_dat_san as ct')
                    ->join('san as s', 's.ma_san', '=', 'ct.ma_san')
                    ->whereColumn('ct.ma_don_dat', 'tt.ma_don_dat')
                    ->where('s.ma_co_so', $maCoSo);
            });
        }

        return round((float) $query->sum('tt.so_tien'), 2);
    }
}
