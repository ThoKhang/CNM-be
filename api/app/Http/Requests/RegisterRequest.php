<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['ten_dang_nhap', 'email'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $this->merge([$field => mb_strtolower(trim($value))]);
            }
        }
    }

    public function rules(): array
    {
        $passwordRules = ['required', 'string', 'min:8'];
        if ($this->has('mat_khau_confirmation')) {
            $passwordRules[] = 'confirmed';
        }

        return [
            'ho_ten' => ['bail', 'required', 'string', 'max:150'],
            'ten_dang_nhap' => [
                'bail', 'required', 'string', 'min:3', 'max:50',
                'regex:/\A[a-z0-9._]+\z/', 'unique:nguoi_dung,ten_dang_nhap',
            ],
            'email' => ['bail', 'required', 'string', 'max:255', 'email', 'unique:nguoi_dung,email'],
            'mat_khau' => $passwordRules,
            'so_dien_thoai' => ['nullable', 'string', 'regex:/\A\+?[0-9]{9,15}\z/'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Vui lòng nhập :attribute.',
            'string' => 'Trường :attribute phải là chuỗi.',
            'min' => 'Trường :attribute phải có ít nhất :min ký tự.',
            'max' => 'Trường :attribute không được vượt quá :max ký tự.',
            'ten_dang_nhap.regex' => 'Tên đăng nhập chỉ được gồm chữ cái a-z, chữ số, dấu chấm và gạch dưới.',
            'ten_dang_nhap.unique' => 'Tên đăng nhập đã được sử dụng.',
            'email.email' => 'Địa chỉ email không hợp lệ.',
            'email.unique' => 'Email đã được sử dụng.',
            'mat_khau.confirmed' => 'Mật khẩu xác nhận không khớp.',
            'so_dien_thoai.regex' => 'Số điện thoại phải có 9–15 chữ số và có thể bắt đầu bằng dấu +.',
        ];
    }

    public function attributes(): array
    {
        return [
            'ho_ten' => 'họ tên',
            'ten_dang_nhap' => 'tên đăng nhập',
            'mat_khau' => 'mật khẩu',
            'so_dien_thoai' => 'số điện thoại',
        ];
    }
}
