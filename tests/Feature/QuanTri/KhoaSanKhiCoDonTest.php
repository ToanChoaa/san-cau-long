<?php

namespace Tests\Feature\QuanTri;

use App\Models\CoSoSan;
use App\Models\NguoiDung;
use App\Models\San;
use App\Models\VaiTro;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TaoDuLieuTest;
use Tests\TestCase;

/**
 * R1 + R2: không được tắt sân / cơ sở khi còn đơn đặt sắp tới.
 */
class KhoaSanKhiCoDonTest extends TestCase
{
    use DatabaseTransactions;
    use TaoDuLieuTest;

    private NguoiDung $chuSan;
    private CoSoSan $coSo;
    private San $san;

    protected function setUp(): void
    {
        parent::setUp();

        $this->chuSan = $this->taoNguoiDung(VaiTro::OWNER);
        $this->coSo = $this->taoCoSo($this->chuSan);
        $this->san = $this->taoSan($this->coSo);
    }

    private function duLieuSuaSan(string $trangThai): array
    {
        return [
            'ma_san_code' => $this->san->ma_san_code,
            'ten_san' => $this->san->ten_san,
            'so_san' => $this->san->so_san,
            'loai_san' => 'TRONG_NHA',
            'trang_thai' => $trangThai,
        ];
    }

    private function duLieuSuaCoSo(bool $hoatDong): array
    {
        return [
            'ma_co_so_code' => $this->coSo->ma_co_so_code,
            'ten_co_so' => $this->coSo->ten_co_so,
            'dia_chi' => $this->coSo->dia_chi,
            'tinh_thanh' => $this->coSo->tinh_thanh,
            'gio_mo_cua' => '05:00',
            'gio_dong_cua' => '22:00',
            'dang_hoat_dong' => $hoatDong ? 1 : 0,
        ];
    }

    private function ngayMai(): string
    {
        return now()->addDay()->toDateString();
    }

    // ---------------------------- R1: SÂN ----------------------------

    public function test_khong_ngung_san_duoc_khi_con_don_sap_toi(): void
    {
        $this->taoLuotDat($this->san, $this->ngayMai(), 'DA_DAT');

        $res = $this->actingAs($this->chuSan)->delete(route('quan-tri.san.destroy', [$this->coSo, $this->san]));

        $res->assertSessionHas('loi');
        $this->assertStringContainsString('Không thể', session('loi'));
        $this->assertSame('HOAT_DONG', $this->san->fresh()->trang_thai);
    }

    public function test_thong_bao_chan_liet_ke_ma_don_va_gio(): void
    {
        $this->taoLuotDat($this->san, $this->ngayMai(), 'GIU_CHO', '18:00:00', '19:30:00');

        $this->actingAs($this->chuSan)->delete(route('quan-tri.san.destroy', [$this->coSo, $this->san]));

        $this->assertStringContainsString('18:00–19:30', session('loi'));
        $this->assertStringContainsString($this->san->ten_san, session('loi'));
    }

    public function test_khong_khoa_tam_san_qua_form_sua_khi_con_don(): void
    {
        $this->taoLuotDat($this->san, $this->ngayMai(), 'DA_NHAN_SAN');

        foreach (['TAM_KHOA', 'NGUNG_HOAT_DONG'] as $trangThai) {
            $this->actingAs($this->chuSan)
                ->put(route('quan-tri.san.update', [$this->coSo, $this->san]), $this->duLieuSuaSan($trangThai))
                ->assertSessionHas('loi');

            $this->assertSame('HOAT_DONG', $this->san->fresh()->trang_thai, $trangThai);
        }
    }

    public function test_ngung_san_duoc_khi_khong_co_don(): void
    {
        $this->actingAs($this->chuSan)->delete(route('quan-tri.san.destroy', [$this->coSo, $this->san]))
            ->assertSessionHas('thanh_cong');

        $this->assertSame('NGUNG_HOAT_DONG', $this->san->fresh()->trang_thai);
    }

    public function test_khoa_tam_san_qua_form_sua_duoc_khi_khong_co_don(): void
    {
        $this->actingAs($this->chuSan)
            ->put(route('quan-tri.san.update', [$this->coSo, $this->san]), $this->duLieuSuaSan('TAM_KHOA'))
            ->assertRedirect(route('quan-tri.san.index', $this->coSo));

        $this->assertSame('TAM_KHOA', $this->san->fresh()->trang_thai);
    }

