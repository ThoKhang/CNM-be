<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProductVariantWriteRequest extends FormRequest
{
    public function validationData(): array
    {
        if (! $this->isJson()) {
            return [];
        }

        $data = $this->json()->all();
        foreach (['kich_thuoc_khung', 'kich_thuoc_banh'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] === null) {
                $data[$field] = 'khong_ap_dung';
            }
        }

        return $data;
    }

    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];
        $text = ['bail', ...$required, 'string', 'regex:/\S/u'];
        $size = ['bail', 'string', 'max:30', 'not_regex:/^(?:[-−]|0+(?:[.,]0+)?(?:[^0-9.,]|$))/u'];

        return [
            'ma_sku' => [...$text, 'max:80'],
            'mau_sac' => [...$text, 'max:60'],
            'kich_thuoc_khung' => $size,
            'kich_thuoc_banh' => $size,
            'gia_ban' => ['bail', ...$required, 'integer:strict', 'between:0,99999999999999'],
            'trang_thai_ban' => ['boolean:strict'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $data = $validator->getData();
            if (! $data) {
                $validator->errors()->add('body', 'Gửi ít nhất một trường biến thể bằng JSON.');
            }
            foreach (array_diff_key($data, $validator->getRules()) as $key => $value) {
                $validator->errors()->add((string) $key, 'Không được ghi trường này qua API biến thể.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'required' => 'Trường này là bắt buộc.',
            'string' => 'Giá trị phải là chuỗi.',
            'regex' => 'Không được chỉ nhập khoảng trắng.',
            'max' => 'Tối đa :max ký tự.',
            'not_regex' => 'Kích thước không được âm hoặc bằng 0.',
            'gia_ban.integer' => 'Giá bán phải là số nguyên VND.',
            'gia_ban.between' => 'Giá bán phải từ 0 đến 99999999999999 VND.',
            'trang_thai_ban.boolean' => 'Trạng thái bán phải là true hoặc false.',
        ];
    }
}
