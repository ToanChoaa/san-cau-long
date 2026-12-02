<?php

namespace App\Http\Controllers\KhachHang;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Http\Requests\DatSan\HuyDonRequest;
use App\Models\DonDatSan;
use App\Services\DatSan\HuyDonService;
use App\Services\DatSan\VietQrService;
use App\Services\DatSan\XacNhanThanhToanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Khách xem các đơn của mình, quét mã VietQR để thanh toán và tự hủy đơn.
 */
class DonCuaToiController extends Controller
{
    public function index(Request $request): View
    {
        $danhSachDon = DonDatSan::query()
            ->where('ma_khach_hang', $request->user()->ma_nguoi_dung)
            ->with(['chiTietDatSans.san.coSo'])
            ->orderByDesc('ma_don_dat')
            ->paginate(10);

        return view('don-cua-toi.index', compact('danhSachDon'));
    }

    public function show(Request $request, DonDatSan $don, VietQrService $vietQr): View
    {
        $this->chiChuDon($request, $don);

        $don->load(['chiTietDatSans.san.coSo', 'thanhToans', 'khuyenMai']);
        $daTra = $don->soTienDaTra();
        $conLai = $don->soTienConLai();
        $coTheThanhToan = $conLai > 0 && in_array($don->trang_thai, ['GIU_CHO', 'DA_XAC_NHAN'], true) && ! $don->daQuaHanGiuCho();
        $chuyenKhoan = $coTheThanhToan ? $vietQr->thongTinChuyenKhoan($don, $conLai) : null;

        // Chưa trả đồng nào: thêm mã QR cho khoản cọc tối thiểu 50%
        $tienCoc = XacNhanThanhToanService::tienCocToiThieu($don);
        $chuyenKhoanCoc = ($chuyenKhoan && $daTra <= 0 && $tienCoc < $conLai) ? $vietQr->thongTinChuyenKhoan($don, $tienCoc) : null;

        return view('don-cua-toi.show', compact('don', 'daTra', 'conLai', 'coTheThanhToan', 'chuyenKhoan', 'chuyenKhoanCoc'));
    }

    public function huy(HuyDonRequest $request, DonDatSan $don, HuyDonService $huyDon): RedirectResponse
    {
        $this->chiChuDon($request, $don);

        try {
            $huyDon->huy($don, $request->user(), $request->validated('ly_do_huy'));
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return redirect()->route('don-cua-toi.show', $don)->with('thanh_cong', 'Đã hủy đơn '.$don->ma_don_code.'.');
    }

    /** Khách chỉ được xem / hủy đơn của chính mình (trả 404 để không lộ đơn người khác). */
    private function chiChuDon(Request $request, DonDatSan $don): void
    {
        if ((int) $don->ma_khach_hang !== (int) $request->user()->ma_nguoi_dung) {
            abort(404);
        }
    }
}
