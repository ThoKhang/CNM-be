<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public const ID = 'regex:/\A[1-9][0-9]{0,19}\z/';

    public const KEY = 'regex:/\A[A-Za-z0-9][A-Za-z0-9._:-]{0,99}\z/';

    protected function prepareForValidation(): void
    {
        if ($this->routeIs('orders.store')) {
            $this->merge(['khoa_yeu_cau_dat_hang' => $this->header('Idempotency-Key')]);
        }
    }

    public function rules(): array
    {
        $fromCart = $this->input('nguon') === 'gio_hang';
        $id = $fromCart ? 'ma_chi_tiet_gio_hang' : 'ma_bien_the';
        $order = $this->routeIs('orders.store');

        return [
            'nguon' => 'required|in:gio_hang,mua_ngay',
            'ma_dia_chi' => ['required', self::ID],
            'dong' => ['required', 'array', 'list', $fromCart ? 'max:100' : 'size:1'],
            'dong.*' => ['required', 'array:'.$id.',so_luong'],
            'dong.*.'.$id => ['required', self::ID, 'distinct'],
            'dong.*.so_luong' => 'required|integer|min:1|max:2147483647',
            'ma_bao_gia' => [$order ? 'required' : 'prohibited', 'uuid'],
            'khoa_yeu_cau_dat_hang' => [$order ? 'required' : 'prohibited', 'string', self::KEY],
            'ghi_chu' => [$order ? 'nullable' : 'prohibited', 'string', 'max:1000'],
        ];
    }
}
