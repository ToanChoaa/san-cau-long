<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bảng ho_so_chu_san - quan hệ 1-1 với nguoi_dung (khóa chính cũng là khóa ngoại).
 */
class HoSoChuSan extends Model
{
    protected $table = 'ho_so_chu_san';
    protected $primaryKey = 'ma_nguoi_dung';
    public $incrementing = false;
    protected $keyType = 'int';

    // Bảng không có cột thời gian.
    public $timestamps = false;
    const CREATED_AT = null;
    const UPDATED_AT = null;

    protected $fillable = [
        'ma_nguoi_dung',
        'so_cccd',
        'ma_so_thue',
        'ten_tai_khoan_ngan_hang',
        'so_tai_khoan_ngan_hang',
        'ten_ngan_hang',
        'ghi_chu',
    ];

    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nguoi_dung', 'ma_nguoi_dung');
    }
}
