<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bảng san - từng sân cầu lông thuộc một cơ sở.
 */
class San extends Model
{
    protected $table = 'san';
    protected $primaryKey = 'ma_san';
    public $incrementing = true;
    protected $keyType = 'int';

    public $timestamps = true;
    const CREATED_AT = 'ngay_tao';
    const UPDATED_AT = 'ngay_cap_nhat';

    protected $fillable = [
        'ma_co_so',
        'ma_san_code',
        'ten_san',
        'so_san',
        'loai_mat_san',
        'loai_san',
        'trang_thai',
        'mo_ta',
    ];

    protected function casts(): array
    {
        return [
            'so_san' => 'integer',
            'ngay_tao' => 'datetime',
            'ngay_cap_nhat' => 'datetime',
        ];
    }

    public function coSo(): BelongsTo
    {
        return $this->belongsTo(CoSoSan::class, 'ma_co_so', 'ma_co_so');
    }

    public function bangGiaSans(): HasMany
    {
        return $this->hasMany(BangGiaSan::class, 'ma_san', 'ma_san');
    }

    public function lichSanNgays(): HasMany
    {
        return $this->hasMany(LichSanNgay::class, 'ma_san', 'ma_san');
    }

    public function lichKhoaSans(): HasMany
    {
        return $this->hasMany(LichKhoaSan::class, 'ma_san', 'ma_san');
    }

    public function lichDatCoDinhs(): HasMany
    {
        return $this->hasMany(LichDatCoDinh::class, 'ma_san', 'ma_san');
    }

    public function chiTietDatSans(): HasMany
    {
        return $this->hasMany(ChiTietDatSan::class, 'ma_san', 'ma_san');
    }
}
