<?php

namespace Tests\Feature\QuanTri;

use App\Models\CoSoSan;
use App\Models\KhuyenMai;
use App\Models\NguoiDung;
use App\Models\VaiTro;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Khuyến mãi theo cơ sở: NULL = toàn hệ thống (chỉ ADMIN), có giá trị = riêng cơ sở.
 * Dựng 2 chủ sân + 2 cơ sở để thử tình huống "chủ A đè lên chủ B".
 */
class KhuyenMaiTheoCoSoTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    private NguoiDung $admin;
    private NguoiDung $chuA;
    private NguoiDung $chuB;
    private NguoiDung $staffA;
    private CoSoSan $coSoA;
    private CoSoSan $coSoB;
    private KhuyenMai $kmA;
    private KhuyenMai $kmB;
    private KhuyenMai $kmChung;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->taoNguoiDung(VaiTro::ADMIN);
        $this->chuA = $this->taoNguoiDung(VaiTro::OWNER);
        $this->chuB = $this->taoNguoiDung(VaiTro::OWNER);
        $this->coSoA = $this->taoCoSo($this->chuA);
        $this->coSoB = $this->taoCoSo($this->chuB);
        $this->staffA = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSoA->ma_co_so]);

        $this->kmA = $this->taoKhuyenMai($this->coSoA);
        $this->kmB = $this->taoKhuyenMai($this->coSoB);
        $this->kmChung = $this->taoKhuyenMai(null);
    }

    private function duLieu(array $them = []): array
    {
        return array_merge([
            'ma_code' => 'MOI'.strtoupper($this->duyNhat()),
            'ten_khuyen_mai' => 'Khuyến mãi mới',
            'loai_giam' => 'PHAN_TRAM',
            'gia_tri_giam' => 15,
            'giam_toi_da' => 30000,
            'don_hang_toi_thieu' => 0,
            'ap_dung_cho' => 'TAT_CA',
            'tu_luc' => '2026-12-01T00:00',
            'den_luc' => '2026-12-31T23:59',
        ], $them);
    }

    private function duLieuSua(KhuyenMai $km, array $them = []): array
    {
        return $this->duLieu(array_merge([
            'ma_code' => $km->ma_code,
            'ten_khuyen_mai' => 'Tên đã sửa',
            'dang_hoat_dong' => 1,
        ], $them));
    }

    // ------------------------- XEM / DANH SÁCH -------------------------

    public function test_chu_san_chi_thay_khuyen_mai_cua_minh_va_toan_he_thong(): void
    {
        $this->actingAs($this->chuA)->get(route('quan-tri.khuyen-mai.index'))
            ->assertOk()
            ->assertSee($this->kmA->ma_code)
            ->assertSee($this->kmChung->ma_code)
            ->assertDontSee($this->kmB->ma_code);
    }

    public function test_admin_thay_tat_ca_va_cot_pham_vi(): void
    {
        $this->actingAs($this->admin)->get(route('quan-tri.khuyen-mai.index'))
            ->assertOk()
            ->assertSee($this->kmA->ma_code)
            ->assertSee($this->kmB->ma_code)
            ->assertSee($this->kmChung->ma_code)
            ->assertSee('Phạm vi')
            ->assertSee('Toàn hệ thống')
            ->assertSee($this->coSoA->ten_co_so);
    }

    public function test_nhan_vien_chi_thay_khuyen_mai_co_so_minh_va_toan_he_thong(): void
    {
        $this->actingAs($this->staffA)->get(route('quan-tri.khuyen-mai.index'))
            ->assertOk()
            ->assertSee($this->kmA->ma_code)
            ->assertSee($this->kmChung->ma_code)
            ->assertDontSee($this->kmB->ma_code);
    }

    public function test_nhan_vien_chua_gan_co_so_chi_thay_toan_he_thong(): void
    {
        $staffTrong = $this->taoNguoiDung(VaiTro::STAFF);

        $this->actingAs($staffTrong)->get(route('quan-tri.khuyen-mai.index'))
            ->assertOk()
            ->assertSee($this->kmChung->ma_code)
            ->assertDontSee($this->kmA->ma_code)
            ->assertDontSee($this->kmB->ma_code);
    }

    public function test_xem_chi_tiet_duoc_chan_dung_cho(): void
    {
        // Chủ A: xem của mình + toàn hệ thống OK, xem của B bị chặn
        $this->actingAs($this->chuA)->get(route('quan-tri.khuyen-mai.show', $this->kmA))->assertOk();
        $this->actingAs($this->chuA)->get(route('quan-tri.khuyen-mai.show', $this->kmChung))->assertOk();
        $this->actingAs($this->chuA)->get(route('quan-tri.khuyen-mai.show', $this->kmB))->assertForbidden();

        // Nhân viên cơ sở A: xem A + chung OK, xem B bị chặn
        $this->actingAs($this->staffA)->get(route('quan-tri.khuyen-mai.show', $this->kmA))->assertOk();
        $this->actingAs($this->staffA)->get(route('quan-tri.khuyen-mai.show', $this->kmB))->assertForbidden();
    }

    // ------------------------- SỬA / TẮT: OWNER -------------------------

    public function test_chu_san_A_khong_sua_hay_tat_duoc_khuyen_mai_cua_co_so_B(): void
    {
        $this->actingAs($this->chuA)->get(route('quan-tri.khuyen-mai.edit', $this->kmB))->assertForbidden();

        $this->actingAs($this->chuA)
            ->put(route('quan-tri.khuyen-mai.update', $this->kmB), $this->duLieuSua($this->kmB))
            ->assertForbidden();
        $this->assertSame('Khuyến mãi test', $this->kmB->fresh()->ten_khuyen_mai);

        $this->actingAs($this->chuA)->delete(route('quan-tri.khuyen-mai.destroy', $this->kmB))->assertForbidden();
        $this->assertTrue($this->kmB->fresh()->dang_hoat_dong);
    }

    public function test_chu_san_khong_sua_hay_tat_duoc_khuyen_mai_toan_he_thong(): void
    {
        $this->actingAs($this->chuA)->get(route('quan-tri.khuyen-mai.edit', $this->kmChung))->assertForbidden();

        $this->actingAs($this->chuA)
            ->put(route('quan-tri.khuyen-mai.update', $this->kmChung), $this->duLieuSua($this->kmChung))
            ->assertForbidden();
        $this->assertSame('Khuyến mãi test', $this->kmChung->fresh()->ten_khuyen_mai);

        $this->actingAs($this->chuA)->delete(route('quan-tri.khuyen-mai.destroy', $this->kmChung))->assertForbidden();
        $this->assertTrue($this->kmChung->fresh()->dang_hoat_dong);
    }

    public function test_chu_san_sua_va_tat_duoc_khuyen_mai_cua_co_so_minh(): void
    {
        $this->actingAs($this->chuA)->get(route('quan-tri.khuyen-mai.edit', $this->kmA))->assertOk();

        $this->actingAs($this->chuA)
            ->put(route('quan-tri.khuyen-mai.update', $this->kmA), $this->duLieuSua($this->kmA))
            ->assertRedirect(route('quan-tri.khuyen-mai.index'));
        $this->assertSame('Tên đã sửa', $this->kmA->fresh()->ten_khuyen_mai);

        $this->actingAs($this->chuA)->delete(route('quan-tri.khuyen-mai.destroy', $this->kmA))
            ->assertSessionHas('thanh_cong');
        $this->assertFalse($this->kmA->fresh()->dang_hoat_dong);
    }

    public function test_khi_sua_khong_doi_duoc_pham_vi(): void
    {
        $this->actingAs($this->chuA)
            ->put(route('quan-tri.khuyen-mai.update', $this->kmA), $this->duLieuSua($this->kmA, ['ma_co_so' => $this->coSoB->ma_co_so]))
            ->assertRedirect();

        $this->assertSame($this->coSoA->ma_co_so, $this->kmA->fresh()->ma_co_so);
    }

    // ------------------------- SỬA / TẮT: ADMIN & STAFF -------------------------

    public function test_admin_sua_va_tat_duoc_tat_ca(): void
    {
        foreach ([$this->kmA, $this->kmB, $this->kmChung] as $km) {
            $this->actingAs($this->admin)
                ->put(route('quan-tri.khuyen-mai.update', $km), $this->duLieuSua($km))
                ->assertRedirect(route('quan-tri.khuyen-mai.index'));
            $this->assertSame('Tên đã sửa', $km->fresh()->ten_khuyen_mai);

            $this->actingAs($this->admin)->delete(route('quan-tri.khuyen-mai.destroy', $km))
                ->assertSessionHas('thanh_cong');
            $this->assertFalse($km->fresh()->dang_hoat_dong);
        }
    }

    public function test_nhan_vien_chi_xem_khong_tao_sua_tat_duoc(): void
    {
        $this->actingAs($this->staffA)->get(route('quan-tri.khuyen-mai.create'))->assertForbidden();
        $this->actingAs($this->staffA)->post(route('quan-tri.khuyen-mai.store'), $this->duLieu(['ma_co_so' => $this->coSoA->ma_co_so]))->assertForbidden();
        $this->actingAs($this->staffA)->get(route('quan-tri.khuyen-mai.edit', $this->kmA))->assertForbidden();
        $this->actingAs($this->staffA)->put(route('quan-tri.khuyen-mai.update', $this->kmA), $this->duLieuSua($this->kmA))->assertForbidden();
        $this->actingAs($this->staffA)->delete(route('quan-tri.khuyen-mai.destroy', $this->kmA))->assertForbidden();

        $this->assertTrue($this->kmA->fresh()->dang_hoat_dong);
        $this->assertSame('Khuyến mãi test', $this->kmA->fresh()->ten_khuyen_mai);
    }

    // ------------------------- TẠO MỚI -------------------------

    public function test_chu_san_tao_khuyen_mai_cho_co_so_cua_minh(): void
    {
        $du = $this->duLieu(['ma_co_so' => $this->coSoA->ma_co_so]);

        $this->actingAs($this->chuA)->post(route('quan-tri.khuyen-mai.store'), $du)
            ->assertRedirect(route('quan-tri.khuyen-mai.index'));

        $this->assertDatabaseHas('khuyen_mai', ['ma_code' => $du['ma_code'], 'ma_co_so' => $this->coSoA->ma_co_so]);
    }

    public function test_chu_san_khong_tao_cho_co_so_nguoi_khac(): void
    {
        $du = $this->duLieu(['ma_co_so' => $this->coSoB->ma_co_so]);

        $this->actingAs($this->chuA)->post(route('quan-tri.khuyen-mai.store'), $du)
            ->assertSessionHasErrors('ma_co_so');

        $this->assertDatabaseMissing('khuyen_mai', ['ma_code' => $du['ma_code']]);
    }

    public function test_chu_san_khong_tao_duoc_ma_toan_he_thong(): void
    {
        $du = $this->duLieu(); // không có ma_co_so => toàn hệ thống

        $this->actingAs($this->chuA)->post(route('quan-tri.khuyen-mai.store'), $du)
            ->assertSessionHasErrors('ma_co_so');

        $this->assertDatabaseMissing('khuyen_mai', ['ma_code' => $du['ma_code']]);
    }

    public function test_admin_tao_duoc_ma_toan_he_thong_va_ma_cho_co_so(): void
    {
        $chung = $this->duLieu();
        $rieng = $this->duLieu(['ma_co_so' => $this->coSoB->ma_co_so]);

        $this->actingAs($this->admin)->post(route('quan-tri.khuyen-mai.store'), $chung)->assertRedirect();
        $this->actingAs($this->admin)->post(route('quan-tri.khuyen-mai.store'), $rieng)->assertRedirect();

        $this->assertNull(KhuyenMai::where('ma_code', $chung['ma_code'])->first()->ma_co_so);
        $this->assertSame($this->coSoB->ma_co_so, KhuyenMai::where('ma_code', $rieng['ma_code'])->first()->ma_co_so);
    }

    // ------------------------- CHỐNG TRÙNG MÃ -------------------------

    public function test_hai_co_so_duoc_dung_cung_ten_ma(): void
    {
        $ma = 'CUNGMA'.strtoupper($this->duyNhat());

        $this->actingAs($this->chuA)->post(route('quan-tri.khuyen-mai.store'), $this->duLieu(['ma_code' => $ma, 'ma_co_so' => $this->coSoA->ma_co_so]))
            ->assertSessionHasNoErrors();
        $this->actingAs($this->chuB)->post(route('quan-tri.khuyen-mai.store'), $this->duLieu(['ma_code' => $ma, 'ma_co_so' => $this->coSoB->ma_co_so]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, KhuyenMai::where('ma_code', $ma)->count());
    }

    public function test_trung_ma_trong_cung_co_so_bi_chan(): void
    {
        $this->actingAs($this->chuA)->post(route('quan-tri.khuyen-mai.store'), $this->duLieu(['ma_code' => $this->kmA->ma_code, 'ma_co_so' => $this->coSoA->ma_co_so]))
            ->assertSessionHasErrors('ma_code');
    }

    public function test_ma_co_so_khong_duoc_trung_ma_toan_he_thong(): void
    {
        $this->actingAs($this->chuA)->post(route('quan-tri.khuyen-mai.store'), $this->duLieu(['ma_code' => $this->kmChung->ma_code, 'ma_co_so' => $this->coSoA->ma_co_so]))
            ->assertSessionHasErrors('ma_code');
    }

    public function test_ma_toan_he_thong_khong_duoc_trung_ma_cua_bat_ky_co_so_nao(): void
    {
        $this->actingAs($this->admin)->post(route('quan-tri.khuyen-mai.store'), $this->duLieu(['ma_code' => $this->kmB->ma_code]))
            ->assertSessionHasErrors('ma_code');
    }

    public function test_hai_ma_toan_he_thong_trung_nhau_bi_chan(): void
    {
        $this->actingAs($this->admin)->post(route('quan-tri.khuyen-mai.store'), $this->duLieu(['ma_code' => $this->kmChung->ma_code]))
            ->assertSessionHasErrors('ma_code');
    }

    public function test_sua_ma_thanh_ma_da_co_bi_chan_nhung_giu_nguyen_ma_cua_minh_thi_duoc(): void
    {
        // đổi sang mã toàn hệ thống đang có => chặn
        $this->actingAs($this->chuA)
            ->put(route('quan-tri.khuyen-mai.update', $this->kmA), $this->duLieuSua($this->kmA, ['ma_code' => $this->kmChung->ma_code]))
            ->assertSessionHasErrors('ma_code');

        // giữ nguyên mã của chính mình => không bị coi là trùng với chính nó
        $this->actingAs($this->chuA)
            ->put(route('quan-tri.khuyen-mai.update', $this->kmA), $this->duLieuSua($this->kmA))
            ->assertSessionHasNoErrors();
    }

    // ------------------------- SCOPE ÁP MÃ -------------------------

    public function test_scope_ap_dung_cho_co_so_lay_ma_chung_va_ma_cua_co_so_do(): void
    {
        $ids = KhuyenMai::query()->apDungChoCoSo($this->coSoA->ma_co_so)->pluck('ma_khuyen_mai');

        $this->assertTrue($ids->contains($this->kmA->ma_khuyen_mai));
        $this->assertTrue($ids->contains($this->kmChung->ma_khuyen_mai));
        $this->assertFalse($ids->contains($this->kmB->ma_khuyen_mai));
    }

    public function test_quan_he_coSo_va_khuyenMai(): void
    {
        $this->assertTrue($this->kmA->coSo->is($this->coSoA));
        $this->assertNull($this->kmChung->coSo);
        $this->assertTrue($this->coSoA->khuyenMai->contains($this->kmA));
        $this->assertFalse($this->coSoA->khuyenMai->contains($this->kmChung));
    }
}
