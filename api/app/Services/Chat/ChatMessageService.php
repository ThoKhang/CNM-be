<?php

namespace App\Services\Chat;

use App\Models\TinNhanChat;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ChatMessageService
{
    public function __construct(private readonly ChatSessionService $sessions) {}

    public function history(string $id, string $after, int $size): Collection
    {
        return $this->sessions->find($id)->messages()
            ->where('ma_tin_nhan', '>', $after)
            ->orderBy('ma_tin_nhan')->limit($size + 1)->get();
    }

    public function store(string $id, string $requestId, string $text): TinNhanChat
    {
        $requestId = strtolower($requestId);
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        return DB::transaction(function () use ($id, $requestId, $text) {
            // Tuần tự hóa các lần gửi lại, kể cả khi hai tab cùng gửi lần đầu.
            $chat = $this->sessions->find($id, lock: true);
            $existing = $chat->messages()->where('ma_yeu_cau', $requestId)
                ->where('nguoi_gui', 'nguoi_dung')->first();

            if ($existing) {
                if ($existing->noi_dung !== $text) {
                    throw new ChatConflict('TRUNG_MA_KHAC_NOI_DUNG', 'Mã yêu cầu đã được dùng cho một nội dung khác.');
                }

                return $existing;
            }

            if ($chat->readOnly()) {
                throw new ChatConflict('PHIEN_CHI_DOC', 'Phiên đã đóng hoặc hết hạn. Vui lòng tạo phiên mới.');
            }

            $message = $chat->messages()->create([
                'ma_yeu_cau' => $requestId,
                'nguoi_gui' => 'nguoi_dung',
                'noi_dung' => $text,
                'trang_thai' => 'da_luu',
            ]);

            $chat->tieu_de_phien ??= Str::limit(Str::squish($text), 80);
            $chat->touch();

            return $message;
        }, 3);
    }
}
