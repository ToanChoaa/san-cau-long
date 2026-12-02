<?php

namespace App\Http\Requests\ThanhVien;

use App\Models\GoiThanhVien;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Đăng ký gói thành viên. Khách tự đăng ký: chỉ ma_goi + so_thang.
 * Nhân viên đăng ký hộ tại quầy: thêm so_dien_thoai (+ ho_ten nếu khách mới).
 */
class DangKyThanhVienRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $taiQuay = (bool) $this->user()?->isQuanTri();

        return array_merge([
            'ma_goi' => ['required', 'integer', 'exists:goi_thanh_vien,ma_goi'],
            'so_thang' => ['required', 'integer', 'min:'.GoiThanhVien::SO_THANG_TOI_THIEU, 'max:'.GoiThanhVien::SO_THANG_TOI_DA],
        ], $taiQuay ? [
            'so_dien_thoai' => ['required', 'string', 'max:20'],
            'ho_ten' => ['nullable', 'string', 'max:150'],
        ] : []);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ma_goi.required' => 'Vui lòng chọn gói.',
            'so_thang.min' => 'Gói thành viên tối thiểu 1 tháng.',
            'so_thang.max' => 'Mỗi lần đăng ký tối đa 12 tháng.',
            'so_dien_thoai.required' => 'Vui lòng nhập số điện thoại khách.',
        ];
    }
}
