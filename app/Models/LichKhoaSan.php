<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bảng lich_khoa_san - khóa sân khi bảo trì / sự kiện.
 * gio_bat_dau và gio_ket_thuc cùng NULL => khóa cả ngày.
 */
class LichKhoaSan extends Model
{
    protected $table = 'lich_khoa_san';
    protected $primaryKey = 'ma_lich_khoa';
    public $incrementing = true;
    protected $keyType = 'int';

    public $timestamps = true;
    const CREATED_AT = 'ngay_tao';
    const UPDATED_AT = null;

    protected $fillable = [
        'ma_san',
        'ngay',
        'gio_bat_dau',
        'gio_ket_thuc',
        'ly_do',
    ];

    protected function casts(): array
    {
        return [
            'ngay' => 'date',
            'ngay_tao' => 'datetime',
        ];
    }

    public function khoaCaNgay(): bool
    {
        return $this->gio_bat_dau === null && $this->gio_ket_thuc === null;
    }

    public function san(): BelongsTo
    {
        return $this->belongsTo(San::class, 'ma_san', 'ma_san');
    }
}
