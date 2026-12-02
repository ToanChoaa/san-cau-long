<?php

/**
 * Tiến trình con cho DatSanDongThoiTest: mỗi tiến trình có kết nối MySQL RIÊNG,
 * đợi tới đúng thời điểm hẹn rồi gọi DatSanService - mô phỏng nhiều khách bấm
 * "Đặt sân" cùng lúc. In kết quả ra stdout dạng JSON.
 *
 * Tham số: base64(json) gồm ma_khach_hang, khung_gio[], bat_dau_luc (microtime).
 * Biến môi trường (DB_DATABASE...) do test truyền vào để dùng DB test.
 */

use App\Exceptions\DatSan\DatSanException;
use App\Models\NguoiDung;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\KhungGioDat;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$thamSo = json_decode(base64_decode($argv[1]), true);

$khach = NguoiDung::findOrFail($thamSo['ma_khach_hang']);
$khungGios = array_map(
    fn (array $k) => new KhungGioDat($k['ma_san'], $k['ngay'], $k['bat_dau'], $k['ket_thuc']),
    $thamSo['khung_gio'],
);
$service = $app->make(DatSanService::class);

// Mở sẵn kết nối DB trước khi tới giờ hẹn để các tiến trình xuất phát sát nhau.
$app['db']->connection()->getPdo();

while (microtime(true) < $thamSo['bat_dau_luc']) {
    usleep(200);
}

try {
    $don = $service->taoDonGiuCho($khach, $khungGios);
    echo json_encode(['ok' => true, 'ma_don_dat' => $don->ma_don_dat]);
} catch (DatSanException $e) {
    echo json_encode(['ok' => false, 'loai' => class_basename($e), 'thong_bao' => $e->getMessage()]);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'loai' => get_class($e), 'thong_bao' => $e->getMessage()]);
}
