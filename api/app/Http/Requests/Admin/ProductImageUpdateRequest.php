<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProductImageUpdateRequest extends FormRequest
{
    public function validationData(): array
    {
        // Đọc JSON gốc để middleware không biến chuỗi rỗng thành lệnh gỡ SKU.
        $body = $this->isJson() ? json_decode($this->getContent()) : null;

        return is_object($body) ? (array) $body : [];
    }

    public function rules(): array
    {
        return [
            'ma_bien_the' => ['bail', 'nullable', 'regex:/^[1-9][0-9]{0,19}$/D', 'numeric', 'max:18446744073709551615'],
            'la_anh_chinh' => ['sometimes', 'required', 'boolean:strict'],
            'thu_tu_hien_thi' => ['bail', 'sometimes', 'required', 'integer:strict', 'between:0,2147483647'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $data = $validator->getData();
            if (! $data) {
                $validator->errors()->add('body', 'Gửi ít nhất một trường ảnh bằng JSON.');
            }
            foreach (array_diff_key($data, $validator->getRules()) as $key => $value) {
                $validator->errors()->add((string) $key, 'Không được ghi trường này qua API hình ảnh.');
            }

            $sku = $data['ma_bien_the'] ?? null;
            if ($sku !== null && ((! is_int($sku) && ! is_string($sku)) || trim((string) $sku) === '')) {
                $validator->errors()->add('ma_bien_the', 'Mã biến thể phải là số nguyên dương hoặc null.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'ma_bien_the.*' => 'Mã biến thể phải là số nguyên dương hoặc null.',
            'la_anh_chinh.*' => 'Trạng thái ảnh chính phải là true hoặc false.',
            'thu_tu_hien_thi.*' => 'Thứ tự phải là số nguyên từ 0 đến 2147483647.',
        ];
    }
}
