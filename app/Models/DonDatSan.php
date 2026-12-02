<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bảng don_dat_san - một đơn có thể gồm nhiều chi tiết (nhiều sân / khung giờ).
 * Huỷ đơn phải gọi sp_huy_don_dat_san, không tự cập nhật trạng thái bằng PHP.
 */
class DonDatSan extends Model
{
    protected $table = 'don_dat_san';

    protected $primaryKey = 'ma_don_dat';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = 'ngay_cap_nhat';

    protected $fillable = [
        'ma_don_code',
        'ma_khach_hang',
        'ma_nhan_vien_tao',
        'ma_khuyen_mai',
        'ma_lich_co_dinh',
        'ky_lich_co_dinh',
        'loai_khach_ap_dung',
        'tien_san',
        'tien_giam',
        'tong_thanh_toan',
        'trang_thai',
        'thoi_gian_het_han_giu_cho',
        'ghi_chu',
        'ly_do_huy',
    ];

    protected function casts(): array
    {
        return [
            'tien_san' => 'decimal:2',
            'tien_giam' => 'decimal:2',
            'tong_thanh_toan' => 'decimal:2',
            'thoi_gian_het_han_giu_cho' => 'datetime',
            'ky_lich_co_dinh' => 'date',
            'ngay_tao' => 'datetime',
            'ngay_cap_nhat' => 'datetime',
        ];
    }

    public function khachHang(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_khach_hang', 'ma_nguoi_dung');
    }

    public function nhanVienTao(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nhan_vien_tao', 'ma_nguoi_dung');
    }

    public function khuyenMai(): BelongsTo
    {
        return $this->belongsTo(KhuyenMai::class, 'ma_khuyen_mai', 'ma_khuyen_mai');
    }

    public function chiTietDatSans(): HasMany
    {
        return $this->hasMany(ChiTietDatSan::class, 'ma_don_dat', 'ma_don_dat');
    }

    /** Lịch cố định sinh ra đơn này (NULL = đơn thường). */
    public function lichCoDinh(): BelongsTo
    {
        return $this->belongsTo(LichDatCoDinh::class, 'ma_lich_co_dinh', 'ma_lich_co_dinh');
    }

    public function thanhToans(): HasMany
    {
        return $this->hasMany(ThanhToan::class, 'ma_don_dat', 'ma_don_dat');
    }

    public function getRouteKeyName(): string
    {
        return 'ma_don_dat';
    }

    /**
     * Tổng tiền ĐÃ THỰC NHẬN cho đơn (cọc + các lần trả sau), chỉ tính thanh toán DA_THANH_TOAN.
     * Không trừ tiền đã hoàn (xem soTienDaHoan / soTienPhaiHoan).
     */
    public function soTienDaTra(): float
    {
        return round((float) $this->thanhToans()->where('trang_thai', 'DA_THANH_TOAN')->sum('so_tien'), 2);
    }

    /** Số tiền còn phải thu (không âm). */
    public function soTienConLai(): float
    {
        return round(max((float) $this->tong_thanh_toan - $this->soTienDaTra(), 0), 2);
    }

    public function hoanTiens(): HasMany
    {
        return $this->hasMany(HoanTien::class, 'ma_don_dat', 'ma_don_dat');
    }

    /** Đơn đã hủy / hết hạn: mọi tiền khách đã trả phải được hoàn lại. */
    public function laDonPhaiHoanTien(): bool
    {
        return in_array($this->trang_thai, ['DA_HUY', 'HET_HAN'], true);
    }

    public function soTienDaHoan(): float
    {
        return round((float) $this->hoanTiens()->sum('so_tien'), 2);
    }

    /** Số tiền sân còn nợ khách (chỉ có ở đơn đã hủy / hết hạn). */
    public function soTienPhaiHoan(): float
    {
        if (! $this->laDonPhaiHoanTien()) {
            return 0.0;
        }

        return round(max($this->soTienDaTra() - $this->soTienDaHoan(), 0), 2);
    }

    /** Cơ sở của đơn (một đơn chỉ gồm sân của 1 cơ sở - DatSanService đảm bảo). */
    public function coSo(): ?CoSoSan
    {
        return $this->chiTietDatSans()->with('san.coSo')->first()?->san?->coSo;
    }

    /** Thời điểm bắt đầu chơi sớm nhất trong đơn. */
    public function gioBatDauSomNhat(): ?Carbon
    {
        $chiTiet = $this->chiTietDatSans()->orderBy('ngay_choi')->orderBy('gio_bat_dau')->first();

        return $chiTiet ? Carbon::parse($chiTiet->ngay_choi->toDateString().' '.$chiTiet->gio_bat_dau) : null;
    }

    /** Đơn GIU_CHO đã quá hạn giữ chỗ (kể cả khi cron chưa kịp chuyển sang HET_HAN). */
    public function daQuaHanGiuCho(): bool
    {
        return $this->trang_thai === 'GIU_CHO'
            && $this->thoi_gian_het_han_giu_cho !== null
            && $this->thoi_gian_het_han_giu_cho->lte(now());
    }
}
