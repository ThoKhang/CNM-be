<?php

namespace App\Http\Requests\Cart;

use Illuminate\Foundation\Http\FormRequest;

class UpdateItemSelectionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'da_chon' => ['required', 'boolean:strict'],
            'gia_da_xem' => ['exclude_if:da_chon,false', 'sometimes', 'required', 'integer:strict', 'between:0,99999999999999'],
        ];
    }
}
