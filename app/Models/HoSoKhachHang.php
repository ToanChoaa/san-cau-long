<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bảng ho_so_khach_hang - quan hệ 1-1 với nguoi_dung.
 */
class HoSoKhachHang extends Model
{
    protected $table = 'ho_so_khach_hang';
    protected $primaryKey = 'ma_nguoi_dung';
    public $incrementing = false;
    protected $keyType = 'int';

    public $timestamps = true;
    const CREATED_AT = 'ngay_tao';
    const UPDATED_AT = null;

    protected $fillable = [
        'ma_nguoi_dung',
        'ngay_sinh',
        'gioi_tinh',
        'ghi_chu',
    ];

    protected function casts(): array
    {
        return [
            'ngay_sinh' => 'date',
            'ngay_tao' => 'datetime',
        ];
    }

    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nguoi_dung', 'ma_nguoi_dung');
    }
}
