<?php

namespace App\Services\Chat;

use App\Models\PhienChat;
use App\Models\User;
use App\Policies\PhienChatPolicy;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

final class ChatSessionService
{
    public function __construct(private readonly PhienChatPolicy $policy) {}

    public function create(?User $user, ?string $title): PhienChat
    {
        return PhienChat::create($this->policy->owner($user) + ['tieu_de_phien' => $title])->refresh();
    }

    public function list(?User $user, int $page, int $size): LengthAwarePaginator
    {
        return PhienChat::where($this->policy->owner($user))
            ->orderByDesc('ngay_cap_nhat')->orderByDesc('ma_phien_chat')
            ->paginate($size, ['*'], 'page', $page);
    }

    public function find(string $id, bool $lock = false): PhienChat
    {
        $query = PhienChat::query();
        if ($lock) {
            $query->lockForUpdate();
        }

        $chat = $query->findOrFail($id);
        // So khớp nguyên chuỗi để tránh làm tròn ID BIGINT lớn.
        abort_unless((string) $chat->getKey() === $id, 404);
        Gate::authorize('view', $chat);

        return $chat;
    }
}
