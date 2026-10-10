<?php

namespace App\Http\Requests\QuanTri;

use App\Models\BangGiaSan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBangGiaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Chuẩn hóa dữ liệu trước khi validate.
     */
    protected function prepareForValidation(): void
    {
        $giaMoiGio = $this->input('gia_moi_gio');
        if (is_string($giaMoiGio)) {
            // Loại bỏ dấu chấm ngăn cách hàng nghìn nếu có
            $giaMoiGio = str_replace('.', '', $giaMoiGio);
            $giaMoiGio = str_replace(',', '.', $giaMoiGio);
        }

        $this->merge([
            'gia_moi_gio' => $giaMoiGio,
            'tu_ngay' => $this->filled('tu_ngay') ? $this->input('tu_ngay') : null,
            'den_ngay' => $this->filled('den_ngay') ? $this->input('den_ngay') : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'loai_ngay' => ['required', Rule::in(array_keys(BangGiaSan::DANH_SACH_LOAI_NGAY))],
            'loai_khach' => ['required', Rule::in(array_keys(BangGiaSan::DANH_SACH_LOAI_KHACH))],
            'gio_bat_dau' => ['required', 'date_format:H:i', 'regex:/^[0-2][0-9]:(00|30)$/'],
            'gio_ket_thuc' => ['required', 'date_format:H:i', 'regex:/^[0-2][0-9]:(00|30)$/', 'after:gio_bat_dau'],
            'gia_moi_gio' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'tu_ngay' => ['nullable', 'date'],
            'den_ngay' => ['nullable', 'date', 'after_or_equal:tu_ngay'],
            'dang_hoat_dong' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Tên các thuộc tính bằng tiếng Việt.
     */
    public function attributes(): array
    {
        return [
            'loai_ngay' => 'loại ngày',
            'loai_khach' => 'loại khách',
            'gio_bat_dau' => 'giờ bắt đầu',
            'gio_ket_thuc' => 'giờ kết thúc',
            'gia_moi_gio' => 'giá mỗi giờ',
            'tu_ngay' => 'ngày bắt đầu hiệu lực',
            'den_ngay' => 'ngày kết thúc hiệu lực',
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
            'in' => ':Attribute không hợp lệ.',
            'date_format' => ':Attribute phải đúng định dạng giờ:phút (HH:mm).',
            'regex' => ':Attribute phải làm tròn theo mốc 00 hoặc 30 phút (ví dụ 06:00 hoặc 06:30).',
            'after' => ':Attribute phải sau :date.',
            'numeric' => ':Attribute phải là số hợp lệ.',
            'min' => ':Attribute không được nhỏ hơn :min.',
            'max' => ':Attribute không được vượt quá :max.',
            'date' => ':Attribute phải là ngày hợp lệ.',
            'after_or_equal' => ':Attribute phải cùng ngày hoặc sau :date.',
            'boolean' => ':Attribute phải là có hoặc không.',
        ];
    }
}
