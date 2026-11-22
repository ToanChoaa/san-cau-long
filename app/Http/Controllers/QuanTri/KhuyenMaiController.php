<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuanTri\StoreKhuyenMaiRequest;
use App\Http\Requests\QuanTri\UpdateKhuyenMaiRequest;
use App\Models\KhuyenMai;
use App\Models\NguoiDung;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KhuyenMaiController extends Controller
{
    /**
     * Danh sách khuyến mãi.
     */
    public function index(Request $request): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        // Chỉ thấy khuyến mãi được phép xem (xem KhuyenMai::scopeHienThiCho)
        $query = KhuyenMai::query()->hienThiCho($user)->with('coSo:ma_co_so,ten_co_so');

        // 1. Tìm kiếm theo từ khóa (mã code hoặc tên khuyến mãi)
        if ($request->filled('tu_khoa')) {
            $tuKhoa = trim($request->input('tu_khoa'));
            $query->where(function ($q) use ($tuKhoa) {
                $q->where('ma_code', 'like', "%{$tuKhoa}%")
                    ->orWhere('ten_khuyen_mai', 'like', "%{$tuKhoa}%");
            });
        }

        // 2. Lọc theo loại giảm
        if ($request->filled('loai_giam')) {
            $query->where('loai_giam', $request->input('loai_giam'));
        }

        // 3. Lọc theo đối tượng áp dụng
        if ($request->filled('ap_dung_cho')) {
            $query->where('ap_dung_cho', $request->input('ap_dung_cho'));
        }

        // 4. Lọc theo trạng thái hoạt động
        if ($request->filled('dang_hoat_dong')) {
            $query->where('dang_hoat_dong', (bool) $request->input('dang_hoat_dong'));
        }

        // Sắp xếp: Ưu tiên đang hoạt động, sau đó theo thời gian bắt đầu mới nhất
        $danhSachKhuyenMai = $query->orderByDesc('dang_hoat_dong')
            ->orderByDesc('tu_luc')
            ->paginate(15)
            ->withQueryString();

        return view('quan-tri.khuyen-mai.index', compact('danhSachKhuyenMai'));
    }

    /**
     * Hiển thị form tạo mới mã khuyến mãi.
     */
    public function create(): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền tạo khuyến mãi mới.');
        }

        $danhSachCoSo = $user->coSoDuocTaoKhuyenMai()->get();

        // OWNER chưa có cơ sở nào thì chưa có phạm vi để tạo khuyến mãi
        if ($user->isOwner() && $danhSachCoSo->isEmpty()) {
            return redirect()
                ->route('quan-tri.khuyen-mai.index')
                ->with('loi', 'Bạn chưa sở hữu cơ sở nào nên chưa thể tạo khuyến mãi.');
        }

        return view('quan-tri.khuyen-mai.create', compact('danhSachCoSo'));
    }

    /**
     * Lưu khuyến mãi mới vào cơ sở dữ liệu.
     */
    public function store(StoreKhuyenMaiRequest $request): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền tạo khuyến mãi mới.');
        }

        $validated = $request->validated();

        // Xác nhận so_luong_da_dung mặc định là 0, không nhận từ client
        $validated['so_luong_da_dung'] = 0;
        $validated['dang_hoat_dong'] = $request->has('dang_hoat_dong')
            ? $request->boolean('dang_hoat_dong')
            : true;

        if ($validated['loai_giam'] === KhuyenMai::LOAI_SO_TIEN) {
            $validated['giam_toi_da'] = null;
        }

        try {
            // Kiểm tra trùng mã LẠI trong transaction (khóa dòng) để 2 người tạo cùng lúc
            // không cùng lọt qua. (UNIQUE ở DB không chặn được mã toàn hệ thống vì NULL.)
            DB::transaction(function () use ($validated) {
                if (KhuyenMai::maBiTrung($validated['ma_code'], isset($validated['ma_co_so']) ? (int) $validated['ma_co_so'] : null, null, true)) {
                    throw ValidationException::withMessages([
                        'ma_code' => 'Mã khuyến mãi này đã được dùng. Hãy chọn mã khác.',
                    ]);
                }

                KhuyenMai::create($validated);
            });
        } catch (QueryException $e) {
            return back()
                ->withInput()
                ->with('loi', 'Không thể tạo khuyến mãi: Dữ liệu vi phạm quy định hợp lệ hoặc mã khuyến mãi đã bị trùng lặp.');
        }

        return redirect()
            ->route('quan-tri.khuyen-mai.index')
            ->with('thanh_cong', "Tạo mã khuyến mãi '{$validated['ma_code']}' thành công.");
    }

    /**
     * Xem thông tin chi tiết khuyến mãi và diễn giải quy tắc.
     */
    public function show(KhuyenMai $khuyenMai): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if (! $user->coQuyenXemKhuyenMai($khuyenMai)) {
            abort(403, 'Bạn không có quyền xem khuyến mãi này.');
        }

        $khuyenMai->load('coSo:ma_co_so,ten_co_so');

        return view('quan-tri.khuyen-mai.show', compact('khuyenMai'));
    }

    /**
     * Hiển thị form chỉnh sửa khuyến mãi.
     */
    public function edit(KhuyenMai $khuyenMai): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền chỉnh sửa khuyến mãi.');
        }

        $this->kiemTraQuyenSua($user, $khuyenMai);
        $khuyenMai->load('coSo:ma_co_so,ten_co_so');

        return view('quan-tri.khuyen-mai.edit', compact('khuyenMai'));
    }

    /**
     * Cập nhật thông tin khuyến mãi.
     */
    public function update(UpdateKhuyenMaiRequest $request, KhuyenMai $khuyenMai): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền chỉnh sửa khuyến mãi.');
        }

        $validated = $request->validated();

        // Xác nhận so_luong_da_dung không bị thay đổi bởi request
        unset($validated['so_luong_da_dung']);

        $validated['dang_hoat_dong'] = $request->boolean('dang_hoat_dong');

        if ($validated['loai_giam'] === KhuyenMai::LOAI_SO_TIEN) {
            $validated['giam_toi_da'] = null;
        }

        try {
            $khuyenMai->update($validated);
        } catch (QueryException $e) {
            return back()
                ->withInput()
                ->with('loi', 'Không thể cập nhật khuyến mãi: Dữ liệu vi phạm ràng buộc kiểm tra của hệ thống.');
        }

        return redirect()
            ->route('quan-tri.khuyen-mai.index')
            ->with('thanh_cong', "Cập nhật mã khuyến mãi '{$khuyenMai->ma_code}' thành công.");
    }

    /**
     * Bật/tắt trạng thái hoạt động (Ngừng hoạt động / Kích hoạt lại).
     * Tuyệt đối không xóa cứng bản ghi vì được tham chiếu bởi don_dat_san.
     */
    public function destroy(KhuyenMai $khuyenMai): RedirectResponse
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        if ($user->isStaff()) {
            abort(403, 'Bạn không có quyền thay đổi trạng thái khuyến mãi.');
        }

        $this->kiemTraQuyenSua($user, $khuyenMai);

        $khuyenMai->dang_hoat_dong = ! $khuyenMai->dang_hoat_dong;
        $khuyenMai->save();

        $thongBao = $khuyenMai->dang_hoat_dong
            ? "Đã kích hoạt lại mã khuyến mãi '{$khuyenMai->ma_code}'."
            : "Đã ngừng hoạt động mã khuyến mãi '{$khuyenMai->ma_code}'.";

        return redirect()
            ->route('quan-tri.khuyen-mai.index')
            ->with('thanh_cong', $thongBao);
    }

    /**
     * ADMIN sửa được tất cả. OWNER chỉ sửa khuyến mãi của cơ sở mình;
     * khuyến mãi toàn hệ thống chỉ ADMIN sửa.
     * (Kiểm tra ở server cho cả sửa / tắt, không chỉ ẩn nút trên giao diện.)
     */
    private function kiemTraQuyenSua(NguoiDung $user, KhuyenMai $khuyenMai): void
    {
        if ($user->coQuyenSuaKhuyenMai($khuyenMai)) {
            return;
        }

        abort(403, $khuyenMai->laToanHeThong()
            ? 'Khuyến mãi toàn hệ thống chỉ quản trị viên được chỉnh sửa.'
            : 'Bạn không có quyền chỉnh sửa khuyến mãi của cơ sở này.');
    }
}
