<?php

namespace App\Http\Requests\ThanhVien;

use App\Services\DatSan\XacNhanThanhToanService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Nhân viên xác nhận đã thu ĐỦ phí gói thành viên (số tiền lấy theo đăng ký, không nhập tay).
 */
class XacNhanPhiThanhVienRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isQuanTri();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'phuong_thuc' => ['required', Rule::in([XacNhanThanhToanService::TIEN_MAT, XacNhanThanhToanService::CHUYEN_KHOAN])],
            'ma_giao_dich' => ['nullable', 'string', 'max:100'],
        ];
    }
}
