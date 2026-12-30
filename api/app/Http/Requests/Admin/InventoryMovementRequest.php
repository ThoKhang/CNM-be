<?php

namespace App\Http\Requests\Admin;

use App\Services\Inventory\InventoryMovementService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class InventoryMovementRequest extends FormRequest
{
    public function validationData(): array
    {
        return $this->isJson() ? $this->json()->all() : [];
    }

    public function rules(): array
    {
        $minimum = $this->json('loai_bien_dong') === InventoryMovementService::NHAP ? 1 : -2147483648;

        return [
            'loai_bien_dong' => ['bail', 'required', 'string', Rule::in([
                InventoryMovementService::NHAP, InventoryMovementService::DIEU_CHINH,
            ])],
            'so_luong_thay_doi' => ['bail', 'required', 'integer:strict', "between:$minimum,2147483647", 'not_in:0'],
            'ghi_chu' => ['bail', 'required', 'string', 'regex:/\S/u', function (string $attribute, string $value, Closure $fail) {
                if (strlen($value) > 65535) {
                    $fail('Lý do không được vượt quá 65.535 byte UTF-8.');
                }
            }],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            foreach (array_diff_key($validator->getData(), $validator->getRules()) as $key => $value) {
                $validator->errors()->add((string) $key, 'Không được gửi trường này khi cập nhật tồn kho.');
            }
            if ($this->query()) {
                $validator->errors()->add('query', 'Chỉ gửi dữ liệu trong body JSON.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'loai_bien_dong.*' => 'Chỉ cho phép nhập hàng hoặc điều chỉnh tồn kho.',
            'so_luong_thay_doi.*' => 'Mức thay đổi phải là số nguyên khác 0 trong phạm vi INT. Số lượng nhập phải dương.',
            'ghi_chu.*' => 'Vui lòng nhập lý do bằng văn bản.',
        ];
    }
}
