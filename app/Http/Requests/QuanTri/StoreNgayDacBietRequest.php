<?php

namespace App\Http\Requests\QuanTri;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNgayDacBietRequest extends FormRequest
{
    /**
     * Xác định xem người dùng có quyền thêm ngày đặc biệt không.
     * Chỉ ADMIN và OWNER có quyền.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        return $user && ($user->isAdmin() || $user->isOwner());
    }

    /**
     * Các quy tắc xác thực dữ liệu khi thêm mới.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ngay' => [
                'required',
                'date_format:Y-m-d',
                Rule::unique('ngay_dac_biet', 'ngay'),
            ],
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
            'ngay' => 'ngày đặc biệt',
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
            'date_format' => ':Attribute phải đúng định dạng ngày Năm-Tháng-Ngày (YYYY-MM-DD).',
            'in' => ':Attribute được chọn không hợp lệ.',
            'ngay.unique' => 'Ngày này đã được khai báo trong hệ thống.',
        ];
    }
}
