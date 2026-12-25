<?php

namespace App\Services;

use App\Models\DiaChiNguoiDung;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class DiaChiService
{
    /**
     * @return Collection<int, DiaChiNguoiDung>
     */
    public function listForUser(User $user): Collection
    {
        return DiaChiNguoiDung::query()
            ->cuaNguoiDung($user->getKey())
            ->orderByDesc('la_dia_chi_mac_dinh')
            ->orderByDesc('ma_dia_chi')
            ->get();
    }

    public function findOwnedOrFail(User $user, string|int $id): DiaChiNguoiDung
    {
        if (! is_int($id) && ! ctype_digit($id)) {
            throw new NotFoundHttpException('Không tìm thấy địa chỉ giao hàng.');
        }

        $address = DiaChiNguoiDung::query()
            ->cuaNguoiDung($user->getKey())
            ->whereKey($id)
            ->first();

        if ($address === null) {
            throw new NotFoundHttpException('Không tìm thấy địa chỉ giao hàng.');
        }

        return $address;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): DiaChiNguoiDung
    {
        return DB::transaction(function () use ($user, $data): DiaChiNguoiDung {
            // Khóa dòng người dùng để tuần tự hóa thao tác đổi/thêm địa chỉ mặc định đồng thời.
            $lockedUser = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $hasExisting = DiaChiNguoiDung::query()
                ->cuaNguoiDung($lockedUser->getKey())
                ->lockForUpdate()
                ->exists();

            $shouldBeDefault = ! $hasExisting || (bool) ($data['la_dia_chi_mac_dinh'] ?? false);

            if ($shouldBeDefault && $hasExisting) {
                $this->clearDefaultForUser($lockedUser->getKey());
            }

            $address = new DiaChiNguoiDung;
            $address->fill([
                'ten_nguoi_nhan' => $data['ten_nguoi_nhan'],
                'so_dien_thoai_nhan' => $data['so_dien_thoai_nhan'],
                'tinh_thanh' => $data['tinh_thanh'],
                'quan_huyen' => $data['quan_huyen'] ?? null,
                'phuong_xa' => $data['phuong_xa'],
                'dia_chi_chi_tiet' => $data['dia_chi_chi_tiet'],
                'la_dia_chi_mac_dinh' => $shouldBeDefault,
            ]);
            $address->ma_nguoi_dung = $lockedUser->getKey();
            $address->save();

            return $address->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, DiaChiNguoiDung $diaChi, array $data): DiaChiNguoiDung
    {
        return DB::transaction(function () use ($user, $diaChi, $data): DiaChiNguoiDung {
            $lockedUser = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $address = DiaChiNguoiDung::query()
                ->cuaNguoiDung($lockedUser->getKey())
                ->whereKey($diaChi->getKey())
                ->lockForUpdate()
                ->first();

            if ($address === null) {
                throw new NotFoundHttpException('Không tìm thấy địa chỉ giao hàng.');
            }

            $requestedDefault = array_key_exists('la_dia_chi_mac_dinh', $data)
                ? (bool) $data['la_dia_chi_mac_dinh']
                : null;

            unset($data['la_dia_chi_mac_dinh']);

            if ($requestedDefault === false && $address->la_dia_chi_mac_dinh) {
                throw ValidationException::withMessages([
                    'la_dia_chi_mac_dinh' => ['Vui lòng chọn một địa chỉ khác làm mặc định trước khi bỏ chọn.'],
                ]);
            }

            $address->fill($data);

            // Phải bỏ cờ mặc định cũ trước khi bật mới để thỏa UNIQUE(ma_nguoi_dung_mac_dinh).
            if ($requestedDefault === true && ! $address->la_dia_chi_mac_dinh) {
                $this->clearDefaultForUser($lockedUser->getKey());
                $address->la_dia_chi_mac_dinh = true;
            }

            $address->save();

            return $address->refresh();
        });
    }

    public function setDefault(User $user, DiaChiNguoiDung $diaChi): DiaChiNguoiDung
    {
        return DB::transaction(function () use ($user, $diaChi): DiaChiNguoiDung {
            $lockedUser = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $address = DiaChiNguoiDung::query()
                ->cuaNguoiDung($lockedUser->getKey())
                ->whereKey($diaChi->getKey())
                ->lockForUpdate()
                ->first();

            if ($address === null) {
                throw new NotFoundHttpException('Không tìm thấy địa chỉ giao hàng.');
            }

            if ($address->la_dia_chi_mac_dinh) {
                return $address;
            }

            $this->clearDefaultForUser($lockedUser->getKey());
            $address->la_dia_chi_mac_dinh = true;
            $address->save();

            return $address->refresh();
        });
    }

    public function delete(User $user, DiaChiNguoiDung $diaChi): void
    {
        DB::transaction(function () use ($user, $diaChi): void {
            $lockedUser = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $address = DiaChiNguoiDung::query()
                ->cuaNguoiDung($lockedUser->getKey())
                ->whereKey($diaChi->getKey())
                ->lockForUpdate()
                ->first();

            if ($address === null) {
                throw new NotFoundHttpException('Không tìm thấy địa chỉ giao hàng.');
            }

            $wasDefault = $address->la_dia_chi_mac_dinh;
            $address->delete();

            if ($wasDefault) {
                $replacement = DiaChiNguoiDung::query()
                    ->cuaNguoiDung($lockedUser->getKey())
                    ->orderByDesc('ma_dia_chi')
                    ->lockForUpdate()
                    ->first();

                if ($replacement !== null) {
                    $replacement->la_dia_chi_mac_dinh = true;
                    $replacement->save();
                }
            }
        });
    }

    private function clearDefaultForUser(int|string $maNguoiDung): void
    {
        DiaChiNguoiDung::query()
            ->cuaNguoiDung($maNguoiDung)
            ->where('la_dia_chi_mac_dinh', true)
            ->update(['la_dia_chi_mac_dinh' => false]);
    }
}
