<?php

namespace App\Http\Requests\Admin;

use App\Models\ProductVariant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductImageIndexRequest extends FormRequest
{
    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'page' => ['integer', 'between:1,2147483647'],
            'per_page' => ['integer', 'between:1,50'],
            'pham_vi' => ['string', 'in:chung,sku'],
            'ma_bien_the' => [
                'sometimes', 'bail', 'prohibited_if:pham_vi,chung', 'required', 'regex:/^[1-9][0-9]{0,19}$/D',
                'numeric', 'max:18446744073709551615',
                Rule::exists(ProductVariant::class, 'ma_bien_the')
                    ->where('ma_san_pham', $this->route('product')->getKey()),
            ],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            foreach (array_diff_key($this->query(), $validator->getRules()) as $key => $value) {
                $validator->errors()->add((string) $key, 'Tham số lọc không được hỗ trợ.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'integer' => 'Tham số phân trang phải là số nguyên.',
            'between' => 'Giá trị phải từ :min đến :max.',
            'pham_vi.in' => 'Phạm vi phải là chung hoặc sku.',
            'ma_bien_the.prohibited_if' => 'Không thể lọc theo biến thể khi xem ảnh chung.',
            'ma_bien_the.required' => 'Vui lòng nhập mã biến thể.',
            'ma_bien_the.regex' => 'Mã biến thể phải là số nguyên dương.',
            'ma_bien_the.max' => 'Mã biến thể vượt giới hạn cho phép.',
            'ma_bien_the.exists' => 'Không tìm thấy biến thể thuộc sản phẩm này.',
        ];
    }
}
