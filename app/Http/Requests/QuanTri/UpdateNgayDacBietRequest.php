<?php

namespace App\Http\Requests\QuanTri;

use App\Models\NgayDacBiet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateNgayDacBietRequest extends FormRequest
{
    /**
     * Xác định xem người dùng có quyền cập nhật ngày đặc biệt không.
     * Chỉ ADMIN và OWNER có quyền.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $ngay = $this->route('ngayDacBiet');

        // ADMIN: tất cả. OWNER: chỉ ngày của cơ sở mình (ngày chung chỉ được xem).
        return $user && $ngay instanceof NgayDacBiet && $user->coQuyenSuaNgayDacBiet($ngay);
    }

    /**
     * Các quy tắc xác thực dữ liệu khi chỉnh sửa.
     * Lưu ý: Không cho phép đổi trường ngay vì là khóa chính của bảng.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ten_ngay' => ['required', 'string', 'max:255'],
            'loai_ngay' => ['required', 'in:NGAY_LE,NGAY_DAC_BIET'],
            'ghi_chu' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Tên mô tả thuộc tính bằng tiếng Việt.
     */
    public function attributes(): array
    {
        return [
            'ten_ngay' => 'tên ngày lễ / ngày đặc biệt',
            'loai_ngay' => 'loại ngày',
            'ap_dung_gia_ngay_le' => 'áp dụng giá lễ',
            'ghi_chu' => 'ghi chú',
            'dang_hoat_dong' => 'trạng thái hoạt động',
        ];
    }

    /**
     * Thông báo lỗi tùy chỉnh bằng tiếng Việt.
     */
    public function messages(): array
    {
        return [
            'required' => ':Attribute không được để trống.',
            'max' => ':Attribute không được vượt quá :max ký tự.',
            'in' => ':Attribute được chọn không hợp lệ.',
        ];
    }
}
