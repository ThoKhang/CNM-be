<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class ChatRequest extends FormRequest
{
    public function rules(): array
    {
        $size = ['sometimes', 'integer', 'between:1,50'];

        return match ($this->route()->getName()) {
            'chat.sessions.store' => ['tieu_de_phien' => ['sometimes', 'string', 'min:1', 'max:200']],
            'chat.sessions.index' => ['page' => ['sometimes', 'integer', 'between:1,1000000'], 'per_page' => $size],
            'chat.messages.index' => [
                'after_id' => ['sometimes', 'regex:/^(0|[1-9][0-9]{0,19})$/D', 'max:20'],
                'per_page' => $size,
            ],
            'chat.memory.destroy' => [
                'phien_ban_bo_loc' => ['required', 'integer:strict', 'between:0,9007199254740991'],
                'phien_ban_ngu_canh' => ['required', 'integer:strict', 'between:0,9007199254740991'],
            ],
            'chat.messages.store' => [
                'phien_ban_ngu_canh' => ['sometimes', 'integer:strict', 'between:0,9007199254740991'],
                'ma_yeu_cau' => ['required', 'string', 'size:36', 'uuid'],
                'noi_dung' => ['required', 'string', 'max:1000'],
                'phien_ban_bo_loc' => ['required_with:xac_nhan_cong_khai,phien_ban_ngu_canh', 'integer', 'between:0,9007199254740991'],
                'xac_nhan_cong_khai' => ['sometimes', 'boolean:strict', 'accepted'],
            ],
            default => [],
        };
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if (array_diff_key($this->all(), $this->rules())) {
                $validator->errors()->add('request', 'Yêu cầu chứa trường không được phép.');
            }

            if (! $this->isMethod('GET') && $this->query->count()) {
                $validator->errors()->add('request', 'Hãy gửi dữ liệu trong nội dung yêu cầu.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'ma_yeu_cau.uuid' => 'Mã yêu cầu phải là UUID hợp lệ.',
            'noi_dung.required' => 'Vui lòng nhập nội dung tin nhắn.',
            'noi_dung.max' => 'Mỗi tin nhắn tối đa 1.000 ký tự.',
            'tieu_de_phien.max' => 'Tiêu đề tối đa 200 ký tự.',
            'per_page.between' => 'Số dòng mỗi trang phải từ 1 đến 50.',
        ];
    }
}
