<?php

namespace Tests\Feature\Auth;

use App\Models\NguoiDung;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DangKyTest extends TestCase
{
    use DatabaseTransactions;

    private function duLieu(string $matKhau): array
    {
        return [
            'ho_ten' => 'Khách Test',
            'so_dien_thoai' => '0988'.random_int(100000, 999999),
            'email' => 'dangky'.uniqid().'@test.local',
            'mat_khau' => $matKhau,
            'mat_khau_confirmation' => $matKhau,
        ];
    }

    public function test_mat_khau_duoi_8_ky_tu_bi_tu_choi(): void
    {
        $du = $this->duLieu('1234567');

        $this->post(route('dang-ky.xu-ly'), $du)->assertSessionHasErrors('mat_khau');
        $this->assertDatabaseMissing('nguoi_dung', ['email' => $du['email']]);
    }

    public function test_mat_khau_du_8_ky_tu_dang_ky_thanh_cong_va_la_khach_hang(): void
    {
        $du = $this->duLieu('12345678');

        $this->post(route('dang-ky.xu-ly'), $du)->assertRedirect(route('trang-chu'));

        $nguoiDung = NguoiDung::where('email', $du['email'])->firstOrFail();
        $this->assertTrue($nguoiDung->isCustomer());
        $this->assertAuthenticatedAs($nguoiDung);
    }
}
