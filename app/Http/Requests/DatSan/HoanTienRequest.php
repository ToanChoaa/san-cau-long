<?php

namespace App\Http\Requests\DatSan;

use App\Services\DatSan\XacNhanThanhToanService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Nhân viên ghi nhận đã chuyển tiền hoàn lại cho khách (đơn hủy / hết hạn).
 * Giới hạn số tiền và quyền theo cơ sở do HoanTienService kiểm tra.
 */
class HoanTienRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isQuanTri();
    }

    protected function prepareForValidation(): void
    {
        $soTien = $this->input('so_tien');
        if (is_string($soTien)) {
            $this->merge(['so_tien' => str_replace(['.', ',', ' '], '', $soTien)]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'so_tien' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'phuong_thuc' => ['required', Rule::in([XacNhanThanhToanService::TIEN_MAT, XacNhanThanhToanService::CHUYEN_KHOAN])],
            'ma_giao_dich' => ['nullable', 'string', 'max:100'],
            'tai_khoan_nhan' => ['nullable', 'string', 'max:255'],
            'ghi_chu' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'so_tien.required' => 'Vui lòng nhập số tiền đã hoàn.',
            'so_tien.numeric' => 'Số tiền phải là số.',
            'so_tien.gt' => 'Số tiền hoàn phải lớn hơn 0.',
            'phuong_thuc.in' => 'Phương thức hoàn tiền không hợp lệ.',
        ];
    }
}
