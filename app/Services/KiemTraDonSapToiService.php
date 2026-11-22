<?php

namespace App\Services;

use App\Models\ChiTietDatSan;
use App\Models\CoSoSan;
use App\Models\San;
use Illuminate\Support\Collection;

/**
 * Tìm các lượt đặt sắp tới còn hiệu lực của một sân / một cơ sở.
 *
 * Dùng để CHẶN việc tắt sân (TAM_KHOA, NGUNG_HOAT_DONG) hoặc tắt cơ sở
 * khi vẫn còn khách đã đặt. Chỉ ĐỌC dữ liệu, không sửa gì.
 */
class KiemTraDonSapToiService
{
    /** Các trạng thái chi tiết đặt sân đang "chiếm" sân. */
    public const TRANG_THAI_CON_HIEU_LUC = [
        'GIU_CHO',
        'DA_DAT',
        'DA_NHAN_SAN',
    ];

    /** Số dòng tối đa hiện trong thông báo (tránh thông báo quá dài). */
    private const SO_DONG_TOI_DA = 5;

    /** @return Collection<int, ChiTietDatSan> */
    public function layTheoSan(San $san): Collection
    {
        return $this->truyVan()->where('ma_san', $san->ma_san)->get();
    }

    /** @return Collection<int, ChiTietDatSan> */
    public function layTheoCoSo(CoSoSan $coSo): Collection
    {
        return $this->truyVan()
            ->whereIn('ma_san', $coSo->sans()->select('ma_san'))
            ->get();
    }

    /**
     * Tạo câu thông báo tiếng Việt liệt kê các đơn bị ảnh hưởng.
     * Trả về null nếu không có đơn nào (tức là được phép đổi).
     */
    public function thongBaoChan(Collection $chiTiets, string $hanhDong): ?string
    {
        if ($chiTiets->isEmpty()) {
            return null;
        }

        $dong = $chiTiets->take(self::SO_DONG_TOI_DA)->map(function (ChiTietDatSan $ct) {
            return sprintf(
                '%s (%s, %s %s–%s)',
                $ct->donDatSan->ma_don_code,
                $ct->san->ten_san,
                $ct->ngay_choi->format('d/m/Y'),
                substr($ct->gio_bat_dau, 0, 5),
                substr($ct->gio_ket_thuc, 0, 5),
            );
        })->implode('; ');

        $conLai = $chiTiets->count() - self::SO_DONG_TOI_DA;
        $them = $conLai > 0 ? " và {$conLai} lượt đặt khác" : '';

        return "Không thể {$hanhDong} vì còn {$chiTiets->count()} lượt đặt sắp tới: {$dong}{$them}. "
            .'Hãy hủy hoặc chuyển các đơn này trước.';
    }

    private function truyVan()
    {
        return ChiTietDatSan::query()
            ->with(['donDatSan:ma_don_dat,ma_don_code', 'san:ma_san,ten_san'])
            ->whereDate('ngay_choi', '>=', now()->toDateString())
            ->whereIn('trang_thai', self::TRANG_THAI_CON_HIEU_LUC)
            ->orderBy('ngay_choi')
            ->orderBy('gio_bat_dau');
    }
}
