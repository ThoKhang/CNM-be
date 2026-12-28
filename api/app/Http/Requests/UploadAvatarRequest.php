<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadAvatarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'anh_dai_dien' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'anh_dai_dien.required' => 'Vui lòng chọn tệp ảnh đại diện.',
            'anh_dai_dien.image' => 'Tệp tải lên phải là hình ảnh hợp lệ.',
            'anh_dai_dien.mimes' => 'Ảnh đại diện chỉ hỗ trợ định dạng jpg, jpeg, png hoặc webp.',
            'anh_dai_dien.max' => 'Dung lượng ảnh đại diện tối đa 2MB.',
        ];
    }
}
