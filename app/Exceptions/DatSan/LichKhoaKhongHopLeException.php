<?php

namespace App\Exceptions\DatSan;

/**
 * Không thể tạo lịch khóa sân (trùng lịch khóa khác, có khách đã đặt, giờ hoặc ngày sai).
 */
class LichKhoaKhongHopLeException extends DatSanException {}
