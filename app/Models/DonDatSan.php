<?php

namespace App\Models;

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

    public function thanhToans(): HasMany
    {
        return $this->hasMany(ThanhToan::class, 'ma_don_dat', 'ma_don_dat');
    }
}
