<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Validation\Rule;

class UserWriteRequest extends RegisterRequest
{
    public function rules(): array
    {
        $id = $this->route('id');
        $target = null;
        if ($id !== null) {
            abort_unless(preg_match('/\A[1-9][0-9]{0,19}\z/', $id), 404);
            $target = User::select('ma_nguoi_dung')->findOrFail($id);
        }

        if ($this->routeIs('admin.users.status')) {
            return [
                'trang_thai_hoat_dong' => ['required', 'boolean'],
                'ly_do' => ['nullable', 'string', 'max:255'],
            ];
        }

        $required = $target ? ['sometimes', 'required'] : ['required'];
        $password = $target ? ['sometimes', 'nullable'] : ['required'];
        if ($this->has('mat_khau_confirmation')) {
            $password[] = 'confirmed';
        }

        return [
            'ho_ten' => [...$required, 'string', 'max:150'],
            'ten_dang_nhap' => [
                'bail', ...$required, 'string', 'min:3', 'max:50', 'regex:/\A[a-z0-9._]+\z/',
                Rule::unique('nguoi_dung', 'ten_dang_nhap')->ignore($target),
            ],
            'email' => [
                'bail', ...$required, 'string', 'max:255', 'email', 'regex:/\A[^@\s]+@[^@\s]+\.[^@\s]+\z/',
                Rule::unique('nguoi_dung', 'email')->ignore($target),
            ],
            'so_dien_thoai' => ['sometimes', 'nullable', 'string', 'max:20', 'regex:/\A\+?[0-9]{9,15}\z/'],
            'vai_tro' => [...$required, 'string', 'in:user,admin'],
            'mat_khau' => [...$password, 'string', 'min:8'],
            'trang_thai_hoat_dong' => ['sometimes', 'boolean'],
        ];
    }
}
