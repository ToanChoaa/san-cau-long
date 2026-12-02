<?php

namespace App\Exceptions\DatSan;

use RuntimeException;

/**
 * Lỗi nghiệp vụ khi đặt sân. Thông báo (getMessage) là tiếng Việt,
 * controller có thể hiển thị thẳng cho người dùng.
 */
class DatSanException extends RuntimeException {}
