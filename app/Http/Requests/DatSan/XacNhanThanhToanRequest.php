<?php

namespace App\Http\Requests\DatSan;

use App\Services\DatSan\XacNhanThanhToanService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Nhân viên nhập số tiền THỰC NHẬN (có thể là tiền cọc, nhỏ hơn tổng tiền).
 * Quyền theo cơ sở và trạng thái đơn do XacNhanThanhToanService kiểm tra.
 */
class XacNhanThanhToanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isQuanTri();
    }

    protected function prepareForValidation(): void
    {
        $soTien = $this->input('so_tien');
        if (is_string($soTien)) {
            // Cho phép nhập "50.000" hoặc "50,000"
            $this->merge(['so_tien' => str_replace(['.', ',', ' '], '', $soTien)]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'so_tien' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'phuong_thuc' => ['required', Rule::in([XacNhanThanhToanService::TIEN_MAT, XacNhanThanhToanService::CHUYEN_KHOAN])],
            'ma_giao_dich' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'so_tien.required' => 'Vui lòng nhập số tiền đã nhận.',
            'so_tien.numeric' => 'Số tiền phải là số.',
            'phuong_thuc.in' => 'Phương thức thanh toán không hợp lệ.',
        ];
    }
}
