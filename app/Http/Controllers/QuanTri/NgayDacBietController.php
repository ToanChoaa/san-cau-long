<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuanTri\StoreNgayDacBietRequest;
use App\Http\Requests\QuanTri\UpdateNgayDacBietRequest;
use App\Models\NgayDacBiet;
use App\Models\NguoiDung;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NgayDacBietController extends Controller
{
    /**
     * Danh sách ngày đặc biệt / ngày lễ.
     * Mặc định lọc các ngày từ hôm nay trở đi, sắp xếp ngày tăng dần.
     */
    public function index(Request $request): View
    {
        $homNay = now()->toDateString();
        $xemTatCa = $request->boolean('tat_ca');

        $query = NgayDacBiet::query();

        // Mặc định chỉ hiển thị từ hôm nay trở đi, trừ khi bấm xem tất cả
        if (! $xemTatCa) {
            $query->where('ngay', '>=', $homNay);
        }

        // Tìm kiếm theo từ khóa (tên ngày hoặc ngày YYYY-MM-DD)
        if ($request->filled('tu_khoa')) {
            $tuKhoa = trim($request->input('tu_khoa'));
            $query->where(function ($q) use ($tuKhoa) {
                $q->where('ten_ngay', 'like', "%{$tuKhoa}%")
                    ->orWhere('ngay', 'like', "%{$tuKhoa}%")
                    ->orWhere('ghi_chu', 'like', "%{$tuKhoa}%");
            });
        }

        // Lọc theo loại ngày (NGAY_LE / NGAY_DAC_BIET)
        if ($request->filled('loai_ngay')) {
            $query->where('loai_ngay', $request->input('loai_ngay'));
        }

        $danhSachNgay = $query->orderBy('ngay', 'asc')->paginate(15)->withQueryString();

        return view('quan-tri.ngay-dac-biet.index', compact('danhSachNgay', 'xemTatCa', 'homNay'));
    }

    /**
     * Hiển thị form khai báo ngày đặc biệt mới.
     */
    public function create(): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền thêm mới ngày đặc biệt.');
        }

        return view('quan-tri.ngay-dac-biet.create');
    }

    /**
     * Lưu ngày đặc biệt mới vào cơ sở dữ liệu.
     * MySQL sẽ tự điền ngay_tao theo DEFAULT CURRENT_TIMESTAMP.
     */
    public function store(StoreNgayDacBietRequest $request): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền thêm mới ngày đặc biệt.');
        }

        $validated = $request->validated();

        $validated['ap_dung_gia_ngay_le'] = $request->boolean('ap_dung_gia_ngay_le');
        $validated['dang_hoat_dong'] = $request->has('dang_hoat_dong')
            ? $request->boolean('dang_hoat_dong')
            : true;

        NgayDacBiet::create($validated);

        return redirect()
            ->route('quan-tri.ngay-dac-biet.index')
            ->with('thanh_cong', "Thêm ngày đặc biệt '{$validated['ten_ngay']}' thành công.");
    }

    /**
     * Xem chi tiết thông tin ngày đặc biệt.
     */
    public function show(NgayDacBiet $ngayDacBiet): View
    {
        return view('quan-tri.ngay-dac-biet.show', compact('ngayDacBiet'));
    }

    /**
     * Hiển thị form chỉnh sửa ngày đặc biệt.
     */
    public function edit(NgayDacBiet $ngayDacBiet): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền chỉnh sửa ngày đặc biệt.');
        }

        return view('quan-tri.ngay-dac-biet.edit', compact('ngayDacBiet'));
    }

    /**
     * Cập nhật thông tin ngày đặc biệt (không cho phép sửa ngày).
     */
    public function update(UpdateNgayDacBietRequest $request, NgayDacBiet $ngayDacBiet): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền chỉnh sửa ngày đặc biệt.');
        }

        $validated = $request->validated();

        $validated['ap_dung_gia_ngay_le'] = $request->boolean('ap_dung_gia_ngay_le');
        $validated['dang_hoat_dong'] = $request->boolean('dang_hoat_dong');

        $ngayDacBiet->update($validated);

        return redirect()
            ->route('quan-tri.ngay-dac-biet.index')
            ->with('thanh_cong', "Cập nhật ngày đặc biệt '{$ngayDacBiet->ten_ngay}' thành công.");
    }

    /**
     * Xóa / Ngừng hoạt động:
     * - Nếu ngày >= hôm nay: Cho phép xóa hẳn (bảng không có khóa ngoại trỏ tới).
     * - Nếu ngày đã qua (< hôm nay): Chỉ chuyển dang_hoat_dong sang false để lưu vết lịch sử.
     */
    public function destroy(NgayDacBiet $ngayDacBiet): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền xóa hoặc ngừng hoạt động ngày đặc biệt.');
        }

        $homNay = now()->toDateString();
        $chuoiNgay = $ngayDacBiet->getRawOriginal('ngay');

        if ($chuoiNgay >= $homNay) {
            $tenNgay = $ngayDacBiet->ten_ngay;
            $ngayDacBiet->delete();
            $thongBao = "Đã xóa ngày đặc biệt '{$tenNgay}'.";
        } else {
            $ngayDacBiet->dang_hoat_dong = false;
            $ngayDacBiet->save();
            $thongBao = "Ngày '{$ngayDacBiet->ten_ngay}' trong quá khứ đã được chuyển sang trạng thái Ngừng hoạt động để bảo toàn lịch sử.";
        }

        return redirect()
            ->route('quan-tri.ngay-dac-biet.index')
            ->with('thanh_cong', $thongBao);
    }
}
