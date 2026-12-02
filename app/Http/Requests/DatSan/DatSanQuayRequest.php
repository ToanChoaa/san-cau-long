<?php

namespace App\Http\Requests\DatSan;

use App\Services\DatSan\DatSanService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Nhân viên đặt sân tại quầy cho khách (gọi điện hoặc đến trực tiếp).
 */
class DatSanQuayRequest extends FormRequest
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
            'ma_co_so' => ['required', 'integer', 'exists:co_so_san,ma_co_so'],
            'ngay' => ['required', 'date_format:Y-m-d'],
            'o' => ['required', 'array', 'min:1', 'max:68'],
            'o.*' => ['required', 'string', 'regex:/^\d+\|\d{2}:(00|30)$/'],
            'so_dien_thoai' => ['required', 'string', 'max:20'],
            'ho_ten' => ['nullable', 'string', 'max:150'],
            'kieu_giu_cho' => ['required', Rule::in([DatSanService::GIU_CHO_15_PHUT, DatSanService::GIU_CHO_DEN_GIO_CHOI])],
            'ma_khuyen_mai' => ['nullable', 'string', 'max:50'],
            'ghi_chu' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'o.required' => 'Bạn chưa chọn ô giờ nào.',
            'o.min' => 'Bạn chưa chọn ô giờ nào.',
            'o.*.regex' => 'Ô giờ được chọn không hợp lệ.',
            'so_dien_thoai.required' => 'Vui lòng nhập số điện thoại khách.',
            'kieu_giu_cho.in' => 'Kiểu giữ chỗ không hợp lệ.',
        ];
    }
}
