<?php

namespace App\Http\Controllers\QuanTri;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ThanhVien\DangKyThanhVienRequest;
use App\Http\Requests\ThanhVien\XacNhanPhiThanhVienRequest;
use App\Models\DangKyThanhVien;
use App\Models\GoiThanhVien;
use App\Models\NguoiDung;
use App\Services\DatSan\KhachTaiQuayService;
use App\Services\DatSan\ThanhVienService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Đăng ký thành viên: nhân viên đăng ký hộ tại quầy, xác nhận đã thu phí để kích hoạt, hủy đăng ký chờ.
 */
class DangKyThanhVienController extends Controller
{
    public function index(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $maCoSos = $user->coSoDuocQuanLy()->pluck('ma_co_so');
        $danhSachGoi = GoiThanhVien::with('coSo')->whereIn('ma_co_so', $maCoSos)->where('dang_hoat_dong', true)->orderBy('ten_goi')->get();
        $trangThai = $request->input('trang_thai', 'CHO_THANH_TOAN');

        $danhSachDangKy = DangKyThanhVien::query()
            ->with(['khachHang', 'goiThanhVien.coSo'])
            ->whereHas('goiThanhVien', fn ($q) => $q->whereIn('ma_co_so', $maCoSos))
            ->when($trangThai !== 'TAT_CA', fn ($q) => $q->where('trang_thai', $trangThai))
            ->when($request->filled('tu_khoa'), function ($q) use ($request) {
                $tuKhoa = trim($request->input('tu_khoa'));
                $q->whereHas('khachHang', fn ($k) => $k->where('so_dien_thoai', 'like', "%{$tuKhoa}%")->orWhere('ho_ten', 'like', "%{$tuKhoa}%"));
            })
            ->orderByDesc('ma_dang_ky')
            ->paginate(20)
            ->withQueryString();

        return view('quan-tri.dang-ky-thanh-vien.index', compact('danhSachDangKy', 'danhSachGoi', 'trangThai'));
    }

    public function store(DangKyThanhVienRequest $request, KhachTaiQuayService $khachTaiQuay, ThanhVienService $service): RedirectResponse
    {
        $duLieu = $request->validated();

        try {
            $khach = $khachTaiQuay->timHoacTao($duLieu['so_dien_thoai'], $duLieu['ho_ten'] ?? '', $request->user());
            $service->dangKy($khach, GoiThanhVien::with('coSo')->findOrFail($duLieu['ma_goi']), (int) $duLieu['so_thang'], $request->user());
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()->route('quan-tri.dang-ky-thanh-vien.index')->with('thanh_cong', "Đã đăng ký gói cho {$khach->ho_ten}. Thu phí rồi bấm xác nhận để kích hoạt.");
    }

    public function xacNhan(XacNhanPhiThanhVienRequest $request, DangKyThanhVien $dangKy, ThanhVienService $service): RedirectResponse
    {
        try {
            $dangKy = $service->xacNhanThanhToan($dangKy->load('goiThanhVien.coSo'), $request->user(), $request->validated('phuong_thuc'), $request->validated('ma_giao_dich'));
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return back()->with('thanh_cong', 'Đã kích hoạt gói từ '.$dangKy->tu_ngay->format('d/m/Y').' đến '.$dangKy->den_ngay->format('d/m/Y').'.');
    }

    public function huy(Request $request, DangKyThanhVien $dangKy, ThanhVienService $service): RedirectResponse
    {
        try {
            $service->huy($dangKy->load('goiThanhVien.coSo'), $request->user());
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return back()->with('thanh_cong', 'Đã hủy đăng ký.');
    }
}
