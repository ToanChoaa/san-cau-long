<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Bảng ngay_dac_biet - khóa chính là cột ngay (DATE), không tự tăng.
 * Dùng để xác định ngày áp dụng bảng giá NGAY_LE.
 */
class NgayDacBiet extends Model
{
    public const LOAI_NGAY_LE = 'NGAY_LE';
    public const LOAI_NGAY_DAC_BIET = 'NGAY_DAC_BIET';

    protected $table = 'ngay_dac_biet';
    protected $primaryKey = 'ngay';
    public $incrementing = false;
    protected $keyType = 'string';

    // Bảng chỉ có ngay_tao do MySQL tự điền DEFAULT CURRENT_TIMESTAMP, không dùng timestamps của Eloquent
    public $timestamps = false;

    /**
     * Tên cột dùng làm khóa binding trên route.
     */
    public function getRouteKeyName(): string
    {
        return 'ngay';
    }

    /**
     * Giá trị dùng để tạo URL trên route binding.
     * Trả về định dạng chuỗi Y-m-d thô từ CSDL.
     */
    public function getRouteKey(): mixed
    {
        return $this->getRawOriginal('ngay');
    }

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
