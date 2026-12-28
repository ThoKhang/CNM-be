<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];
        if ($this->has('ho_ten') && is_string($this->input('ho_ten'))) {
            $merged['ho_ten'] = trim($this->input('ho_ten'));
        }
        if ($this->has('so_dien_thoai') && is_string($this->input('so_dien_thoai'))) {
            $phone = trim($this->input('so_dien_thoai'));
            $merged['so_dien_thoai'] = $phone === '' ? null : $phone;
        }
        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'ho_ten' => ['sometimes', 'required', 'string', 'max:150'],
            'so_dien_thoai' => ['sometimes', 'nullable', 'string', 'max:20', 'regex:/\A\+?[0-9]{9,15}\z/'],
            'vai_tro' => ['prohibited'],
            'trang_thai_hoat_dong' => ['prohibited'],
            'email' => ['prohibited'],
            'mat_khau' => ['prohibited'],
            'ten_dang_nhap' => ['prohibited'],
            'thoi_gian_xac_thuc_email' => ['prohibited'],
            'anh_dai_dien' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ho_ten.required' => 'Vui lòng nhập họ tên.',
            'ho_ten.max' => 'Họ tên tối đa 150 ký tự.',
            'so_dien_thoai.max' => 'Số điện thoại tối đa 20 ký tự.',
            'so_dien_thoai.regex' => 'Số điện thoại gồm 9–15 chữ số (có thể bắt đầu bằng +).',
            'vai_tro.prohibited' => 'Không được phép thay đổi vai trò qua hồ sơ cá nhân.',
            'trang_thai_hoat_dong.prohibited' => 'Không được phép thay đổi trạng thái tài khoản qua hồ sơ cá nhân.',
            'email.prohibited' => 'Không được phép thay đổi email qua hồ sơ cá nhân.',
            'mat_khau.prohibited' => 'Vui lòng dùng chức năng đổi mật khẩu.',
            'ten_dang_nhap.prohibited' => 'Không được phép thay đổi tên đăng nhập.',
            'anh_dai_dien.prohibited' => 'Vui lòng dùng chức năng tải ảnh đại diện.',
        ];
    }
}
