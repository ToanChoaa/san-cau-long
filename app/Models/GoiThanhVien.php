<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bảng goi_thanh_vien - mỗi cơ sở có gói riêng (đã chốt 2026-12-02).
 * Giá THANH_VIEN chỉ áp ở đúng cơ sở của gói, và chỉ khi đặt trước giờ chơi
 * ít nhất so_gio_dat_truoc_toi_thieu giờ.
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

    /** Mua tối thiểu 1 tháng, tối đa 12 tháng mỗi lần. */
    public const SO_THANG_TOI_THIEU = 1;

    public const SO_THANG_TOI_DA = 12;

    public function getRouteKeyName(): string
    {
        return 'ma_goi';
    }

    protected $fillable = [
        'ma_co_so',
        'ma_code',
        'ten_goi',
        'phi_hang_thang',
        'so_gio_dat_truoc_toi_thieu',
        'cho_phep_dat_co_dinh',
        'mo_ta',
        'dang_hoat_dong',
    ];

    protected function casts(): array
    {
        return [
            'phi_hang_thang' => 'decimal:2',
            'so_gio_dat_truoc_toi_thieu' => 'integer',
            'cho_phep_dat_co_dinh' => 'boolean',
            'dang_hoat_dong' => 'boolean',
            'ngay_tao' => 'datetime',
        ];
    }

    public function coSo(): BelongsTo
    {
        return $this->belongsTo(CoSoSan::class, 'ma_co_so', 'ma_co_so');
    }

    public function dangKyThanhViens(): HasMany
    {
        return $this->hasMany(DangKyThanhVien::class, 'ma_goi', 'ma_goi');
    }
}