    public function test_don_da_qua_da_huy_hoac_hoan_thanh_khong_chan(): void
    {
        $this->taoLuotDat($this->san, now()->subDay()->toDateString(), 'DA_DAT'); // quá khứ
        $this->taoLuotDat($this->san, $this->ngayMai(), 'DA_HUY');
        $this->taoLuotDat($this->san, $this->ngayMai(), 'HOAN_THANH');
        $this->taoLuotDat($this->san, $this->ngayMai(), 'HET_HAN');

        $this->actingAs($this->chuSan)->delete(route('quan-tri.san.destroy', [$this->coSo, $this->san]))
            ->assertSessionHas('thanh_cong');

        $this->assertSame('NGUNG_HOAT_DONG', $this->san->fresh()->trang_thai);
    }

    public function test_don_hom_nay_van_chan(): void
    {
        $this->taoLuotDat($this->san, now()->toDateString(), 'DA_DAT');

        $this->actingAs($this->chuSan)->delete(route('quan-tri.san.destroy', [$this->coSo, $this->san]))
            ->assertSessionHas('loi');
    }

    public function test_kich_hoat_lai_san_van_duoc_du_con_don(): void
    {
        $this->san->update(['trang_thai' => 'TAM_KHOA']);
        $this->taoLuotDat($this->san, $this->ngayMai(), 'DA_DAT');

        $this->actingAs($this->chuSan)->delete(route('quan-tri.san.destroy', [$this->coSo, $this->san]))
            ->assertSessionHas('thanh_cong');

        $this->assertSame('HOAT_DONG', $this->san->fresh()->trang_thai);
    }

    public function test_don_cua_san_khac_khong_chan_san_nay(): void
    {
        $sanKhac = $this->taoSan($this->coSo);
        $this->taoLuotDat($sanKhac, $this->ngayMai(), 'DA_DAT');

        $this->actingAs($this->chuSan)->delete(route('quan-tri.san.destroy', [$this->coSo, $this->san]))
            ->assertSessionHas('thanh_cong');
    }

    // ---------------------------- R2: CƠ SỞ ----------------------------

    public function test_khong_tat_co_so_duoc_khi_mot_san_con_don(): void
    {
        $san2 = $this->taoSan($this->coSo);
        $this->taoLuotDat($san2, $this->ngayMai(), 'DA_DAT');

        $this->actingAs($this->chuSan)->delete(route('quan-tri.co-so.destroy', $this->coSo))
            ->assertSessionHas('loi');

        $this->assertTrue($this->coSo->fresh()->dang_hoat_dong);
    }

    public function test_khong_tat_co_so_qua_form_sua_khi_con_don(): void
    {
        $this->taoLuotDat($this->san, $this->ngayMai(), 'GIU_CHO');

        $this->actingAs($this->chuSan)
            ->put(route('quan-tri.co-so.update', $this->coSo), $this->duLieuSuaCoSo(false))
            ->assertSessionHas('loi');

        $this->assertTrue($this->coSo->fresh()->dang_hoat_dong);
    }

    public function test_tat_co_so_duoc_khi_khong_co_don(): void
    {
        $this->actingAs($this->chuSan)->delete(route('quan-tri.co-so.destroy', $this->coSo))
            ->assertSessionHas('thanh_cong');

        $this->assertFalse($this->coSo->fresh()->dang_hoat_dong);
    }

    public function test_sua_co_so_khong_tat_van_luu_binh_thuong_du_con_don(): void
    {
        $this->taoLuotDat($this->san, $this->ngayMai(), 'DA_DAT');

        $du = $this->duLieuSuaCoSo(true);
        $du['ten_co_so'] = 'Tên mới';

        $this->actingAs($this->chuSan)->put(route('quan-tri.co-so.update', $this->coSo), $du)
            ->assertRedirect(route('quan-tri.co-so.index'));

        $this->assertSame('Tên mới', $this->coSo->fresh()->ten_co_so);
    }

    public function test_bat_lai_co_so_van_duoc_du_con_don(): void
    {
        $this->coSo->update(['dang_hoat_dong' => false]);
        $this->taoLuotDat($this->san, $this->ngayMai(), 'DA_DAT');

        $this->actingAs($this->chuSan)->delete(route('quan-tri.co-so.destroy', $this->coSo))
            ->assertSessionHas('thanh_cong');

        $this->assertTrue($this->coSo->fresh()->dang_hoat_dong);
    }
}
