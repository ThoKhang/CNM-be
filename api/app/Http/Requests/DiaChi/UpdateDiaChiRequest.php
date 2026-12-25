<?php

namespace App\Http\Requests\DiaChi;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDiaChiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['ten_nguoi_nhan', 'so_dien_thoai_nhan', 'tinh_thanh', 'phuong_xa', 'dia_chi_chi_tiet'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $normalized[$field] = trim($this->input($field));
            }
        }

        if ($this->has('quan_huyen') && is_string($this->input('quan_huyen'))) {
            $trimmed = trim($this->input('quan_huyen'));
            $normalized['quan_huyen'] = $trimmed === '' ? null : $trimmed;
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'ten_nguoi_nhan' => ['sometimes', 'required', 'string', 'max:150'],
            'so_dien_thoai_nhan' => ['sometimes', 'required', 'string', 'regex:/^[+]?[0-9]{9,15}$/'],
            'tinh_thanh' => ['sometimes', 'required', 'string', 'max:100'],
            'quan_huyen' => ['sometimes', 'nullable', 'string', 'max:100'],
            'phuong_xa' => ['sometimes', 'required', 'string', 'max:100'],
            'dia_chi_chi_tiet' => ['sometimes', 'required', 'string', 'max:255'],
            'la_dia_chi_mac_dinh' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ten_nguoi_nhan.required' => 'Vui lòng nhập tên người nhận.',
            'ten_nguoi_nhan.max' => 'Tên người nhận tối đa 150 ký tự.',
            'so_dien_thoai_nhan.required' => 'Vui lòng nhập số điện thoại người nhận.',
            'so_dien_thoai_nhan.regex' => 'Số điện thoại gồm 9–15 chữ số (có thể bắt đầu bằng +).',
            'tinh_thanh.required' => 'Vui lòng chọn hoặc nhập tỉnh/thành phố.',
            'tinh_thanh.max' => 'Tỉnh/thành phố tối đa 100 ký tự.',
            'quan_huyen.max' => 'Quận/huyện tối đa 100 ký tự.',
            'phuong_xa.required' => 'Vui lòng chọn hoặc nhập phường/xã.',
            'phuong_xa.max' => 'Phường/xã tối đa 100 ký tự.',
            'dia_chi_chi_tiet.required' => 'Vui lòng nhập số nhà, tên đường.',
            'dia_chi_chi_tiet.max' => 'Địa chỉ chi tiết tối đa 255 ký tự.',
            'la_dia_chi_mac_dinh.boolean' => 'Trạng thái địa chỉ mặc định phải là đúng hoặc sai.',
        ];
    }
}
