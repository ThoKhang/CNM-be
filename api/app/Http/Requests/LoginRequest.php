<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $identifier = $this->input('dinh_danh');
        if (is_string($identifier)) {
            $this->merge(['dinh_danh' => mb_strtolower(trim($identifier))]);
        }
    }

    public function rules(): array
    {
        return [
            'dinh_danh' => ['required', 'string'],
            'mat_khau' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'dinh_danh.required' => 'Vui lòng nhập email hoặc tên đăng nhập.',
            'dinh_danh.string' => 'Email hoặc tên đăng nhập phải là chuỗi.',
            'mat_khau.required' => 'Vui lòng nhập mật khẩu.',
            'mat_khau.string' => 'Mật khẩu phải là chuỗi.',
        ];
    }
}
