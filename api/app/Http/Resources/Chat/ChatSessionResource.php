<?php

namespace App\Http\Resources\Chat;

use App\Services\Chat\ConversationMemoryService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ChatSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'ma_phien_chat' => (string) $this->getKey(),
            'tieu_de_phien' => $this->tieu_de_phien,
            'che_do' => $this->che_do,
            'chi_doc' => $this->readOnly(),
            'het_han' => $this->het_han?->toISOString(),
            'ngay_tao' => $this->ngay_tao->toISOString(),
            'ngay_cap_nhat' => $this->ngay_cap_nhat->toISOString(),
        ] + app(ConversationMemoryService::class)->snapshot($this->resource, ! $request->routeIs('chat.sessions.index'));
    }
}
