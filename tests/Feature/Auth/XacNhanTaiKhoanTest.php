<?php

namespace Tests\Feature\Auth;

use App\Models\NguoiDung;
use App\Models\VaiTro;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Testing\TestResponse;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Nhân viên xác nhận số điện thoại thay OTP; chống chiếm tài khoản tạo tại quầy.
 */
class XacNhanTaiKhoanTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    private function taoKhachTaiQuay(string $sdt): NguoiDung
    {
        return $this->taoNguoiDung(VaiTro::CUSTOMER, [
            'so_dien_thoai' => $sdt, 'email' => null, 'mat_khau_hash' => null, 'trang_thai' => 'CHUA_KICH_HOAT',
        ]);
    }

    private function dangKy(string $sdt, string $email = 'nguoidangky@test.local'): TestResponse
    {
        return $this->post(route('dang-ky.xu-ly'), [
            'ho_ten' => 'Người Đăng Ký', 'so_dien_thoai' => $sdt, 'email' => $email,
            'mat_khau' => 'MatKhau123', 'mat_khau_confirmation' => 'MatKhau123',
        ]);
    }

    public function test_dang_ky_trung_sdt_tao_tai_quay_thi_cho_xac_nhan_khong_dang_nhap_duoc(): void
    {
        $khach = $this->taoKhachTaiQuay('0966111222');

        $this->dangKy('0966111222')->assertRedirect(route('dang-nhap'))->assertSessionHas('thanh_cong');
        $this->assertGuest();

        $khach->refresh();
        $this->assertSame('CHUA_KICH_HOAT', $khach->trang_thai);
        $this->assertSame('nguoidangky@test.local', $khach->email);

        $this->post(route('dang-nhap.xu-ly'), ['tai_khoan' => '0966111222', 'mat_khau' => 'MatKhau123'])
            ->assertSessionHasErrors('tai_khoan');
        $this->assertGuest();
    }

    public function test_dang_ky_sdt_moi_dung_ngay_nhung_chua_xac_minh(): void
    {
        $this->dangKy('0966333444')->assertRedirect(route('trang-chu'));

        $nd = NguoiDung::where('so_dien_thoai', '0966333444')->firstOrFail();
        $this->assertAuthenticatedAs($nd);
        $this->assertSame('ACTIVE', $nd->trang_thai);
        $this->assertFalse($nd->da_xac_thuc_dien_thoai);
    }

    public function test_nhan_vien_xac_nhan_va_tu_choi(): void
    {
        $staff = $this->taoNguoiDung(VaiTro::STAFF);
        $choKichHoat = $this->taoKhachTaiQuay('0966555666');
        $this->dangKy('0966555666', 'a@test.local');
        $nguoiKhac = $this->taoKhachTaiQuay('0966777888');
        $this->dangKy('0966777888', 'b@test.local');
        $this->app['auth']->forgetGuards();

        $this->actingAs($staff)->get(route('quan-tri.xac-nhan-tai-khoan.index'))
            ->assertOk()->assertSee('0966555666')->assertSee('0966777888');

        $this->actingAs($staff)->post(route('quan-tri.xac-nhan-tai-khoan.xac-nhan', $choKichHoat))->assertSessionHas('thanh_cong');
        $choKichHoat->refresh();
        $this->assertSame('ACTIVE', $choKichHoat->trang_thai);
        $this->assertTrue($choKichHoat->da_xac_thuc_dien_thoai);

        // Không đúng chủ số => xóa thông tin đăng ký, tài khoản quay về dạng tạo tại quầy
        $this->actingAs($staff)->post(route('quan-tri.xac-nhan-tai-khoan.tu-choi', $nguoiKhac))->assertSessionHas('thanh_cong');
        $nguoiKhac->refresh();
        $this->assertSame('CHUA_KICH_HOAT', $nguoiKhac->trang_thai);
        $this->assertNull($nguoiKhac->email);
        $this->assertNull($nguoiKhac->mat_khau_hash);

        // Tài khoản tạo tại quầy chưa ai đăng ký thì không kích hoạt được
        $chuaDangKy = $this->taoKhachTaiQuay('0966999000');
        $this->actingAs($staff)->post(route('quan-tri.xac-nhan-tai-khoan.xac-nhan', $chuaDangKy))->assertSessionHas('loi');
        $this->assertSame('CHUA_KICH_HOAT', $chuaDangKy->fresh()->trang_thai);
    }

    public function test_chi_quan_tri_moi_xac_nhan_va_khong_ap_cho_tai_khoan_nhan_vien(): void
    {
        $khach = $this->taoKhachTaiQuay('0966121212');
        $this->dangKy('0966121212');
        $this->app['auth']->forgetGuards();

        $this->actingAs($this->taoNguoiDung(VaiTro::CUSTOMER))->post(route('quan-tri.xac-nhan-tai-khoan.xac-nhan', $khach))->assertForbidden();
        $this->assertSame('CHUA_KICH_HOAT', $khach->fresh()->trang_thai);

        $staff = $this->taoNguoiDung(VaiTro::STAFF);
        $this->actingAs($staff)->post(route('quan-tri.xac-nhan-tai-khoan.xac-nhan', $this->taoNguoiDung(VaiTro::OWNER)))->assertNotFound();
    }
}
