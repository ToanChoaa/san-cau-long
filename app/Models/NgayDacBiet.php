<?php

namespace App\Models;

use App\Models\Concerns\CoPhamViCoSo;
use Illuminate\Database\Eloquent\Model;

/**
 * Bảng ngay_dac_biet - khóa chính tự tăng ma_ngay_dac_biet.
 * ma_co_so NULL = ngày chung cho mọi cơ sở (chỉ ADMIN sửa); có giá trị = riêng cơ sở đó.
 * Dùng để xác định ngày áp dụng bảng giá NGAY_LE.
 * Cơ sở có dòng riêng cho cùng 1 ngày thì dòng riêng được ưu tiên hơn dòng chung.
 */
class NgayDacBiet extends Model
{
    use CoPhamViCoSo;

    public const LOAI_NGAY_LE = 'NGAY_LE';

    public const LOAI_NGAY_DAC_BIET = 'NGAY_DAC_BIET';

    protected $table = 'ngay_dac_biet';

    protected $primaryKey = 'ma_ngay_dac_biet';

    public $incrementing = true;

    protected $keyType = 'int';

    // Bảng chỉ có ngay_tao do MySQL tự điền DEFAULT CURRENT_TIMESTAMP, không dùng timestamps của Eloquent
    public $timestamps = false;

    public function getRouteKeyName(): string
    {
        return 'ma_ngay_dac_biet';
    }

    protected $fillable = [
        'ma_co_so',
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

    /**
     * Ngày này đã được khai báo trong cùng phạm vi chưa?
     * - Chỉ so cùng phạm vi: ngày chung với ngày chung, ngày của cơ sở X với ngày của cơ sở X.
     * - Cho phép cơ sở khai báo dòng riêng trùng ngày với dòng chung (để ghi đè).
     * $khoa = true: khóa các dòng trùng (dùng trong transaction chống tạo trùng cùng lúc).
     */
    public static function biTrung(string $ngay, ?int $maCoSo, ?int $boQuaMa = null, bool $khoa = false): bool
    {
        $query = static::query()->where('ngay', $ngay);

        $maCoSo === null ? $query->whereNull('ma_co_so') : $query->where('ma_co_so', $maCoSo);

        if ($boQuaMa !== null) {
            $query->where('ma_ngay_dac_biet', '<>', $boQuaMa);
        }

        if ($khoa) {
            $query->lockForUpdate();
        }

        return $query->exists();
    }
}
