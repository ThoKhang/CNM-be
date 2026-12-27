<?php

namespace App\Http\Requests\Admin;

use App\Models\ProductVariant;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductImageStoreRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ((int) $this->server('CONTENT_LENGTH') > 52 * 1024 * 1024) {
            abort(413);
        }

        $flag = $this->input('la_anh_chinh');
        if (in_array($flag, ['true', 'false'], true)) {
            $this->merge(['la_anh_chinh' => $flag === 'true']);
        }
    }

    public function rules(): array
    {
        return [
            'hinh_anh' => ['bail', 'required', 'array', 'list', 'min:1', 'max:10'],
            'hinh_anh.*' => ['bail', 'required', 'file', 'max:5120', $this->validateImage(...)],
            'ma_bien_the' => [
                'bail', 'nullable', 'regex:/^[1-9][0-9]{0,19}$/D', 'numeric', 'max:18446744073709551615',
                Rule::exists(ProductVariant::class, 'ma_bien_the')
                    ->where('ma_san_pham', $this->route('product')->getKey()),
            ],
            'thu_tu_hien_thi' => ['sometimes', 'required', 'integer', 'between:0,2147483647'],
            'la_anh_chinh' => ['sometimes', 'required', 'boolean'],
        ];
    }

    private function validateImage(string $attribute, UploadedFile $file, Closure $fail): void
    {
        if (count((array) $this->file('hinh_anh')) > 10) {
            return;
        }

        $mime = match (strtolower($file->getClientOriginalExtension())) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => null,
        };
        $size = @getimagesize($file->getPathname());
        if (! $mime || ! $size || $size['mime'] !== $mime || $file->getMimeType() !== $mime) {
            $fail('Chỉ nhận ảnh JPEG, PNG hoặc WebP có phần mở rộng đúng định dạng.');

            return;
        }

        if ($size[0] * $size[1] > 12000000) {
            $fail('Ảnh vượt quá 12 triệu điểm ảnh.');

            return;
        }

        // GD giải mã từng ảnh sau khi kiểm tra kích thước để giới hạn bộ nhớ.
        $bytes = $file->get();
        $complete = match ($mime) {
            'image/jpeg' => str_ends_with($bytes, "\xff\xd9"),
            'image/png' => str_ends_with($bytes, "IEND\xaeB\x60\x82"),
            'image/webp' => strlen($bytes) === unpack('V', substr($bytes, 4, 4))[1] + 8,
        };
        if (! $complete || stripos($bytes, '<?php') !== false || str_contains($bytes, '<?=') || ! @imagecreatefromstring($bytes)) {
            $fail('Nội dung ảnh bị hỏng hoặc không hợp lệ.');
        }
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty() && $this->has('thu_tu_hien_thi')
                && $this->integer('thu_tu_hien_thi') + count($this->file('hinh_anh')) - 1 > 2147483647) {
                $validator->errors()->add('thu_tu_hien_thi', 'Thứ tự cuối vượt giới hạn.');
            }

            foreach (array_diff_key($this->all(), $this->rules()) as $key => $value) {
                $validator->errors()->add((string) $key, 'Trường không được hỗ trợ khi tải ảnh.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'hinh_anh.*.uploaded' => 'Tải ảnh thất bại. Kiểm tra giới hạn 5 MiB mỗi ảnh.',
            'hinh_anh.*.max' => 'Mỗi ảnh tối đa 5 MiB.',
            'hinh_anh.*.file' => 'Vui lòng gửi tệp ảnh.',
            'hinh_anh.required' => 'Vui lòng gửi ít nhất một ảnh.',
            'hinh_anh.array' => 'Cần gửi danh sách ảnh.',
            'hinh_anh.list' => 'Danh sách ảnh phải có chỉ số liên tục từ 0.',
            'hinh_anh.max' => 'Chỉ nhận tối đa 10 ảnh.',
            'ma_bien_the.exists' => 'Không tìm thấy biến thể thuộc sản phẩm này.',
            'thu_tu_hien_thi.*' => 'Thứ tự phải là số nguyên từ 0 đến 2147483647.',
            'la_anh_chinh.*' => 'Cờ ảnh chính phải là 1, 0, true hoặc false.',
        ];
    }
}
