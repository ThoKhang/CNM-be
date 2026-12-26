<?php

namespace App\Http\Requests\Admin;

use App\Services\AdminProductService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductIndexRequest extends FormRequest
{
    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        $id = ['bail', 'regex:/^[1-9][0-9]{0,19}$/D', 'numeric', 'max:18446744073709551615'];

        return [
            'q' => ['nullable', 'string', 'max:280'],
            'ma_danh_muc' => $id,
            'ma_thuong_hieu' => $id,
            'trang_thai_ban' => ['boolean'],
            'noi_bat' => ['boolean'],
            'page' => ['integer', 'between:1,2147483647'],
            'per_page' => ['integer', 'between:1,50'],
            'sort' => [Rule::in(array_keys(AdminProductService::SORTS))],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            foreach (array_diff_key($this->query(), $this->rules()) as $key => $value) {
                $validator->errors()->add($key, 'Tham số lọc không được hỗ trợ.');
            }
        }];
    }
}
