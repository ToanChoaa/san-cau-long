<?php

namespace App\Exceptions\DatSan;

/**
 * Không thể hoàn tiền cho đơn này (đơn chưa hủy / hết hạn, không còn tiền phải hoàn, hoặc số tiền sai).
 */
class HoanTienKhongHopLeException extends DatSanException {}
