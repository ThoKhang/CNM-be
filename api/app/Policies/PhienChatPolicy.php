<?php

namespace App\Policies;

use App\Models\PhienChat;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Http\Request;

final class PhienChatPolicy
{
    public function __construct(private readonly Request $request) {}

    /** Cùng một điều kiện chủ sở hữu cho tạo, liệt kê và đọc từng phiên. */
    public function owner(?User $user): array
    {
        if ($user !== null) {
            return ['ma_nguoi_dung' => $user->getKey()];
        }

        // ID phiên Laravel thay đổi khi đăng nhập. Không lưu cookie gốc trong bảng chat.
        $session = $this->request->session()->getId();

        return ['ma_khach_vang_lai' => hash_hmac('sha256', 'chat:'.$session, config('app.key'))];
    }

    public function view(?User $user, PhienChat $chat): Response
    {
        $owner = $this->owner($user);
        $field = array_key_first($owner);

        return (string) $chat->getAttribute($field) === (string) $owner[$field]
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
