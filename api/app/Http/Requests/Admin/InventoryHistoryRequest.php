<?php

namespace App\Http\Requests\Admin;

use App\Services\Inventory\InventoryMovementService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class InventoryHistoryRequest extends FormRequest
{
    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'loai_bien_dong' => ['sometimes', 'required', 'string', Rule::in([
                InventoryMovementService::NHAP, InventoryMovementService::DIEU_CHINH,
                InventoryMovementService::GIU, InventoryMovementService::TRA,
            ])],
            'q' => ['nullable', 'string', 'max:40'],
            'tu_ngay' => ['nullable', 'date_format:Y-m-d'],
            'den_ngay' => ['bail', 'nullable', 'date_format:Y-m-d', ...($this->filled('tu_ngay') ? ['after_or_equal:tu_ngay'] : [])],
            'page' => ['integer', 'between:1,2147483647'],
            'per_page' => ['integer', 'between:1,50'],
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
            'loai_bien_dong.*' => 'Loại biến động không hợp lệ.',
            'q.string' => 'Mã đơn hàng phải là chuỗi.',
            'q.max' => 'Mã đơn hàng tối đa 40 ký tự.',
            'date_format' => 'Ngày phải đúng định dạng YYYY-MM-DD.',
            'den_ngay.after_or_equal' => 'Ngày kết thúc không được trước ngày bắt đầu.',
            'integer' => 'Tham số phân trang phải là số nguyên.',
            'between' => 'Giá trị phải từ :min đến :max.',
        ];
    }
}
