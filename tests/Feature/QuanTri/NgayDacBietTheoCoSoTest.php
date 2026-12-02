<?php

namespace Tests\Feature\QuanTri;

use App\Models\CoSoSan;
use App\Models\NgayDacBiet;
use App\Models\NguoiDung;
use App\Models\VaiTro;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * Ngày đặc biệt theo cơ sở: NULL = ngày chung (chỉ ADMIN), có giá trị = riêng cơ sở.
 * Cơ sở được khai báo dòng riêng trùng ngày với ngày chung (để ghi đè).
 */
class NgayDacBietTheoCoSoTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    private NguoiDung $admin;

    private NguoiDung $chuA;

    private NguoiDung $chuB;

    private NguoiDung $staffA;

    private CoSoSan $coSoA;

    private CoSoSan $coSoB;

    private NgayDacBiet $ngayA;

    private NgayDacBiet $ngayB;

    private NgayDacBiet $ngayChung;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->taoNguoiDung(VaiTro::ADMIN);
        $this->chuA = $this->taoNguoiDung(VaiTro::OWNER);
        $this->chuB = $this->taoNguoiDung(VaiTro::OWNER);
        $this->coSoA = $this->taoCoSo($this->chuA);
        $this->coSoB = $this->taoCoSo($this->chuB);
        $this->staffA = $this->taoNguoiDung(VaiTro::STAFF, ['ma_co_so' => $this->coSoA->ma_co_so]);

        $this->ngayA = $this->taoNgayDacBiet($this->coSoA, null, ['ten_ngay' => 'Ngay rieng cua A']);
        $this->ngayB = $this->taoNgayDacBiet($this->coSoB, null, ['ten_ngay' => 'Ngay rieng cua B']);
        $this->ngayChung = $this->taoNgayDacBiet(null, null, ['ten_ngay' => 'Ngay chung he thong']);
    }

    private function duLieu(array $them = []): array
    {
        return array_merge([
            'ngay' => now()->addDays(3000 + random_int(1, 500))->toDateString(),
            'ten_ngay' => 'Ngày mới',
            'loai_ngay' => 'NGAY_LE',
            'ap_dung_gia_ngay_le' => 1,
            'dang_hoat_dong' => 1,
        ], $them);
    }

    private function duLieuSua(array $them = []): array
    {
        return array_merge([
            'ten_ngay' => 'Tên đã sửa',
            'loai_ngay' => 'NGAY_LE',
            'ap_dung_gia_ngay_le' => 1,
            'dang_hoat_dong' => 1,
        ], $them);
    }

    // ------------------------- ĐƯỜNG DẪN THẬT (hồi quy lỗi whereNumber) -------------------------

    public function test_trang_xem_va_sua_cua_ngay_dac_biet_co_duong_dan_that_mo_duoc(): void
    {
        $this->actingAs($this->admin)->get(route('quan-tri.ngay-dac-biet.show', $this->ngayChung))->assertOk();
        $this->actingAs($this->admin)->get(route('quan-tri.ngay-dac-biet.edit', $this->ngayChung))->assertOk();
        $this->actingAs($this->chuA)->get(route('quan-tri.ngay-dac-biet.show', $this->ngayA))->assertOk();
        $this->actingAs($this->chuA)->get(route('quan-tri.ngay-dac-biet.edit', $this->ngayA))->assertOk();
    }

    public function test_url_ngay_dac_biet_khong_phai_so_tra_ve_404(): void
    {
        $this->actingAs($this->admin)->get('/quan-tri/ngay-dac-biet/abc')->assertNotFound();
        $this->actingAs($this->admin)->get('/quan-tri/ngay-dac-biet/2027-02-05')->assertNotFound();
    }

    // ------------------------- XEM -------------------------

    public function test_chu_san_chi_thay_ngay_cua_minh_va_ngay_chung(): void
    {
        $this->actingAs($this->chuA)->get(route('quan-tri.ngay-dac-biet.index', ['tat_ca' => 1]))
            ->assertOk()
            ->assertSee('Ngay rieng cua A')
            ->assertSee('Ngay chung he thong')
            ->assertDontSee('Ngay rieng cua B');
    }

    public function test_admin_thay_tat_ca_va_cot_pham_vi(): void
    {
        $this->actingAs($this->admin)->get(route('quan-tri.ngay-dac-biet.index', ['tat_ca' => 1]))
            ->assertOk()
            ->assertSee('Ngay rieng cua A')
            ->assertSee('Ngay rieng cua B')
            ->assertSee('Ngay chung he thong')
            ->assertSee('Phạm vi')
            ->assertSee($this->coSoA->ten_co_so);
    }

    public function test_nhan_vien_chi_thay_ngay_co_so_minh_va_ngay_chung(): void
    {
        $this->actingAs($this->staffA)->get(route('quan-tri.ngay-dac-biet.index', ['tat_ca' => 1]))
            ->assertOk()
            ->assertSee('Ngay rieng cua A')
            ->assertSee('Ngay chung he thong')
            ->assertDontSee('Ngay rieng cua B');
    }

    public function test_xem_chi_tiet_duoc_chan_dung_cho(): void
    {
        $this->actingAs($this->chuA)->get(route('quan-tri.ngay-dac-biet.show', $this->ngayChung))->assertOk();
        $this->actingAs($this->chuA)->get(route('quan-tri.ngay-dac-biet.show', $this->ngayB))->assertForbidden();
        $this->actingAs($this->staffA)->get(route('quan-tri.ngay-dac-biet.show', $this->ngayA))->assertOk();
        $this->actingAs($this->staffA)->get(route('quan-tri.ngay-dac-biet.show', $this->ngayB))->assertForbidden();
    }

    // ------------------------- SỬA / XÓA -------------------------

    public function test_chu_san_a_khong_sua_hay_xoa_duoc_ngay_cua_co_so_b(): void
    {
        $this->actingAs($this->chuA)->get(route('quan-tri.ngay-dac-biet.edit', $this->ngayB))->assertForbidden();
        $this->actingAs($this->chuA)->put(route('quan-tri.ngay-dac-biet.update', $this->ngayB), $this->duLieuSua())->assertForbidden();
        $this->actingAs($this->chuA)->delete(route('quan-tri.ngay-dac-biet.destroy', $this->ngayB))->assertForbidden();

        $this->assertSame('Ngay rieng cua B', $this->ngayB->fresh()->ten_ngay);
    }

    public function test_chu_san_khong_sua_hay_xoa_duoc_ngay_chung(): void
    {
        $this->actingAs($this->chuA)->get(route('quan-tri.ngay-dac-biet.edit', $this->ngayChung))->assertForbidden();
        $this->actingAs($this->chuA)->put(route('quan-tri.ngay-dac-biet.update', $this->ngayChung), $this->duLieuSua())->assertForbidden();
        $this->actingAs($this->chuA)->delete(route('quan-tri.ngay-dac-biet.destroy', $this->ngayChung))->assertForbidden();

        $this->assertNotNull(NgayDacBiet::find($this->ngayChung->ma_ngay_dac_biet));
        $this->assertSame('Ngay chung he thong', $this->ngayChung->fresh()->ten_ngay);
    }

    public function test_chu_san_sua_va_xoa_duoc_ngay_cua_co_so_minh(): void
    {
        $this->actingAs($this->chuA)
            ->put(route('quan-tri.ngay-dac-biet.update', $this->ngayA), $this->duLieuSua())
            ->assertRedirect(route('quan-tri.ngay-dac-biet.index'));
        $this->assertSame('Tên đã sửa', $this->ngayA->fresh()->ten_ngay);

        // Ngày trong tương lai => xóa hẳn
        $this->actingAs($this->chuA)->delete(route('quan-tri.ngay-dac-biet.destroy', $this->ngayA))
            ->assertSessionHas('thanh_cong');
        $this->assertNull(NgayDacBiet::find($this->ngayA->ma_ngay_dac_biet));
    }

    public function test_admin_sua_duoc_tat_ca(): void
    {
        foreach ([$this->ngayA, $this->ngayB, $this->ngayChung] as $ngay) {
            $this->actingAs($this->admin)
                ->put(route('quan-tri.ngay-dac-biet.update', $ngay), $this->duLieuSua())
                ->assertRedirect(route('quan-tri.ngay-dac-biet.index'));
            $this->assertSame('Tên đã sửa', $ngay->fresh()->ten_ngay);
        }
    }

    public function test_khi_sua_khong_doi_duoc_ngay_va_pham_vi(): void
    {
        $ngayCu = $this->ngayA->ngay->toDateString();

        $this->actingAs($this->chuA)
            ->put(route('quan-tri.ngay-dac-biet.update', $this->ngayA), $this->duLieuSua([
                'ngay' => '2040-01-01',
                'ma_co_so' => $this->coSoB->ma_co_so,
            ]))->assertRedirect();

        $fresh = $this->ngayA->fresh();
        $this->assertSame($ngayCu, $fresh->ngay->toDateString());
        $this->assertSame($this->coSoA->ma_co_so, $fresh->ma_co_so);
    }

    public function test_nhan_vien_chi_xem_khong_tao_sua_xoa_duoc(): void
    {
        $this->actingAs($this->staffA)->get(route('quan-tri.ngay-dac-biet.create'))->assertForbidden();
        $this->actingAs($this->staffA)->post(route('quan-tri.ngay-dac-biet.store'), $this->duLieu(['ma_co_so' => $this->coSoA->ma_co_so]))->assertForbidden();
        $this->actingAs($this->staffA)->get(route('quan-tri.ngay-dac-biet.edit', $this->ngayA))->assertForbidden();
        $this->actingAs($this->staffA)->put(route('quan-tri.ngay-dac-biet.update', $this->ngayA), $this->duLieuSua())->assertForbidden();
        $this->actingAs($this->staffA)->delete(route('quan-tri.ngay-dac-biet.destroy', $this->ngayA))->assertForbidden();

        $this->assertSame('Ngay rieng cua A', $this->ngayA->fresh()->ten_ngay);
    }

    // ------------------------- TẠO MỚI -------------------------

    public function test_chu_san_tao_ngay_cho_co_so_cua_minh(): void
    {
        $du = $this->duLieu(['ma_co_so' => $this->coSoA->ma_co_so]);

        $this->actingAs($this->chuA)->post(route('quan-tri.ngay-dac-biet.store'), $du)
            ->assertRedirect(route('quan-tri.ngay-dac-biet.index'));

        $this->assertDatabaseHas('ngay_dac_biet', ['ngay' => $du['ngay'], 'ma_co_so' => $this->coSoA->ma_co_so]);
    }

    public function test_chu_san_khong_tao_cho_co_so_nguoi_khac(): void
    {
        $du = $this->duLieu(['ma_co_so' => $this->coSoB->ma_co_so]);

        $this->actingAs($this->chuA)->post(route('quan-tri.ngay-dac-biet.store'), $du)
            ->assertSessionHasErrors('ma_co_so');

        $this->assertDatabaseMissing('ngay_dac_biet', ['ngay' => $du['ngay']]);
    }

    public function test_chu_san_khong_tao_duoc_ngay_chung(): void
    {
        $du = $this->duLieu();

        $this->actingAs($this->chuA)->post(route('quan-tri.ngay-dac-biet.store'), $du)
            ->assertSessionHasErrors('ma_co_so');

        $this->assertDatabaseMissing('ngay_dac_biet', ['ngay' => $du['ngay']]);
    }

    public function test_admin_tao_duoc_ngay_chung_va_ngay_cho_co_so(): void
    {
        $chung = $this->duLieu();
        $rieng = $this->duLieu(['ma_co_so' => $this->coSoB->ma_co_so]);

        $this->actingAs($this->admin)->post(route('quan-tri.ngay-dac-biet.store'), $chung)->assertRedirect();
        $this->actingAs($this->admin)->post(route('quan-tri.ngay-dac-biet.store'), $rieng)->assertRedirect();

        $this->assertNull(NgayDacBiet::where('ngay', $chung['ngay'])->whereNull('ma_co_so')->first()->ma_co_so);
        $this->assertSame($this->coSoB->ma_co_so, NgayDacBiet::where('ngay', $rieng['ngay'])->first()->ma_co_so);
    }

    // ------------------------- TRÙNG NGÀY -------------------------

    public function test_hai_co_so_duoc_khai_bao_cung_mot_ngay(): void
    {
        $ngayMoi = now()->addDays(2500)->toDateString();

        $this->actingAs($this->chuA)->post(route('quan-tri.ngay-dac-biet.store'), $this->duLieu(['ngay' => $ngayMoi, 'ma_co_so' => $this->coSoA->ma_co_so]))
            ->assertSessionHasNoErrors();
        $this->actingAs($this->chuB)->post(route('quan-tri.ngay-dac-biet.store'), $this->duLieu(['ngay' => $ngayMoi, 'ma_co_so' => $this->coSoB->ma_co_so]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, NgayDacBiet::where('ngay', $ngayMoi)->count());
    }

    public function test_trung_ngay_trong_cung_co_so_bi_chan(): void
    {
        $this->actingAs($this->chuA)->post(route('quan-tri.ngay-dac-biet.store'), $this->duLieu(['ngay' => $this->ngayA->ngay->toDateString(), 'ma_co_so' => $this->coSoA->ma_co_so]))
            ->assertSessionHasErrors('ngay');
    }

    public function test_hai_ngay_chung_trung_nhau_bi_chan(): void
    {
        $this->actingAs($this->admin)->post(route('quan-tri.ngay-dac-biet.store'), $this->duLieu(['ngay' => $this->ngayChung->ngay->toDateString()]))
            ->assertSessionHasErrors('ngay');
    }

    public function test_co_so_duoc_khai_bao_dong_rieng_trung_ngay_voi_ngay_chung_de_ghi_de(): void
    {
        $du = $this->duLieu([
            'ngay' => $this->ngayChung->ngay->toDateString(),
            'ma_co_so' => $this->coSoA->ma_co_so,
            'ap_dung_gia_ngay_le' => 0,
        ]);

        $this->actingAs($this->chuA)->post(route('quan-tri.ngay-dac-biet.store'), $du)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ngay_dac_biet', [
            'ngay' => $du['ngay'],
            'ma_co_so' => $this->coSoA->ma_co_so,
            'ap_dung_gia_ngay_le' => 0,
        ]);
    }

    // ------------------------- QUAN HỆ / SCOPE -------------------------

    public function test_scope_va_quan_he(): void
    {
        $ids = NgayDacBiet::query()->apDungChoCoSo($this->coSoA->ma_co_so)->pluck('ma_ngay_dac_biet');

        $this->assertTrue($ids->contains($this->ngayA->ma_ngay_dac_biet));
        $this->assertTrue($ids->contains($this->ngayChung->ma_ngay_dac_biet));
        $this->assertFalse($ids->contains($this->ngayB->ma_ngay_dac_biet));

        $this->assertTrue($this->ngayA->coSo->is($this->coSoA));
        $this->assertNull($this->ngayChung->coSo);
        $this->assertTrue($this->coSoA->ngayDacBiet->contains($this->ngayA));
    }
}
