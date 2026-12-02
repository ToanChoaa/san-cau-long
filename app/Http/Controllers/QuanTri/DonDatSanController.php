<?php

namespace App\Http\Controllers\QuanTri;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Http\Requests\DatSan\HoanTienRequest;
use App\Http\Requests\DatSan\HuyDonRequest;
use App\Http\Requests\DatSan\XacNhanThanhToanRequest;
use App\Models\CoSoSan;
use App\Models\DonDatSan;
use App\Models\NguoiDung;
use App\Services\DatSan\HoanTienService;
use App\Services\DatSan\HuyDonService;
use App\Services\DatSan\TrangThaiDonService;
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
            ->withSum(['thanhToans as da_tra' => fn ($q) => $q->where('trang_thai', 'DA_THANH_TOAN')], 'so_tien')
            ->withSum('hoanTiens as da_hoan', 'so_tien');

        if ($request->input('trang_thai') === 'CHO_HOAN') {
            // Đơn hủy / hết hạn mà tiền đã thu > tiền đã hoàn
            $query->whereIn('trang_thai', ['DA_HUY', 'HET_HAN'])
                ->whereRaw("(SELECT COALESCE(SUM(tt.so_tien), 0) FROM thanh_toan tt WHERE tt.ma_don_dat = don_dat_san.ma_don_dat AND tt.trang_thai = 'DA_THANH_TOAN')
                    > (SELECT COALESCE(SUM(ht.so_tien), 0) FROM hoan_tien ht WHERE ht.ma_don_dat = don_dat_san.ma_don_dat)");
        } elseif ($request->filled('trang_thai')) {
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

        $don->load(['khachHang', 'nhanVienTao', 'khuyenMai', 'chiTietDatSans.san.coSo', 'thanhToans.nguoiXacNhan', 'hoanTiens.nguoiThucHien']);
        $daTra = $don->soTienDaTra();
        $conLai = $don->soTienConLai();
        $quaHan = $don->daQuaHanGiuCho();
        $daHoan = $don->soTienDaHoan();
        $phaiHoan = $don->soTienPhaiHoan();
        $cocToiThieu = XacNhanThanhToanService::tienCocToiThieu($don);

        return view('quan-tri.don-dat-san.show', compact('don', 'daTra', 'conLai', 'quaHan', 'daHoan', 'phaiHoan', 'cocToiThieu'));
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

    /** Khách chuyển khoản sau khi đơn đã hủy / hết hạn: ghi lại để hoàn tiền (không khôi phục đơn). */
    public function ghiNhanTienSauHuy(XacNhanThanhToanRequest $request, DonDatSan $don, XacNhanThanhToanService $service): RedirectResponse
    {
        $this->kiemTraQuyen($don);
        $duLieu = $request->validated();

        try {
            $service->ghiNhanTienSauKhiHuy($don, $request->user(), (float) $duLieu['so_tien'], $duLieu['phuong_thuc'], $duLieu['ma_giao_dich'] ?? null);
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()
            ->route('quan-tri.don-dat-san.show', $don)
            ->with('thanh_cong', 'Đã ghi nhận tiền khách chuyển. Khoản này cần được hoàn lại cho khách.');
    }

    public function hoanTien(HoanTienRequest $request, DonDatSan $don, HoanTienService $service): RedirectResponse
    {
        $this->kiemTraQuyen($don);
        $duLieu = $request->validated();

        try {
            $service->hoan(
                $don,
                $request->user(),
                (float) $duLieu['so_tien'],
                $duLieu['phuong_thuc'],
                $duLieu['ma_giao_dich'] ?? null,
                $duLieu['tai_khoan_nhan'] ?? null,
                $duLieu['ghi_chu'] ?? null,
            );
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()
            ->route('quan-tri.don-dat-san.show', $don)
            ->with('thanh_cong', 'Đã ghi nhận hoàn '.number_format((float) $duLieu['so_tien'], 0, ',', '.').' đ cho khách.');
    }

    /** Khách đến sân: DA_XAC_NHAN -> DA_NHAN_SAN. */
    public function nhanSan(Request $request, DonDatSan $don, TrangThaiDonService $service): RedirectResponse
    {
        $this->kiemTraQuyen($don);

        try {
            $service->nhanSan($don, $request->user());
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return redirect()->route('quan-tri.don-dat-san.show', $don)->with('thanh_cong', 'Khách đã nhận sân.');
    }

    /** Kết thúc giờ chơi: DA_NHAN_SAN -> HOAN_THANH (phải thu đủ tiền trước). */
    public function hoanThanh(Request $request, DonDatSan $don, TrangThaiDonService $service): RedirectResponse
    {
        $this->kiemTraQuyen($don);

        try {
            $service->hoanThanh($don, $request->user());
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return redirect()->route('quan-tri.don-dat-san.show', $don)->with('thanh_cong', 'Đơn đã hoàn thành.');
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
