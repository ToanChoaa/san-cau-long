<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Http\Requests\ThanhVien\GoiThanhVienRequest;
use App\Models\GoiThanhVien;
use App\Models\NguoiDung;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Gói thành viên của từng cơ sở. ADMIN: mọi cơ sở; OWNER: cơ sở mình; STAFF: chỉ xem cơ sở mình.
 */
class GoiThanhVienController extends Controller
{
    public function index(): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $danhSachCoSo = $user->coSoDuocQuanLy()->get();
        $danhSachGoi = GoiThanhVien::with('coSo')
            ->whereIn('ma_co_so', $danhSachCoSo->pluck('ma_co_so'))
            ->withCount(['dangKyThanhViens as so_dang_hoat_dong' => fn ($q) => $q->where('trang_thai', 'HOAT_DONG')])
            ->orderBy('ma_co_so')
            ->orderBy('ten_goi')
            ->get();

        return view('quan-tri.goi-thanh-vien.index', compact('danhSachGoi', 'danhSachCoSo'));
    }

    public function store(GoiThanhVienRequest $request): RedirectResponse
    {
        GoiThanhVien::create($request->validated() + ['dang_hoat_dong' => true]);

        return redirect()->route('quan-tri.goi-thanh-vien.index')->with('thanh_cong', 'Đã tạo gói thành viên.');
    }

    public function edit(GoiThanhVien $goiThanhVien): View
    {
        $this->kiemTraQuyenSua($goiThanhVien);

        return view('quan-tri.goi-thanh-vien.edit', ['goi' => $goiThanhVien->load('coSo')]);
    }

    public function update(GoiThanhVienRequest $request, GoiThanhVien $goiThanhVien): RedirectResponse
    {
        $this->kiemTraQuyenSua($goiThanhVien);

        // Đổi phí chỉ áp cho đăng ký mới; đăng ký cũ đã chốt muc_phi_da_chot.
        $goiThanhVien->update($request->validated());

        return redirect()->route('quan-tri.goi-thanh-vien.index')->with('thanh_cong', "Đã cập nhật gói {$goiThanhVien->ten_goi}.");
    }

    /** Bật / tắt nhận đăng ký mới (gói đang hiệu lực của khách vẫn giữ nguyên). */
    public function doiTrangThai(Request $request, GoiThanhVien $goiThanhVien): RedirectResponse
    {
        $this->kiemTraQuyenSua($goiThanhVien);

        $goiThanhVien->update(['dang_hoat_dong' => ! $goiThanhVien->dang_hoat_dong]);

        return back()->with('thanh_cong', $goiThanhVien->dang_hoat_dong ? 'Đã mở lại đăng ký gói.' : 'Đã ngừng nhận đăng ký gói.');
    }

    private function kiemTraQuyenSua(GoiThanhVien $goi): void
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if (! ($user->isAdmin() || ($user->isOwner() && $goi->coSo && $user->coQuyenTrenCoSo($goi->coSo)))) {
            abort(403, 'Bạn không có quyền sửa gói của cơ sở này.');
        }
    }
}
