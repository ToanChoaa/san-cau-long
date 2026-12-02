<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\NguoiDung;
use App\Models\VaiTro;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Nhân viên xác nhận số điện thoại của khách thay cho OTP (đã chốt).
 *
 * - "Chờ kích hoạt": khách đăng ký bằng số điện thoại đã được tạo tại quầy (CHUA_KICH_HOAT,
 *   đã đặt mật khẩu). Nhân viên gọi lại số đó / gặp khách tại quầy rồi mới kích hoạt,
 *   để người khác không chiếm được tài khoản và lịch sử đơn.
 * - "Chưa xác minh": tài khoản đăng ký mới (đang dùng được) nhưng chưa ai xác minh số điện thoại.
 */
class XacNhanTaiKhoanController extends Controller
{
    public function index(Request $request): View
    {
        $loai = $request->input('loai') === 'chua-xac-minh' ? 'chua-xac-minh' : 'cho-kich-hoat';

        $query = $this->khachHang()
            ->when($loai === 'cho-kich-hoat', fn ($q) => $q->where('trang_thai', 'CHUA_KICH_HOAT')->whereNotNull('mat_khau_hash'))
            ->when($loai === 'chua-xac-minh', fn ($q) => $q->where('trang_thai', 'ACTIVE')->where('da_xac_thuc_dien_thoai', false));

        if ($request->filled('tu_khoa')) {
            $tuKhoa = trim($request->input('tu_khoa'));
            $query->where(fn ($q) => $q->where('so_dien_thoai', 'like', "%{$tuKhoa}%")->orWhere('ho_ten', 'like', "%{$tuKhoa}%"));
        }

        $danhSach = $query->orderByDesc('ngay_cap_nhat')->paginate(20)->withQueryString();
        $soChoKichHoat = $this->khachHang()->where('trang_thai', 'CHUA_KICH_HOAT')->whereNotNull('mat_khau_hash')->count();

        return view('quan-tri.xac-nhan-tai-khoan.index', compact('danhSach', 'loai', 'soChoKichHoat'));
    }

    /** Đã gọi xác nhận đúng chủ số điện thoại => kích hoạt + đánh dấu đã xác minh. */
    public function xacNhan(NguoiDung $nguoiDung): RedirectResponse
    {
        $this->chiKhachHang($nguoiDung);

        if ($nguoiDung->trang_thai === 'CHUA_KICH_HOAT' && $nguoiDung->mat_khau_hash === null) {
            return back()->with('loi', 'Khách chưa đăng ký mật khẩu, chưa thể kích hoạt.');
        }

        if (! in_array($nguoiDung->trang_thai, ['CHUA_KICH_HOAT', 'ACTIVE'], true)) {
            return back()->with('loi', 'Tài khoản đang bị khóa hoặc đã xóa.');
        }

        $nguoiDung->forceFill(['trang_thai' => 'ACTIVE', 'da_xac_thuc_dien_thoai' => true])->save();

        return back()->with('thanh_cong', "Đã xác nhận tài khoản {$nguoiDung->ho_ten} ({$nguoiDung->so_dien_thoai}).");
    }

    /**
     * Không đúng chủ số điện thoại => xóa thông tin đăng ký (email, mật khẩu),
     * tài khoản quay về dạng tạo tại quầy, lịch sử đơn giữ nguyên.
     */
    public function tuChoi(NguoiDung $nguoiDung): RedirectResponse
    {
        $this->chiKhachHang($nguoiDung);

        if ($nguoiDung->trang_thai !== 'CHUA_KICH_HOAT') {
            return back()->with('loi', 'Chỉ từ chối được yêu cầu đang chờ kích hoạt.');
        }

        $nguoiDung->forceFill(['email' => null, 'mat_khau_hash' => null])->save();

        return back()->with('thanh_cong', "Đã từ chối yêu cầu kích hoạt số {$nguoiDung->so_dien_thoai}.");
    }

    private function khachHang(): Builder
    {
        return NguoiDung::query()->whereHas('vaiTro', fn ($q) => $q->where('ma_code', VaiTro::CUSTOMER));
    }

    private function chiKhachHang(NguoiDung $nguoiDung): void
    {
        if (! $nguoiDung->isCustomer()) {
            abort(404);
        }
    }
}
