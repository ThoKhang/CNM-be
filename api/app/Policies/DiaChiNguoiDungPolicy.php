<?php

namespace App\Policies;

use App\Models\DiaChiNguoiDung;
use App\Models\User;

class DiaChiNguoiDungPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, DiaChiNguoiDung $diaChi): bool
    {
        return $this->isOwner($user, $diaChi);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, DiaChiNguoiDung $diaChi): bool
    {
        return $this->isOwner($user, $diaChi);
    }

    public function delete(User $user, DiaChiNguoiDung $diaChi): bool
    {
        return $this->isOwner($user, $diaChi);
    }

    public function setDefault(User $user, DiaChiNguoiDung $diaChi): bool
    {
        return $this->isOwner($user, $diaChi);
    }

    private function isOwner(User $user, DiaChiNguoiDung $diaChi): bool
    {
        return (string) $diaChi->ma_nguoi_dung === (string) $user->getKey();
    }
}
