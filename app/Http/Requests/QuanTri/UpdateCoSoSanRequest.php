<?php

namespace App\Http\Requests\QuanTri;

use App\Models\CoSoSan;
use App\Models\VaiTro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UpdateCoSoSanRequest extends FormRequest
{
    /**
     * Xác định xem người dùng có quyền cập nhật cơ sở này không.
     * ADMIN được cập nhật mọi cơ sở; OWNER chỉ được cập nhật cơ sở của chính mình.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isOwner()) {
            $coSo = $this->route('coSo');
            $maChuSan = $coSo instanceof CoSoSan ? $coSo->ma_chu_san : null;
            return (int) $maChuSan === (int) $user->ma_nguoi_dung;
        }

        return false;
    }

    /**
     * Chuẩn bị dữ liệu trước khi validate.
     * Với OWNER: luôn bảo toàn ma_chu_san bằng ID người dùng hiện tại, bỏ qua client gửi.
     */
    protected function prepareForValidation(): void
    {
        if ($this->user() && $this->user()->isOwner()) {
            $this->merge([
                'ma_chu_san' => $this->user()->ma_nguoi_dung,
            ]);
        }
    }

    /**
     * Các quy tắc xác thực dữ liệu khi chỉnh sửa.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $coSo = $this->route('coSo');
        $maCoSo = $coSo instanceof CoSoSan ? $coSo->ma_co_so : $coSo;

        $rules = [
            'ma_co_so_code' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('co_so_san', 'ma_co_so_code')->ignore($maCoSo, 'ma_co_so'),
            ],
            'ten_co_so' => ['required', 'string', 'max:255'],
            'dia_chi' => ['required', 'string', 'max:500'],
            'phuong_xa' => ['nullable', 'string', 'max:150'],
            'tinh_thanh' => ['required', 'string', 'max:150'],
            'so_dien_thoai' => ['nullable', 'string', 'max:20', 'regex:/^0\d{9,10}$/'],
            'gio_mo_cua' => ['required', 'date_format:H:i'],
            'gio_dong_cua' => ['required', 'date_format:H:i', 'after:gio_mo_cua'],
            'mo_ta' => ['nullable', 'string'],
            'dang_hoat_dong' => ['nullable', 'boolean'],
        ];

        // Nếu là ADMIN: được phép chọn hoặc chuyển chủ sân
        if ($this->user() && $this->user()->isAdmin()) {
            $rules['ma_chu_san'] = [
                'required',
                'integer',
                Rule::exists('nguoi_dung', 'ma_nguoi_dung')->where(function ($query) {
                    $query->where('trang_thai', 'ACTIVE')
                        ->whereExists(function ($sub) {
                            $sub->select(DB::raw(1))
                                ->from('vai_tro')
                                ->whereColumn('vai_tro.ma_vai_tro', 'nguoi_dung.ma_vai_tro')
                                ->where('vai_tro.ma_code', VaiTro::OWNER);
                        });
                }),
            ];
        } else {
            // Với OWNER: trường ma_chu_san cố định của chính mình
            $rules['ma_chu_san'] = ['nullable', 'integer'];
        }

        return $rules;
    }

    /**
     * Tên mô tả thuộc tính bằng tiếng Việt.
     */
    public function attributes(): array
    {
        return [
            'ma_co_so_code' => 'mã cơ sở',
            'ten_co_so' => 'tên cơ sở',
            'ma_chu_san' => 'chủ sân',
            'dia_chi' => 'địa chỉ',
            'phuong_xa' => 'phường / xã',
            'tinh_thanh' => 'tỉnh / thành phố',
            'so_dien_thoai' => 'số điện thoại',
            'gio_mo_cua' => 'giờ mở cửa',
            'gio_dong_cua' => 'giờ đóng cửa',
            'mo_ta' => 'mô tả',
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
            'date_format' => ':Attribute phải đúng định dạng Giờ:Phút (vd: 06:00).',
            'gio_dong_cua.after' => 'Giờ đóng cửa phải sau giờ mở cửa.',
            'ma_co_so_code.regex' => 'Mã cơ sở chỉ được chứa chữ cái, số, dấu gạch ngang (-) hoặc gạch dưới (_).',
            'ma_co_so_code.unique' => 'Mã cơ sở này đã được sử dụng.',
            'so_dien_thoai.regex' => 'Số điện thoại phải bắt đầu bằng số 0 và có 10-11 chữ số.',
            'ma_chu_san.exists' => 'Chủ sân được chọn không hợp lệ hoặc tài khoản chưa kích hoạt.',
        ];
    }
}
