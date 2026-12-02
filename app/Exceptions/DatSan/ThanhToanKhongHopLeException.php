<?php

namespace App\Exceptions\DatSan;

/**
 * Không thể ghi nhận thanh toán cho đơn này (đơn đã hết hạn, đã hủy, hoặc số tiền không hợp lệ).
 */
class ThanhToanKhongHopLeException extends DatSanException {}
