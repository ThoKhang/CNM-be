<?php

namespace App\Http\Requests\Cart;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemRequest extends FormRequest
{
    public function rules(): array
    {
        return ['so_luong' => ['required', 'integer:strict', 'between:1,2147483647']];
    }
}
