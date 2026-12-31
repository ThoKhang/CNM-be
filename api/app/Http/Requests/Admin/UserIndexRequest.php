<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UserIndexRequest extends FormRequest
{
    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        $pagination = [
            'page' => ['integer', 'between:1,2147483647'],
            'per_page' => ['integer', 'between:1,50'],
        ];
        if ($this->routeIs('admin.users.orders')) {
            return $pagination;
        }

        return [
            ...$pagination,
            'q' => ['nullable', 'string', 'max:255'],
            'vai_tro' => ['sometimes', 'required', 'string', 'in:user,admin'],
            'trang_thai_hoat_dong' => ['sometimes', 'required', 'string', 'in:0,1,false,true'],
        ];
    }
}
