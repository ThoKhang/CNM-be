<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->vai_tro === 'user';
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('noi_dung_danh_gia') && is_string($this->input('noi_dung_danh_gia'))) {
            $trimmed = trim($this->input('noi_dung_danh_gia'));
            $this->merge(['noi_dung_danh_gia' => $trimmed === '' ? null : $trimmed]);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'ma_chi_tiet_don_hang' => ['required', 'integer', 'min:1'],
            'so_sao' => ['required', 'integer', 'between:1,5'],
            'noi_dung_danh_gia' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ma_chi_tiet_don_hang.required' => 'Thiếu mã dòng đơn hàng cần đánh giá.',
            'so_sao.required' => 'Vui lòng chọn số sao từ 1 đến 5.',
            'so_sao.between' => 'Số sao đánh giá phải từ 1 đến 5.',
            'noi_dung_danh_gia.max' => 'Nội dung đánh giá tối đa 2000 ký tự.',
        ];
    }
}
