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
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NgayDacBietController extends Controller
{
    /**
     * Danh sách ngày đặc biệt / ngày lễ.
     * Mặc định lọc các ngày từ hôm nay trở đi, sắp xếp ngày tăng dần.
     */
    public function index(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        $homNay = now()->toDateString();
        $xemTatCa = $request->boolean('tat_ca');

        // Chỉ thấy ngày được phép xem (xem trait CoPhamViCoSo::scopeHienThiCho)
        $query = NgayDacBiet::query()->hienThiCho($user)->with('coSo:ma_co_so,ten_co_so');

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

        $danhSachNgay = $query->orderBy('ngay', 'asc')->orderBy('ma_co_so')->paginate(15)->withQueryString();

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

        $danhSachCoSo = $user->coSoDuocTaoKhuyenMai()->get();

        // OWNER chưa có cơ sở nào thì chưa có phạm vi để tạo ngày đặc biệt
        if ($user->isOwner() && $danhSachCoSo->isEmpty()) {
            return redirect()
                ->route('quan-tri.ngay-dac-biet.index')
                ->with('loi', 'Bạn chưa sở hữu cơ sở nào nên chưa thể tạo ngày đặc biệt.');
        }

        return view('quan-tri.ngay-dac-biet.create', compact('danhSachCoSo'));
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

        // Kiểm tra trùng LẠI trong transaction (khóa dòng): UNIQUE ở DB không chặn được
        // ngày chung trùng nhau vì ma_co_so là NULL.
        DB::transaction(function () use ($validated) {
            $maCoSo = isset($validated['ma_co_so']) ? (int) $validated['ma_co_so'] : null;

            if (NgayDacBiet::biTrung($validated['ngay'], $maCoSo, null, true)) {
                throw ValidationException::withMessages([
                    'ngay' => 'Ngày này đã được khai báo.',
                ]);
            }

            NgayDacBiet::create($validated);
        });

        return redirect()
            ->route('quan-tri.ngay-dac-biet.index')
            ->with('thanh_cong', "Thêm ngày đặc biệt '{$validated['ten_ngay']}' thành công.");
    }

    /**
     * Xem chi tiết thông tin ngày đặc biệt.
     */
    public function show(NgayDacBiet $ngayDacBiet): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if (! $user->coQuyenXemNgayDacBiet($ngayDacBiet)) {
            abort(403, 'Bạn không có quyền xem ngày đặc biệt này.');
        }

        $ngayDacBiet->load('coSo:ma_co_so,ten_co_so');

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

        $this->kiemTraQuyenSua($user, $ngayDacBiet);
        $ngayDacBiet->load('coSo:ma_co_so,ten_co_so');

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

        $this->kiemTraQuyenSua($user, $ngayDacBiet);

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

    /**
     * ADMIN sửa được tất cả. OWNER chỉ sửa ngày của cơ sở mình; ngày chung chỉ ADMIN sửa.
     * (Kiểm tra ở server cho cả sửa / xóa, không chỉ ẩn nút trên giao diện.)
     */
    private function kiemTraQuyenSua(NguoiDung $user, NgayDacBiet $ngayDacBiet): void
    {
        if ($user->coQuyenSuaNgayDacBiet($ngayDacBiet)) {
            return;
        }

        abort(403, $ngayDacBiet->laToanHeThong()
            ? 'Ngày đặc biệt chung chỉ quản trị viên được chỉnh sửa.'
            : 'Bạn không có quyền chỉnh sửa ngày đặc biệt của cơ sở này.');
    }
}
