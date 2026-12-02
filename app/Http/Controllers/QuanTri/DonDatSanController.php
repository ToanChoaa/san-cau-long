<?php

namespace App\Http\Controllers\QuanTri;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Http\Requests\DatSan\HuyDonRequest;
use App\Http\Requests\DatSan\XacNhanThanhToanRequest;
use App\Models\CoSoSan;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Services\DatSan\HuyDonService;
use App\Services\DatSan\XacNhanThanhToanService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Nhân viên / chủ sân / admin xem đơn đặt sân, xác nhận đã nhận tiền (kể cả tiền cọc) và hủy đơn.
 * ADMIN: mọi cơ sở; OWNER: cơ sở mình sở hữu; STAFF: đúng cơ sở được gắn.
 */
class DonDatSanController extends Controller
{
    public function index(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $query = $this->donDuocQuanLy($user)
            ->with(['khachHang', 'chiTietDatSans.san'])
            ->withSum(['thanhToans as da_tra' => fn ($q) => $q->where('trang_thai', 'DA_THANH_TOAN')], 'so_tien');

        if ($request->filled('trang_thai')) {
            $query->where('trang_thai', $request->input('trang_thai'));
        }

        if ($request->filled('ngay')) {
            $query->whereHas('chiTietDatSans', fn ($q) => $q->whereDate('ngay_choi', $request->input('ngay')));
        }

        if ($request->filled('tu_khoa')) {
            $tuKhoa = trim($request->input('tu_khoa'));
            $query->where(function ($q) use ($tuKhoa) {
                $q->where('ma_don_code', 'like', "%{$tuKhoa}%")
                    ->orWhereHas('khachHang', fn ($k) => $k->where('so_dien_thoai', 'like', "%{$tuKhoa}%")->orWhere('ho_ten', 'like', "%{$tuKhoa}%"));
            });
        }

        $danhSachDon = $query->orderByDesc('ma_don_dat')->paginate(15)->withQueryString();

        return view('quan-tri.don-dat-san.index', compact('danhSachDon'));
    }

    public function show(DonDatSan $don): View
    {
        $this->kiemTraQuyen($don);

        $don->load(['khachHang', 'nhanVienTao', 'khuyenMai', 'chiTietDatSans.san.coSo', 'thanhToans.nguoiXacNhan']);
        $daTra = $don->soTienDaTra();
        $conLai = $don->soTienConLai();
        $quaHan = $don->daQuaHanGiuCho();

        return view('quan-tri.don-dat-san.show', compact('don', 'daTra', 'conLai', 'quaHan'));
    }

    public function xacNhanThanhToan(XacNhanThanhToanRequest $request, DonDatSan $don, XacNhanThanhToanService $service): RedirectResponse
    {
        $this->kiemTraQuyen($don);
        $duLieu = $request->validated();

        try {
            $service->xacNhan($don, $request->user(), (float) $duLieu['so_tien'], $duLieu['phuong_thuc'], $duLieu['ma_giao_dich'] ?? null);
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()
            ->route('quan-tri.don-dat-san.show', $don)
            ->with('thanh_cong', 'Đã ghi nhận '.number_format((float) $duLieu['so_tien'], 0, ',', '.').' đ cho đơn '.$don->ma_don_code.'.');
    }

    public function huy(HuyDonRequest $request, DonDatSan $don, HuyDonService $huyDon): RedirectResponse
    {
        $this->kiemTraQuyen($don);

        try {
            $huyDon->huy($don, $request->user(), $request->validated('ly_do_huy'));
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return redirect()
            ->route('quan-tri.don-dat-san.show', $don)
            ->with('thanh_cong', 'Đã hủy đơn '.$don->ma_don_code.'. Tiền đã thu (nếu có) vẫn được lưu.');
    }

    /** Đơn thuộc các cơ sở người dùng được quản lý. */
    private function donDuocQuanLy(NguoiDung $user): Builder
    {
        $query = DonDatSan::query();

        if ($user->isAdmin()) {
            return $query;
        }

        $maCoSos = $user->isOwner()
            ? CoSoSan::where('ma_chu_san', $user->ma_nguoi_dung)->pluck('ma_co_so')
            : collect([$user->ma_co_so])->filter();

        return $query->whereHas('chiTietDatSans.san', fn ($q) => $q->whereIn('ma_co_so', $maCoSos));
    }

    private function kiemTraQuyen(DonDatSan $don): void
    {
        /** @var NguoiDung $user */
        $user = Auth::user();
        $coSo = $don->coSo();

        if (! $coSo || ! $user->coQuyenTrenCoSo($coSo)) {
            abort(403, 'Bạn không có quyền xem đơn của cơ sở này.');
        }
    }
}
