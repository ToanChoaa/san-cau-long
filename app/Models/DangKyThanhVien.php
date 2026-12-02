<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bảng dang_ky_thanh_vien. muc_phi_da_chot là snapshot phí tại lúc mua.
 */
class DangKyThanhVien extends Model
{
    protected $table = 'dang_ky_thanh_vien';

    protected $primaryKey = 'ma_dang_ky';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = 'ngay_cap_nhat';

    public function getRouteKeyName(): string
    {
        return 'ma_dang_ky';
    }

    /** Số tháng của đăng ký, suy từ tu_ngay / den_ngay (den_ngay = tu_ngay + N tháng - 1 ngày). */
    public function soThang(): int
    {
        return max(1, (int) round($this->tu_ngay->diffInMonths($this->den_ngay->copy()->addDay())));
    }

    protected $fillable = [
        'ma_khach_hang',
        'ma_goi',
        'tu_ngay',
        'den_ngay',
        'muc_phi_da_chot',
        'trang_thai',
    ];

    protected function casts(): array
    {
        return [
            'tu_ngay' => 'date',
            'den_ngay' => 'date',
            'muc_phi_da_chot' => 'decimal:2',
            'ngay_tao' => 'datetime',
            'ngay_cap_nhat' => 'datetime',
        ];
    }

    public function khachHang(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_khach_hang', 'ma_nguoi_dung');
    }

    public function goiThanhVien(): BelongsTo
    {
        return $this->belongsTo(GoiThanhVien::class, 'ma_goi', 'ma_goi');
    }

    public function lichDatCoDinhs(): HasMany
    {
        return $this->hasMany(LichDatCoDinh::class, 'ma_dang_ky_thanh_vien', 'ma_dang_ky');
    }

    public function thanhToans(): HasMany
    {
        return $this->hasMany(ThanhToan::class, 'ma_dang_ky_thanh_vien', 'ma_dang_ky');
    }
}
