<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductWriteRequest extends FormRequest
{
    public function validationData(): array
    {
        // Laravel giải mã {} và [] thành cùng một mảng. Giữ kiểu JSON gốc cho thông số.
        $body = json_decode($this->getContent());
        if (! $this->isJson() || ! is_object($body)) {
            return [];
        }

        $data = $this->json()->all();
        if (property_exists($body, 'thong_so_ky_thuat')) {
            $data['thong_so_ky_thuat'] = $body->thong_so_ky_thuat;
        }

        return $data;
    }

    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];
        $slug = Rule::unique('san_pham', 'duong_dan_tinh');
        if ($product = $this->route('product')) {
            $slug->ignore($product);
        }
        $id = ['bail', ...$required, 'regex:/^[1-9][0-9]{0,19}$/D', 'numeric', 'max:18446744073709551615'];

        return [
            'ten_san_pham' => [...$required, 'string', 'max:255', 'regex:/\S/u'],
            'duong_dan_tinh' => ['bail', ...$required, 'string', 'max:280', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/D', $slug],
            'ma_danh_muc' => [...$id, 'exists:danh_muc,ma_danh_muc'],
            'ma_thuong_hieu' => [...$id, 'exists:thuong_hieu,ma_thuong_hieu'],
            'gia_co_ban' => ['bail', ...$required, 'integer:strict', 'between:0,99999999999999'],
            'trang_thai_ban' => ['boolean:strict'],
            'noi_bat' => ['boolean:strict'],
            'mo_ta_chi_tiet' => ['bail', 'nullable', 'string', function ($field, $value, $fail) {
                if (strlen($value) > 65535) {
                    $fail('Mô tả vượt quá 65.535 byte.');
                }
            }],
            'thong_so_ky_thuat' => ['nullable'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $data = $validator->getData();
            foreach (['ma_danh_muc', 'ma_thuong_hieu'] as $field) {
                if (isset($data[$field]) && ! is_int($data[$field]) && ! is_string($data[$field])) {
                    $validator->errors()->add($field, 'Mã phải là chuỗi số hoặc số nguyên.');
                }
            }
            $specs = $data['thong_so_ky_thuat'] ?? null;
            if ($specs !== null && (! is_object($specs) || json_encode($specs, depth: 99) === false)) {
                $validator->errors()->add('thong_so_ky_thuat', 'Thông số phải là đối tượng JSON hợp lệ hoặc null.');
            }
            if (! $data) {
                $validator->errors()->add('body', 'Cần gửi đối tượng JSON có ít nhất một trường.');
            }
            foreach (array_diff_key($data, $this->rules()) as $field => $value) {
                $validator->errors()->add($field, 'Không được phép ghi trường này.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'required' => 'Trường này là bắt buộc.',
            'exists' => 'Dữ liệu liên kết không tồn tại.',
            'boolean' => 'Chỉ nhận true hoặc false.',
            'unique' => 'Đường dẫn đã được sử dụng.',
            'duong_dan_tinh.regex' => 'Dùng chữ thường không dấu và số, phân tách bằng dấu gạch nối.',
            'gia_co_ban.integer' => 'Giá phải là số nguyên VND.',
            'gia_co_ban.between' => 'Giá phải từ 0 đến 99999999999999 VND.',
        ];
    }
}
