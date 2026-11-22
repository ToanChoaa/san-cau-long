<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Chốt an toàn: test chỉ được chạy trên DB có đuôi _test, tránh đụng DB dev.
        $tenDb = (string) config('database.connections.'.config('database.default').'.database');
        if (! str_ends_with($tenDb, '_test')) {
            throw new RuntimeException("Từ chối chạy test trên DB '{$tenDb}'. Hãy dùng DB quan_ly_san_cau_long_test (xem phpunit.xml).");
        }

        // Test không phụ thuộc việc đã chạy `npm run build` hay chưa.
        $this->withoutVite();
    }
}
