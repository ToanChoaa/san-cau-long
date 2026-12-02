<?php

namespace App\Http\Requests\ThanhVien;

use App\Models\GoiThanhVien;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Tạo / sửa gói thành viên. Khi tạo phải chọn cơ sở (OWNER: chỉ cơ sở của mình);
 * khi sửa không đổi được cơ sở. Mã gói duy nhất trong từng cơ sở.
 */
class GoiThanhVienRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->isAdmin() || $user->isOwner());
    }

    protected function prepareForValidation(): void
    {
        $phi = $this->input('phi_hang_thang');
        $this->merge([
            'ma_code' => strtoupper(preg_replace('/\s+/', '', (string) $this->input('ma_code'))),
            'phi_hang_thang' => is_string($phi) ? str_replace(['.', ',', ' '], '', $phi) : $phi,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $goi = $this->route('goiThanhVien');
        $maCoSo = $goi instanceof GoiThanhVien ? $goi->ma_co_so : $this->input('ma_co_so');
        $user = $this->user();

        $ruleCoSo = $user->isOwner()
            ? ['required', 'integer', Rule::exists('co_so_san', 'ma_co_so')->where('ma_chu_san', $user->ma_nguoi_dung)]
            : ['required', 'integer', Rule::exists('co_so_san', 'ma_co_so')];

        return array_merge($goi instanceof GoiThanhVien ? [] : ['ma_co_so' => $ruleCoSo], [
            'ma_code' => [
                'required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('goi_thanh_vien', 'ma_code')->where('ma_co_so', $maCoSo)->ignore($goi?->ma_goi, 'ma_goi'),
            ],
            'ten_goi' => ['required', 'string', 'max:150'],
            'phi_hang_thang' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'so_gio_dat_truoc_toi_thieu' => ['required', 'integer', 'min:0', 'max:168'],
            'mo_ta' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ma_co_so.required' => 'Vui lòng chọn cơ sở.',
            'ma_co_so.exists' => 'Cơ sở không hợp lệ hoặc không thuộc quyền của bạn.',
            'ma_code.regex' => 'Mã gói chỉ gồm chữ in hoa, số, gạch ngang, gạch dưới.',
            'ma_code.unique' => 'Mã gói đã có ở cơ sở này.',
            'ten_goi.required' => 'Vui lòng nhập tên gói.',
            'phi_hang_thang.required' => 'Vui lòng nhập phí mỗi tháng.',
            'so_gio_dat_truoc_toi_thieu.max' => 'Số giờ đặt trước tối đa 168 (7 ngày).',
        ];
    }
}
