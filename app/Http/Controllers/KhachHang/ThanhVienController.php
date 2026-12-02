<?php

namespace App\Http\Controllers\KhachHang;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ThanhVien\DangKyThanhVienRequest;
use App\Models\DangKyThanhVien;
use App\Models\GoiThanhVien;
use App\Services\DatSan\ThanhVienService;
use App\Services\DatSan\VietQrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Khách xem gói thành viên của các cơ sở, tự đăng ký (chờ thanh toán), quét QR trả phí, hủy đăng ký chờ.
 */
class ThanhVienController extends Controller
{
    public function index(Request $request, VietQrService $vietQr): View
    {
        $danhSachGoi = GoiThanhVien::with('coSo')
            ->where('dang_hoat_dong', true)
            ->whereHas('coSo', fn ($q) => $q->where('dang_hoat_dong', true))
            ->orderBy('ma_co_so')
            ->get();

        $dangKyCuaToi = $request->user()
            ? DangKyThanhVien::with('goiThanhVien.coSo')
                ->where('ma_khach_hang', $request->user()->ma_nguoi_dung)
                ->orderByDesc('ma_dang_ky')
                ->limit(20)
                ->get()
            : collect();

        $maQr = $dangKyCuaToi
            ->where('trang_thai', 'CHO_THANH_TOAN')
            ->mapWithKeys(fn (DangKyThanhVien $dk) => [$dk->ma_dang_ky => $vietQr->thongTinPhiThanhVien($dk)]);

        return view('thanh-vien.index', compact('danhSachGoi', 'dangKyCuaToi', 'maQr'));
    }

    public function store(DangKyThanhVienRequest $request, ThanhVienService $service): RedirectResponse
    {
        $duLieu = $request->validated();

        try {
            $service->dangKy($request->user(), GoiThanhVien::with('coSo')->findOrFail($duLieu['ma_goi']), (int) $duLieu['so_thang']);
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()->route('thanh-vien.index')->with('thanh_cong', 'Đã đăng ký. Gói được kích hoạt sau khi sân xác nhận đã nhận đủ phí.');
    }

    public function huy(Request $request, DangKyThanhVien $dangKy, ThanhVienService $service): RedirectResponse
    {
        if ((int) $dangKy->ma_khach_hang !== (int) $request->user()->ma_nguoi_dung) {
            abort(404);
        }

        try {
            $service->huy($dangKy->load('goiThanhVien.coSo'), $request->user());
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return back()->with('thanh_cong', 'Đã hủy đăng ký.');
    }
}
