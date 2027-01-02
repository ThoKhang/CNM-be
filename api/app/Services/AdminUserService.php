<?php

namespace App\Services;

use App\Exceptions\AccountLockedException;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AdminUserService
{
    public function __construct(private readonly EndSession $sessions) {}

    public function create(User $actor, array $data): User
    {
        $data['mat_khau'] = Hash::make($data['mat_khau']);

        return DB::transaction(function () use ($actor, $data): User {
            $this->ensureAdmin(User::lockForUpdate()->find($actor->getKey()));
            $user = new User;
            $this->apply($user, $data + ['trang_thai_hoat_dong' => true]);
            $user->ngay_tao = now();
            $user->thoi_gian_xac_thuc_email = $user->ngay_tao;
            $this->save($user);

            return $user;
        }, 3);
    }

    public function update(User $actor, string $id, array $data): User
    {
        abort_unless(preg_match('/\A[1-9][0-9]{0,19}\z/', $id), 404);
        if (isset($data['mat_khau'])) {
            $data['mat_khau'] = Hash::make($data['mat_khau']);
        } else {
            unset($data['mat_khau']);
        }

        return DB::transaction(function () use ($actor, $id, $data): User {
            // Cùng thứ tự khóa khi hai admin đồng thời thao tác lên nhau.
            $users = User::whereKey([$actor->getKey(), $id])->orderBy('ma_nguoi_dung')
                ->lockForUpdate()->get()->keyBy('ma_nguoi_dung');
            $this->ensureAdmin($users->get($actor->getKey()));
            $user = $users->get($id) ?? abort(404);
            $wasActiveAdmin = $user->vai_tro === 'admin' && $user->trang_thai_hoat_dong;
            $this->apply($user, $data);

            $demoting = $user->isDirty('vai_tro') && $user->vai_tro === 'user';
            $disabling = array_key_exists('trang_thai_hoat_dong', $data) && ! $user->trang_thai_hoat_dong;
            if ($wasActiveAdmin && ($demoting || $disabling)) {
                $this->protectAdmin($actor, $user, $demoting ? 'vai_tro' : 'trang_thai_hoat_dong');
            }

            $this->save($user);
            if ($disabling || $demoting || $user->wasChanged(['mat_khau', 'trang_thai_hoat_dong'])) {
                $this->sessions->revokeAll($user);
            }
            if ($user->wasChanged(['email', 'mat_khau'])) {
                $pending = $user->verificationTokens()->whereNull('thoi_gian_su_dung');
                if (! $user->wasChanged('email')) {
                    $pending->where('loai_xac_thuc', 'dat_lai_mat_khau');
                }
                $pending->delete();
            }

            return $user;
        }, 3);
    }

    private function ensureAdmin(?User $actor): void
    {
        abort_unless($actor, 403);
        AccountLockedException::ensureActive($actor);
        abort_unless($actor->vai_tro === 'admin', 403);
    }

    private function protectAdmin(User $actor, User $target, string $field): void
    {
        $other = User::where('vai_tro', 'admin')->where('trang_thai_hoat_dong', true)
            ->whereKeyNot($target->getKey())->lockForUpdate()->first(['ma_nguoi_dung']);
        if (! $other) {
            throw ValidationException::withMessages([$field => 'Phải giữ ít nhất một quản trị viên đang hoạt động.']);
        }
        if ($actor->is($target)) {
            throw ValidationException::withMessages([$field => 'Không thể tự đổi vai trò hoặc vô hiệu hóa chính mình.']);
        }
    }

    private function apply(User $user, array $data): void
    {
        $user->fill(Arr::only($data, ['ho_ten', 'ten_dang_nhap', 'email', 'so_dien_thoai', 'mat_khau']));
        if (isset($data['vai_tro'])) {
            $user->vai_tro = $data['vai_tro'];
        }
        if (isset($data['trang_thai_hoat_dong'])) {
            $user->trang_thai_hoat_dong = (bool) $data['trang_thai_hoat_dong'];
        }
    }

    private function save(User $user): void
    {
        try {
            $user->save();
        } catch (UniqueConstraintViolationException $exception) {
            // Hai request có thể cùng vượt qua bước kiểm tra unique.
            $detail = $exception->errorInfo[2] ?? '';
            throw ValidationException::withMessages(match (true) {
                str_contains($detail, 'uq_nguoi_dung_ten_dang_nhap') => ['ten_dang_nhap' => 'Tên đăng nhập đã được sử dụng.'],
                str_contains($detail, 'uq_nguoi_dung_email') => ['email' => 'Email đã được sử dụng.'],
                default => throw $exception,
            });
        }
    }
}
