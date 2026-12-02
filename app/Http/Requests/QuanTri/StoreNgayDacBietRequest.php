<?php

namespace App\Http\Requests\QuanTri;

use App\Models\NgayDacBiet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNgayDacBietRequest extends FormRequest
{
    /**
     * Xác định xem người dùng có quyền thêm ngày đặc biệt không.
     * Chỉ ADMIN và OWNER có quyền (OWNER chỉ tạo cho cơ sở của mình - kiểm ở rule ma_co_so).
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->isAdmin() || $user->isOwner());
    }

    protected function prepareForValidation(): void
    {
        // Phạm vi: để trống = ngày chung cho mọi cơ sở (NULL)
        $this->merge(['ma_co_so' => $this->filled('ma_co_so') ? $this->input('ma_co_so') : null]);
    }

    /**
     * Các quy tắc xác thực dữ liệu khi thêm mới.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();

        // ADMIN: để trống (ngày chung) hoặc chọn 1 cơ sở bất kỳ.
        // OWNER: BẮT BUỘC chọn 1 cơ sở do chính mình sở hữu (không được tạo ngày chung).
        $ruleCoSo = $user && $user->isOwner()
            ? ['required', 'integer', Rule::exists('co_so_san', 'ma_co_so')->where('ma_chu_san', $user->ma_nguoi_dung)]
            : ['nullable', 'integer', Rule::exists('co_so_san', 'ma_co_so')];

        return [
            'ma_co_so' => $ruleCoSo,
            'ngay' => [
                'required',
                'date_format:Y-m-d',
                function ($attribute, $value, $fail) {
                    $maCoSo = $this->input('ma_co_so');

                    if (NgayDacBiet::biTrung((string) $value, $maCoSo === null ? null : (int) $maCoSo)) {
                        $fail($maCoSo === null
                            ? 'Ngày này đã được khai báo là ngày chung.'
                            : 'Ngày này đã được khai báo cho cơ sở này.');
                    }
                },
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
            'ma_co_so' => 'phạm vi (cơ sở)',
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
            'ma_co_so.required' => 'Bạn phải chọn một cơ sở của mình để tạo ngày đặc biệt.',
            'ma_co_so.exists' => 'Cơ sở được chọn không hợp lệ hoặc không thuộc quyền của bạn.',
        ];
    }
}
