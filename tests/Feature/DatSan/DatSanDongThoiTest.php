<?php

namespace Tests\Feature\DatSan;

use App\Models\CoSoSan;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\VaiTro;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Chống double-booking khi NHIỀU người đặt cùng lúc.
 *
 * Mỗi lượt đặt chạy trong một tiến trình PHP riêng (kết nối MySQL riêng, transaction riêng),
 * tất cả cùng xuất phát ở một thời điểm hẹn. Vì vậy test KHÔNG dùng DatabaseTransactions
 * (tiến trình con phải thấy dữ liệu đã commit) mà tự dọn dữ liệu trong tearDown.
 */
class DatSanDongThoiTest extends TestCase
{
    use TaoDuLieuTest;

    private CoSoSan $coSo;

    private San $san1;

    private San $san2;

    /** @var array<int, NguoiDung> */
    private array $khachs = [];

    private NguoiDung $chuSan;

    private string $ngay;

    protected function setUp(): void
    {
        parent::setUp();

        $this->chuSan = $this->taoNguoiDung(VaiTro::OWNER);
        $this->coSo = $this->taoCoSo($this->chuSan);
        $this->san1 = $this->taoSan($this->coSo);
        $this->san2 = $this->taoSan($this->coSo);
        $this->taoBangGiaDayDu($this->san1);
        $this->taoBangGiaDayDu($this->san2);

        for ($i = 0; $i < 5; $i++) {
            $this->khachs[] = $this->taoNguoiDung(VaiTro::CUSTOMER);
        }

        $this->ngay = now()->addDays(2)->next(Carbon::WEDNESDAY)->toDateString();
    }

    protected function tearDown(): void
    {
        $maSans = [$this->san1->ma_san, $this->san2->ma_san];
        $maNguoiDungs = array_merge(array_map(fn ($k) => $k->ma_nguoi_dung, $this->khachs), [$this->chuSan->ma_nguoi_dung]);

        DB::table('don_dat_san')->whereIn('ma_khach_hang', $maNguoiDungs)->delete(); // xóa lây chi tiết + chi tiết giá
        DB::table('lich_san_ngay')->whereIn('ma_san', $maSans)->delete();
        DB::table('bang_gia_san')->whereIn('ma_san', $maSans)->delete();
        DB::table('san')->whereIn('ma_san', $maSans)->delete();
        DB::table('co_so_san')->where('ma_co_so', $this->coSo->ma_co_so)->delete();
        DB::table('nguoi_dung')->whereIn('ma_nguoi_dung', $maNguoiDungs)->delete();

        parent::tearDown();
    }

