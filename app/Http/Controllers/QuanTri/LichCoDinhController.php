<?php

namespace App\Http\Controllers\QuanTri;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Http\Requests\DatSan\LichCoDinhRequest;
use App\Models\LichDatCoDinh;
use App\Models\NguoiDung;
use App\Models\San;
use App\Services\DatSan\KhachTaiQuayService;
use App\Services\DatSan\LichCoDinhService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Lịch đặt cố định hàng tuần (đóng tiền theo tháng). ADMIN / OWNER / STAFF của cơ sở.
 */
class LichCoDinhController extends Controller
{
    public function index(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $maCoSos = $user->coSoDuocQuanLy()->pluck('ma_co_so');
        $sans = San::with('coSo')->whereIn('ma_co_so', $maCoSos)->where('trang_thai', San::TRANG_THAI_HOAT_DONG)->orderBy('ma_co_so')->orderBy('so_san')->get();

        $danhSachLich = LichDatCoDinh::query()
            ->with(['khachHang', 'san.coSo', 'donThangs' => fn ($q) => $q->orderByDesc('ky_lich_co_dinh')])
            ->whereHas('san', fn ($q) => $q->whereIn('ma_co_so', $maCoSos))
            ->when($request->input('trang_thai', 'DANG_CHAY') === 'DANG_CHAY', fn ($q) => $q->whereIn('trang_thai', ['CHO_THANH_TOAN', 'HOAT_DONG']))
            ->orderByDesc('ma_lich_co_dinh')
            ->paginate(20)
            ->withQueryString();

        return view('quan-tri.lich-co-dinh.index', compact('danhSachLich', 'sans'));
    }

    public function store(LichCoDinhRequest $request, KhachTaiQuayService $khachTaiQuay, LichCoDinhService $service): RedirectResponse
    {
        $duLieu = $request->validated();

        try {
            $khach = $khachTaiQuay->timHoacTao($duLieu['so_dien_thoai'], $duLieu['ho_ten'] ?? '', $request->user());
            $ketQua = $service->tao(
                $khach,
                San::with('coSo')->findOrFail($duLieu['ma_san']),
                $duLieu['cac_thu'],
                $duLieu['gio_bat_dau'],
                $duLieu['gio_ket_thuc'],
                $duLieu['tu_ngay'],
                $request->user(),
                $duLieu['kieu_giu_cho'],
                $duLieu['ma_khuyen_mai'] ?? null,
            );
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        $thongBao = 'Đã tạo lịch cố định và đơn tháng '.$ketQua['don']->ky_lich_co_dinh->format('m/Y').' ('.$ketQua['don']->chiTietDatSans->count().' buổi). Thu tiền (cọc tối thiểu 50%) để chốt.';
        if ($ketQua['boQua'] !== []) {
            $thongBao .= ' Bỏ qua: '.implode(', ', $ketQua['boQua']).'.';
        }

        return redirect()->route('quan-tri.don-dat-san.show', $ketQua['don'])->with('thanh_cong', $thongBao);
    }

    public function dung(Request $request, LichDatCoDinh $lichCoDinh, LichCoDinhService $service): RedirectResponse
    {
        $request->validate(['ly_do' => ['required', 'string', 'max:500']], ['ly_do.required' => 'Vui lòng nhập lý do dừng lịch.']);

        try {
            $service->dung($lichCoDinh, $request->user(), $request->input('ly_do'));
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return back()->with('thanh_cong', 'Đã dừng lịch cố định. Các tháng đã đóng tiền vẫn giữ nguyên.');
    }
}
