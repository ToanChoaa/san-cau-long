<?php

namespace Tests\Feature\DatSan;

use App\Models\CoSoSan;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\VaiTro;
use App\Services\DatSan\DatSanService;
use App\Services\DatSan\KhungGioDat;
use App\Services\DatSan\LuoiGioService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Các trang: /dat-san (lưới giờ + giữ chỗ), /don-cua-toi (khách), /quan-tri/don-dat-san (nhân viên).
 * Hủy đơn qua HTTP gọi procedure tự COMMIT nên nằm ở HuyDonQuaTrangTest.
 */
class TrangDatSanTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    private NguoiDung $chuSan;

    private NguoiDung $staff;

    private NguoiDung $khach;

    private CoSoSan $coSo;

    private San $san;

    private string $ngay;

    protected function setUp(): void
    {
        parent::setUp();

        $this->chuSan = $this->taoNguoiDung(VaiTro::OWNER);
        $this->coSo = $this->taoCoSo($this->chuSan, ['ten_co_so' => 'Co so luoi gio test']);
        $this->staff = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSo->ma_co_so]);
        $this->khach = $this->taoNguoiDung(VaiTro::CUSTOMER);
        $this->san = $this->taoSan($this->coSo, ['ten_san' => 'San test A']);
        $this->taoBangGiaDayDu($this->san);

        $this->ngay = now()->addDays(2)->next(Carbon::WEDNESDAY)->toDateString();
    }

    private function datQuaService(string $tu, string $den, ?NguoiDung $khach = null): DonDatSan
    {
        return app(DatSanService::class)->taoDonGiuCho($khach ?? $this->khach, [new KhungGioDat($this->san->ma_san, $this->ngay, $tu, $den)]);
    }

    private function o(string $gio): string
    {
        return $this->san->ma_san.'|'.$gio;
    }

    // ----------------------------- LƯỚI GIỜ -----------------------------

    public function test_luoi_gio_danh_dau_dung_trang_thai_tung_o(): void
    {
        $this->datQuaService('08:00', '09:00');                                   // đang giữ chỗ
        $daXacNhan = $this->datQuaService('10:00', '10:30');
        $daXacNhan->update(['trang_thai' => 'DA_XAC_NHAN']);
        $daXacNhan->chiTietDatSans()->update(['trang_thai' => 'DA_DAT']);         // đã đặt
        $quaHan = $this->datQuaService('12:00', '12:30');
        $quaHan->update(['thoi_gian_het_han_giu_cho' => now()->subMinute()]);    // quá hạn => trống
        DB::table('lich_khoa_san')->insert(['ma_san' => $this->san->ma_san, 'ngay' => $this->ngay, 'gio_bat_dau' => '14:00:00', 'gio_ket_thuc' => '15:00:00', 'ly_do' => 'Bảo trì']);

        $luoi = app(LuoiGioService::class)->dungLuoi($this->coSo, $this->ngay);
        $o = collect($luoi['sans'])->firstWhere('san.ma_san', $this->san->ma_san)['trangThai'];

        $this->assertCount(34, $luoi['cacO']); // 05:00 -> 22:00, mỗi ô 30 phút
        $this->assertSame(LuoiGioService::DANG_GIU, $o[8 * 60]);
        $this->assertSame(LuoiGioService::DANG_GIU, $o[8 * 60 + 30]);
        $this->assertSame(LuoiGioService::TRONG, $o[9 * 60]);
        $this->assertSame(LuoiGioService::DA_DAT, $o[10 * 60]);
        $this->assertSame(LuoiGioService::TRONG, $o[12 * 60]);
        $this->assertSame(LuoiGioService::KHOA, $o[14 * 60 + 30]);
        $this->assertSame(LuoiGioService::TRONG, $o[15 * 60]);
    }

    public function test_luoi_hom_nay_danh_dau_o_da_qua(): void
    {
        $this->travelTo(now()->setTime(10, 15));

        $o = collect(app(LuoiGioService::class)->dungLuoi($this->coSo, now()->toDateString())['sans'])
            ->firstWhere('san.ma_san', $this->san->ma_san)['trangThai'];

        $this->assertSame(LuoiGioService::DA_QUA, $o[10 * 60]);
        $this->assertSame(LuoiGioService::TRONG, $o[10 * 60 + 30]);
    }

    public function test_trang_dat_san_ai_cung_xem_duoc_o_da_dat_khong_chon_duoc(): void
    {
        $this->datQuaService('18:00', '19:00');

        $this->get(route('dat-san.index', ['ma_co_so' => $this->coSo->ma_co_so, 'ngay' => $this->ngay]))
            ->assertOk()
            ->assertSee('San test A')
            ->assertSee('Đăng nhập để đặt sân')
            ->assertSee('value="'.$this->o('17:30').'"', false)
            ->assertDontSee('value="'.$this->o('18:00').'"', false);
    }

    // ----------------------------- GIỮ CHỖ QUA FORM -----------------------------

    public function test_khach_chon_cac_o_va_giu_cho(): void
    {
        $res = $this->actingAs($this->khach)->post(route('dat-san.store'), [
            'ma_co_so' => $this->coSo->ma_co_so,
            'ngay' => $this->ngay,
            'o' => [$this->o('16:30'), $this->o('16:00'), $this->o('17:00')],
        ]);

        $don = DonDatSan::where('ma_khach_hang', $this->khach->ma_nguoi_dung)->firstOrFail();
        $res->assertRedirect(route('don-cua-toi.show', $don));

        $this->assertSame('GIU_CHO', $don->trang_thai);
        $this->assertCount(1, $don->chiTietDatSans);
        $this->assertSame('16:00:00', $don->chiTietDatSans->first()->gio_bat_dau);
        $this->assertSame('17:30:00', $don->chiTietDatSans->first()->gio_ket_thuc);
        $this->assertSame('150000.00', $don->tong_thanh_toan);
    }

    public function test_o_da_bi_dat_thi_bao_loi_tieng_viet(): void
    {
        $this->datQuaService('18:00', '19:00', $this->taoNguoiDung(VaiTro::CUSTOMER));

        $this->actingAs($this->khach)
            ->from(route('dat-san.index'))
            ->post(route('dat-san.store'), ['ma_co_so' => $this->coSo->ma_co_so, 'ngay' => $this->ngay, 'o' => [$this->o('18:30')]])
            ->assertRedirect(route('dat-san.index'))
            ->assertSessionHas('loi', fn ($loi) => str_contains($loi, 'đã có người đặt'));
    }

    public function test_chua_dang_nhap_hoac_khong_phai_khach_thi_khong_dat_duoc(): void
    {
        $duLieu = ['ma_co_so' => $this->coSo->ma_co_so, 'ngay' => $this->ngay, 'o' => [$this->o('08:00')]];

        $this->post(route('dat-san.store'), $duLieu)->assertRedirect(route('dang-nhap'));
        $this->actingAs($this->staff)->post(route('dat-san.store'), $duLieu)->assertForbidden();
        $this->assertSame(0, DB::table('chi_tiet_dat_san')->where('ma_san', $this->san->ma_san)->count());
    }

    public function test_o_gui_len_sai_dinh_dang_bi_tu_choi(): void
    {
        $this->actingAs($this->khach)
            ->post(route('dat-san.store'), ['ma_co_so' => $this->coSo->ma_co_so, 'ngay' => $this->ngay, 'o' => [$this->san->ma_san.'|08:15']])
            ->assertSessionHasErrors('o.0');
    }

    // ----------------------------- ĐƠN CỦA TÔI -----------------------------

    public function test_khach_xem_don_cua_minh_co_ma_vietqr(): void
    {
        DB::table('ho_so_chu_san')->insert([
            'ma_nguoi_dung' => $this->chuSan->ma_nguoi_dung,
            'ten_tai_khoan_ngan_hang' => 'NGUYEN VAN CHU',
            'so_tai_khoan_ngan_hang' => '0123456789',
            'ten_ngan_hang' => 'Vietcombank',
        ]);
        $don = $this->datQuaService('16:00', '17:00');

        $this->actingAs($this->khach)->get(route('don-cua-toi.show', $don))
            ->assertOk()
            ->assertSee($don->ma_don_code)
            ->assertSee('img.vietqr.io/image/vietcombank-0123456789', false)
            ->assertSee('THANHTOAN '.$don->ma_don_code)
            ->assertSee('100.000 đ');

        $this->actingAs($this->khach)->get(route('don-cua-toi.index'))->assertOk()->assertSee($don->ma_don_code);
    }

    public function test_khach_khong_xem_duoc_don_nguoi_khac(): void
    {
        $donNguoiKhac = $this->datQuaService('16:00', '17:00', $this->taoNguoiDung(VaiTro::CUSTOMER));

        $this->actingAs($this->khach)->get(route('don-cua-toi.show', $donNguoiKhac))->assertNotFound();
        $this->actingAs($this->khach)->post(route('don-cua-toi.huy', $donNguoiKhac), ['ly_do_huy' => 'x'])->assertNotFound();
        $this->actingAs($this->khach)->get(route('don-cua-toi.index'))->assertDontSee($donNguoiKhac->ma_don_code);
    }

    // ----------------------------- QUẢN TRỊ: ĐƠN ĐẶT SÂN -----------------------------

    public function test_nhan_vien_chi_thay_don_cua_co_so_minh(): void
    {
        $don = $this->datQuaService('16:00', '17:00');
        $staffKhac = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->taoCoSo($this->chuSan)->ma_co_so]);

        $this->actingAs($this->staff)->get(route('quan-tri.don-dat-san.index'))->assertOk()->assertSee($don->ma_don_code);
        $this->actingAs($this->staff)->get(route('quan-tri.don-dat-san.show', $don))->assertOk();

        $this->actingAs($staffKhac)->get(route('quan-tri.don-dat-san.index'))->assertOk()->assertDontSee($don->ma_don_code);
        $this->actingAs($staffKhac)->get(route('quan-tri.don-dat-san.show', $don))->assertForbidden();
        $this->actingAs($this->taoNguoiDung(VaiTro::OWNER))->get(route('quan-tri.don-dat-san.show', $don))->assertForbidden();
        $this->actingAs($this->khach)->get(route('quan-tri.don-dat-san.index'))->assertForbidden();
    }

    public function test_nhan_vien_ghi_nhan_tien_coc_qua_form(): void
    {
        $don = $this->datQuaService('16:00', '17:00');

        $this->actingAs($this->staff)
            ->post(route('quan-tri.don-dat-san.xac-nhan-thanh-toan', $don), ['so_tien' => '50.000', 'phuong_thuc' => 'CHUYEN_KHOAN', 'ma_giao_dich' => 'FT1'])
            ->assertRedirect(route('quan-tri.don-dat-san.show', $don))
            ->assertSessionHas('thanh_cong');

        $this->assertSame('DA_XAC_NHAN', $don->fresh()->trang_thai);
        $this->assertDatabaseHas('thanh_toan', ['ma_don_dat' => $don->ma_don_dat, 'so_tien' => 50000, 'trang_thai' => 'DA_THANH_TOAN']);

        $this->actingAs($this->staff)->get(route('quan-tri.don-dat-san.show', $don))
            ->assertOk()
            ->assertSee('50.000 đ');

        // Cọc dưới 50% qua form bị từ chối
        $don2 = $this->datQuaService('18:00', '19:00');
        $this->actingAs($this->staff)
            ->post(route('quan-tri.don-dat-san.xac-nhan-thanh-toan', $don2), ['so_tien' => '30.000', 'phuong_thuc' => 'TIEN_MAT'])
            ->assertSessionHas('loi', fn ($loi) => str_contains($loi, '50%'));
    }

    public function test_nhan_vien_khong_ghi_nhan_tien_cho_don_qua_han_hoac_vuot_so_con_lai(): void
    {
        $don = $this->datQuaService('16:00', '17:00');

        $this->actingAs($this->staff)
            ->post(route('quan-tri.don-dat-san.xac-nhan-thanh-toan', $don), ['so_tien' => '200000', 'phuong_thuc' => 'TIEN_MAT'])
            ->assertSessionHas('loi');

        $don->update(['thoi_gian_het_han_giu_cho' => now()->subMinute()]);
        $this->actingAs($this->staff)
            ->post(route('quan-tri.don-dat-san.xac-nhan-thanh-toan', $don), ['so_tien' => '100000', 'phuong_thuc' => 'TIEN_MAT'])
            ->assertSessionHas('loi');

        $this->assertSame(0, DB::table('thanh_toan')->where('ma_don_dat', $don->ma_don_dat)->count());
    }
}
