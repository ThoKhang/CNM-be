<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductListRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['danh_muc', 'thuong_hieu', 'mau', 'khung', 'banh'] as $key) {
            $value = $this->query($key);
            if (is_string($value)) {
                $this->merge([$key => [$value]]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'q' => ['sometimes', 'string', 'max:200'],
            'danh_muc' => ['sometimes', 'array', 'list', 'max:30'],
            'danh_muc.*' => ['required', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'],
            'thuong_hieu' => ['sometimes', 'array', 'list', 'max:30'],
            'thuong_hieu.*' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'],
            'mau' => ['sometimes', 'array', 'list', 'max:30'],
            'mau.*' => ['required', 'string', 'max:100'],
            'khung' => ['sometimes', 'array', 'list', 'max:30'],
            'khung.*' => ['required', 'string', 'max:30'],
            'banh' => ['sometimes', 'array', 'list', 'max:30'],
            'banh.*' => ['required', 'string', 'max:30'],
            'gia_tu' => ['sometimes', 'integer', 'min:0', 'max:9007199254740991'],
            'gia_den' => ['sometimes', 'integer', 'min:0', 'max:9007199254740991', Rule::when($this->has('gia_tu'), ['gte:gia_tu'])],
            'con_hang' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', Rule::in(['gia_tang', 'gia_giam', 'moi_nhat'])],
            'page' => ['sometimes', 'integer', 'min:1', 'max:2147483647'],
            'per_page' => ['sometimes', 'integer', 'between:1,50'],
        ];
    }
}
