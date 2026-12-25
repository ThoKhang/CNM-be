<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ProductIndexRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:280'],
            'danh_muc' => ['bail', 'regex:/^[1-9][0-9]{0,19}$/D', 'numeric', 'max:18446744073709551615'],
            'thuong_hieu' => ['bail', 'regex:/^[1-9][0-9]{0,19}$/D', 'numeric', 'max:18446744073709551615'],
            'trang_thai_ban' => ['boolean'],
            'noi_bat' => ['boolean'],
            'sort' => ['in:moi_nhat,gia_tang,gia_giam,ten_tang'],
            'page' => ['integer', 'min:1', 'max:2147483647'],
            'per_page' => ['integer', 'between:1,50'],
        ];
    }
}
