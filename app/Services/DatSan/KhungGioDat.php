<?php

namespace App\Services\DatSan;

/**
 * Một khoảng giờ khách muốn đặt trên một sân, trong một ngày.
 * Giờ dạng "HH:MM" hoặc "HH:MM:SS", phải tròn 00 hoặc 30 phút.
 */
final class KhungGioDat
{
    public function __construct(
        public readonly int $maSan,
        public readonly string $ngay,
        public readonly string $gioBatDau,
        public readonly string $gioKetThuc,
    ) {}
}
