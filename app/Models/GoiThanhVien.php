<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bảng goi_thanh_vien.
 */
class GoiThanhVien extends Model
{
    protected $table = 'goi_thanh_vien';
    protected $primaryKey = 'ma_goi';
    public $incrementing = true;
    protected $keyType = 'int';

    public $timestamps = true;
    const CREATED_AT = 'ngay_tao';
    const UPDATED_AT = null;

    protected $fillable = [
        'ma_code',
        'ten_goi',
        'phi_hang_thang',
        'so_ngay_dat_truoc_toi_thieu',
        'cho_phep_dat_co_dinh',
        'mo_ta',
        'dang_hoat_dong',
    ];

    protected function casts(): array
    {
        return [
            'phi_hang_thang' => 'decimal:2',
            'so_ngay_dat_truoc_toi_thieu' => 'integer',
            'cho_phep_dat_co_dinh' => 'boolean',
            'dang_hoat_dong' => 'boolean',
            'ngay_tao' => 'datetime',
        ];
    }

    public function dangKyThanhViens(): HasMany
    {
        return $this->hasMany(DangKyThanhVien::class, 'ma_goi', 'ma_goi');
    }
}
