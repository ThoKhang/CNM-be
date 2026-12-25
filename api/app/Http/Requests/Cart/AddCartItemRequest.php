<?php

namespace App\Http\Requests\Cart;

use Illuminate\Foundation\Http\FormRequest;

class AddCartItemRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'ma_bien_the' => ['required', 'regex:/\A[1-9][0-9]{0,19}\z/'],
            'so_luong' => ['required', 'integer:strict', 'between:1,2147483647'],
        ];
    }
}
