<?php

namespace App\Http\Requests\TaiKhoan;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Đổi mật khẩu: phải nhập đúng mật khẩu hiện tại; mật khẩu mới tối thiểu 8 ký tự và khác mật khẩu cũ.
 */
class DoiMatKhauRequest extends FormRequest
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
        return [
            'mat_khau_hien_tai' => ['required', 'current_password'],
            'mat_khau' => ['required', 'string', 'min:8', 'confirmed', 'different:mat_khau_hien_tai'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mat_khau_hien_tai.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'mat_khau_hien_tai.current_password' => 'Mật khẩu hiện tại không đúng.',
            'mat_khau.required' => 'Vui lòng nhập mật khẩu mới.',
            'mat_khau.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
            'mat_khau.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
            'mat_khau.different' => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
        ];
    }
}
