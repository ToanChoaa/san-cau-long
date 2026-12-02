<?php

namespace App\Http\Controllers\QuanTri;

use App\Exceptions\DatSan\DatSanException;
use App\Http\Controllers\Controller;
use App\Http\Requests\DatSan\LichKhoaSanRequest;
use App\Models\LichKhoaSan;
use App\Models\NguoiDung;
use App\Models\San;
use App\Services\DatSan\LichKhoaSanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Lịch khóa sân (bảo trì, sự kiện). ADMIN / OWNER tạo và mở khóa; STAFF xem lịch của cơ sở mình.
 */
class LichKhoaSanController extends Controller
{
    public function index(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $danhSachCoSo = $user->coSoDuocQuanLy()->get();
        $maCoSos = $danhSachCoSo->pluck('ma_co_so');
        $maCoSoLoc = $request->filled('ma_co_so') ? (int) $request->input('ma_co_so') : null;

        $danhSachKhoa = LichKhoaSan::query()
            ->with('san.coSo')
            ->whereHas('san', fn ($q) => $q->whereIn('ma_co_so', $maCoSoLoc && $maCoSos->contains($maCoSoLoc) ? [$maCoSoLoc] : $maCoSos))
            ->when(! $request->boolean('tat_ca'), fn ($q) => $q->whereDate('ngay', '>=', now()->toDateString()))
            ->orderBy('ngay')
            ->orderBy('gio_bat_dau')
            ->paginate(20)
            ->withQueryString();

        $sans = $user->isAdmin() || $user->isOwner()
            ? San::with('coSo')->whereIn('ma_co_so', $maCoSos)->orderBy('ma_co_so')->orderBy('so_san')->get()
            : collect();

        return view('quan-tri.lich-khoa-san.index', compact('danhSachKhoa', 'danhSachCoSo', 'sans'));
    }

    public function store(LichKhoaSanRequest $request, LichKhoaSanService $service): RedirectResponse
    {
        $duLieu = $request->validated();
        $san = San::with('coSo')->findOrFail($duLieu['ma_san']);

        try {
            $service->khoa($san, $request->user(), $duLieu['ngay'], $duLieu['gio_bat_dau'], $duLieu['gio_ket_thuc'], $duLieu['ly_do']);
        } catch (DatSanException $e) {
            return back()->withInput()->with('loi', $e->getMessage());
        }

        return redirect()->route('quan-tri.lich-khoa-san.index')->with('thanh_cong', "Đã khóa {$san->ten_san} ngày ".date('d/m/Y', strtotime($duLieu['ngay'])).'.');
    }

    public function destroy(Request $request, LichKhoaSan $lichKhoa, LichKhoaSanService $service): RedirectResponse
    {
        try {
            $service->xoa($lichKhoa->load('san.coSo'), $request->user());
        } catch (DatSanException $e) {
            return back()->with('loi', $e->getMessage());
        }

        return back()->with('thanh_cong', 'Đã mở khóa sân.');
    }
}
