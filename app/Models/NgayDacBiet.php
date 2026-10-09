<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Bảng ngay_dac_biet - khóa chính là cột ngay (DATE), không tự tăng.
 * Dùng để xác định ngày áp dụng bảng giá NGAY_LE.
 */
class NgayDacBiet extends Model
{
    protected $table = 'ngay_dac_biet';
    protected $primaryKey = 'ngay';
    public $incrementing = false;
    protected $keyType = 'string';

    public $timestamps = true;
    const CREATED_AT = 'ngay_tao';
    const UPDATED_AT = null;

    protected $fillable = [
        'ngay',
        'ten_ngay',
        'loai_ngay',
        'ap_dung_gia_ngay_le',
        'ghi_chu',
        'dang_hoat_dong',
    ];

    protected function casts(): array
    {
        return [
            'ngay' => 'date:Y-m-d',
            'ap_dung_gia_ngay_le' => 'boolean',
            'dang_hoat_dong' => 'boolean',
            'ngay_tao' => 'datetime',
        ];
    }
}
