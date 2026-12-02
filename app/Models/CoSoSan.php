<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bảng co_so_san - một cơ sở có nhiều sân.
 * gio_mo_cua / gio_dong_cua là kiểu TIME => giữ dạng chuỗi 'HH:MM:SS'.
 */
class CoSoSan extends Model
{
    protected $table = 'co_so_san';

    protected $primaryKey = 'ma_co_so';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = 'ngay_cap_nhat';

    public function getRouteKeyName(): string
    {
        return 'ma_co_so';
    }

    protected $fillable = [
        'ma_chu_san',
        'ma_co_so_code',
        'ten_co_so',
        'dia_chi',
        'phuong_xa',
        'tinh_thanh',
        'so_dien_thoai',
        'gio_mo_cua',
        'gio_dong_cua',
        'mo_ta',
        'dang_hoat_dong',
    ];

    protected function casts(): array
    {
        return [
            'dang_hoat_dong' => 'boolean',
            'ngay_tao' => 'datetime',
            'ngay_cap_nhat' => 'datetime',
        ];
    }

    public function chuSan(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_chu_san', 'ma_nguoi_dung');
    }

    /** Khuyến mãi riêng của cơ sở này (không gồm khuyến mãi toàn hệ thống). */
    public function khuyenMai(): HasMany
    {
        return $this->hasMany(KhuyenMai::class, 'ma_co_so', 'ma_co_so');
    }

    /** Ngày đặc biệt riêng của cơ sở này (không gồm ngày chung). */
    public function ngayDacBiet(): HasMany
    {
        return $this->hasMany(NgayDacBiet::class, 'ma_co_so', 'ma_co_so');
    }

    /** Các gói thành viên của cơ sở này. */
    public function goiThanhViens(): HasMany
    {
        return $this->hasMany(GoiThanhVien::class, 'ma_co_so', 'ma_co_so');
    }

    /** Nhân viên (STAFF) được gắn vào cơ sở này. */
    public function nhanVien(): HasMany
    {
        return $this->hasMany(NguoiDung::class, 'ma_co_so', 'ma_co_so');
    }

    public function sans(): HasMany
    {
        return $this->hasMany(San::class, 'ma_co_so', 'ma_co_so');
    }
}
