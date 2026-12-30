<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class InventoryIndexRequest extends FormRequest
{
    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:280'],
            'trang_thai_ton' => ['sometimes', 'required', 'string', 'in:tat_ca,con_hang,sap_het,het_hang'],
            'page' => ['integer', 'between:1,2147483647'],
            'per_page' => ['integer', 'between:1,50'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            foreach (array_diff_key($this->query(), $validator->getRules()) as $key => $value) {
                $validator->errors()->add((string) $key, 'Tham số lọc không được hỗ trợ.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'q.string' => 'Từ khóa phải là chuỗi.',
            'q.max' => 'Từ khóa tối đa 280 ký tự.',
            'trang_thai_ton.*' => 'Chọn tat_ca, con_hang, sap_het hoặc het_hang.',
            'integer' => 'Tham số phân trang phải là số nguyên.',
            'between' => 'Giá trị phải từ :min đến :max.',
        ];
    }
}
