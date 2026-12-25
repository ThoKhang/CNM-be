<?php

namespace App\Http\Requests\Cart;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCartSelectionRequest extends FormRequest
{
    public function rules(): array
    {
        return ['da_chon' => ['required', 'boolean:strict']];
    }
}