    /**
     * Chạy nhiều lượt đặt song song, mỗi lượt 1 tiến trình. Trả về kết quả JSON của từng tiến trình.
     *
     * @param  array<int, array{khach: NguoiDung, khung_gio: array<int, array{ma_san: int, ngay: string, bat_dau: string, ket_thuc: string}>}>  $luots
     * @return array<int, array{ok: bool, loai?: string, thong_bao?: string, ma_don_dat?: int}>
     */
    private function chaySongSong(array $luots): array
    {
        $batDauLuc = microtime(true) + 3.0; // đủ thời gian để mọi tiến trình khởi động xong
        $env = array_merge(getenv(), [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_DATABASE' => config('database.connections.mysql.database'),
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
        ]);

        $tienTrinhs = [];
        foreach ($luots as $luot) {
            $thamSo = base64_encode(json_encode([
                'ma_khach_hang' => $luot['khach']->ma_nguoi_dung,
                'khung_gio' => $luot['khung_gio'],
                'bat_dau_luc' => $batDauLuc,
            ]));

            $pipes = [];
            $tienTrinh = proc_open(
                [PHP_BINARY, base_path('tests/Support/dat_san_tien_trinh.php'), $thamSo],
                [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes,
                base_path(),
                $env,
            );
            $this->assertIsResource($tienTrinh, 'Không khởi động được tiến trình con.');
            $tienTrinhs[] = [$tienTrinh, $pipes];
        }

        $ketQua = [];
        foreach ($tienTrinhs as [$tienTrinh, $pipes]) {
            $out = stream_get_contents($pipes[1]);
            $err = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($tienTrinh);

            $json = json_decode(trim($out), true);
            $this->assertIsArray($json, "Tiến trình con lỗi. stdout: {$out} | stderr: {$err}");
            $ketQua[] = $json;
        }

        return $ketQua;
    }

    private function khung(San $san, string $batDau, string $ketThuc): array
    {
        return ['ma_san' => $san->ma_san, 'ngay' => $this->ngay, 'bat_dau' => $batDau, 'ket_thuc' => $ketThuc];
    }

    public function test_nam_nguoi_cung_dat_mot_khung_gio_chi_mot_nguoi_thanh_cong(): void
    {
        $luots = array_map(
            fn (NguoiDung $khach) => ['khach' => $khach, 'khung_gio' => [$this->khung($this->san1, '18:00', '19:00')]],
            $this->khachs,
        );

        $ketQua = $this->chaySongSong($luots);

        $thanhCong = array_values(array_filter($ketQua, fn ($k) => $k['ok']));
        $thatBai = array_values(array_filter($ketQua, fn ($k) => ! $k['ok']));

        $this->assertCount(1, $thanhCong, 'Chỉ đúng 1 người được giữ chỗ. Kết quả: '.json_encode($ketQua, JSON_UNESCAPED_UNICODE));
        foreach ($thatBai as $k) {
            $this->assertSame('SanDaBiDatException', $k['loai'], json_encode($k, JSON_UNESCAPED_UNICODE));
        }

        $this->assertSame(1, DB::table('chi_tiet_dat_san')->where('ma_san', $this->san1->ma_san)->whereDate('ngay_choi', $this->ngay)->count());
    }

    public function test_cac_khung_chong_mot_phan_dat_cung_luc_khong_bao_gio_trung_gio(): void
    {
        // Các khung chồng nhau theo nhiều kiểu; vài cặp chỉ liền kề (vd 16:30-17:30 và 17:30-18:00)
        // nên có thể nhiều hơn 1 lượt thành công. Điều bắt buộc: các lượt thành công không chồng giờ.
        $gioDat = [['17:00', '18:00'], ['17:30', '18:30'], ['16:30', '17:30'], ['17:00', '19:00'], ['17:30', '18:00']];

        $luots = [];
        foreach ($this->khachs as $i => $khach) {
            $luots[] = ['khach' => $khach, 'khung_gio' => [$this->khung($this->san1, ...$gioDat[$i])]];
        }

        $ketQua = $this->chaySongSong($luots);
        $soThanhCong = count(array_filter($ketQua, fn ($k) => $k['ok']));

        $this->assertGreaterThanOrEqual(1, $soThanhCong);
        foreach (array_filter($ketQua, fn ($k) => ! $k['ok']) as $k) {
            $this->assertSame('SanDaBiDatException', $k['loai'], json_encode($k, JSON_UNESCAPED_UNICODE));
        }

        $daDat = DB::table('chi_tiet_dat_san')->where('ma_san', $this->san1->ma_san)->orderBy('gio_bat_dau')->get(['gio_bat_dau', 'gio_ket_thuc']);
        $this->assertCount($soThanhCong, $daDat);
        for ($i = 1; $i < $daDat->count(); $i++) {
            $this->assertLessThanOrEqual($daDat[$i]->gio_bat_dau, $daDat[$i - 1]->gio_ket_thuc, 'Hai lượt đặt bị chồng giờ: '.json_encode($daDat));
        }
    }

    public function test_don_nhieu_san_dat_cheo_nhau_khong_bi_deadlock(): void
    {
        // Mỗi lượt đặt cả 2 sân nhưng liệt kê theo thứ tự ngược nhau, khác giờ nên không ai trùng ai.
        // Nếu không khóa theo thứ tự cố định (ma_san, ngay) thì dễ deadlock.
        $luots = [];
        foreach (array_slice($this->khachs, 0, 4) as $i => $khach) {
            $batDau = sprintf('%02d:00', 6 + $i);
            $ketThuc = sprintf('%02d:00', 7 + $i);
            $khungs = [$this->khung($this->san1, $batDau, $ketThuc), $this->khung($this->san2, $batDau, $ketThuc)];
            $luots[] = ['khach' => $khach, 'khung_gio' => $i % 2 === 0 ? $khungs : array_reverse($khungs)];
        }

        $ketQua = $this->chaySongSong($luots);

        foreach ($ketQua as $k) {
            $this->assertTrue($k['ok'], 'Mọi lượt phải thành công: '.json_encode($k, JSON_UNESCAPED_UNICODE));
        }
        $this->assertSame(8, DB::table('chi_tiet_dat_san')->whereIn('ma_san', [$this->san1->ma_san, $this->san2->ma_san])->count());
    }
}
