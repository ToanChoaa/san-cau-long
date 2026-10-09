<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bảng khuyen_mai.
 */
class KhuyenMai extends Model
{
    protected $table = 'khuyen_mai';
    protected $primaryKey = 'ma_khuyen_mai';
    public $incrementing = true;
    protected $keyType = 'int';

    // Bảng không có cột ngay_tao / ngay_cap_nhat.
    public $timestamps = false;
    const CREATED_AT = null;
    const UPDATED_AT = null;

    protected $fillable = [
        'ma_code',
        'ten_khuyen_mai',
        'loai_giam',
        'gia_tri_giam',
        'giam_toi_da',
        'don_hang_toi_thieu',
        'ap_dung_cho',
        'tu_luc',
        'den_luc',
        'so_luong_toi_da',
        'so_luong_da_dung',
        'dang_hoat_dong',
    ];

    protected function casts(): array
    {
        return [
            'gia_tri_giam' => 'decimal:2',
            'giam_toi_da' => 'decimal:2',
            'don_hang_toi_thieu' => 'decimal:2',
            'tu_luc' => 'datetime',
            'den_luc' => 'datetime',
            'so_luong_toi_da' => 'integer',
            'so_luong_da_dung' => 'integer',
            'dang_hoat_dong' => 'boolean',
        ];
    }

    public function donDatSans(): HasMany
    {
        return $this->hasMany(DonDatSan::class, 'ma_khuyen_mai', 'ma_khuyen_mai');
    }
}
