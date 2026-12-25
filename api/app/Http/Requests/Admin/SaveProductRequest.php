<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveProductRequest extends FormRequest
{
    public function validationData(): array
    {
        $data = $this->isJson() ? $this->json()->all() : $this->request->all();
        // Associative decoding loses the distinction between {} and [].
        if ($this->isJson() && array_key_exists('thong_so_ky_thuat', $data)) {
            $data['thong_so_ky_thuat'] = json_decode($this->getContent())->thong_so_ky_thuat ?? null;
        }

        return $data;
    }

    public function rules(): array
    {
        $presence = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];
        $unique = Rule::unique('san_pham', 'duong_dan_tinh');
        if ($this->isMethod('PATCH')) {
            $unique->ignore($this->route('id'), 'ma_san_pham');
        }
        $id = ['bail', ...$presence, 'regex:/^[1-9][0-9]{0,19}$/D', 'numeric', 'max:18446744073709551615'];

        return [
            'ten_san_pham' => [...$presence, 'string', 'max:255'],
            'duong_dan_tinh' => ['bail', ...$presence, 'string', 'max:280', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $unique],
            'ma_danh_muc' => [...$id, 'exists:danh_muc,ma_danh_muc'],
            'ma_thuong_hieu' => [...$id, 'exists:thuong_hieu,ma_thuong_hieu'],
            'gia_co_ban' => [...$presence, 'integer:strict', 'between:0,99999999999999'],
            'mo_ta_chi_tiet' => ['nullable', 'string', function ($key, $value, $fail) {
                if (is_string($value) && strlen($value) > 65535) {
                    $fail('Mô tả vượt quá 65535 byte.');
                }
            }],
            'thong_so_ky_thuat' => ['nullable', function ($key, $value, $fail) {
                if (! is_object($value)) {
                    $fail('Thông số phải là đối tượng JSON hoặc null.');
                } elseif (json_decode(json_encode($value), depth: 100) === null) {
                    $fail('Thông số vượt giới hạn độ sâu JSON.');
                }
            }],
            'trang_thai_ban' => ['boolean'],
            'noi_bat' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $data = $validator->getData();
            if (! $data || array_diff_key($data, $validator->getRules())) {
                $validator->errors()->add('body', 'Chỉ gửi các trường sản phẩm được phép sửa.');
            }
        }];
    }
}
