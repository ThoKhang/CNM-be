<?php

namespace App\Http\Controllers;

use App\Http\Requests\Chat\ChatRequest;
use App\Http\Resources\Chat\ChatMessageResource;
use App\Services\Chat\ChatMessageService;
use Illuminate\Http\JsonResponse;

final class ChatMessageController extends Controller
{
    public function __construct(private readonly ChatMessageService $messages) {}

    public function index(ChatRequest $request, string $id): JsonResponse
    {
        $after = (string) $request->validated('after_id', '0');
        $size = $request->integer('per_page', 12);
        $messages = $this->messages->history($id, $after, $size);
        $items = $messages->take($size);

        return response()->json([
            'data' => ChatMessageResource::collection($items),
            'meta' => [
                'per_page' => $size,
                'has_more' => $messages->count() > $size,
                'after_id' => (string) ($items->last()?->getKey() ?? $after),
            ],
        ])->header('Cache-Control', 'no-store');
    }

    public function store(ChatRequest $request, string $id): JsonResponse
    {
        $message = $this->messages->store(
            $id, $request->validated('ma_yeu_cau'), $request->validated('noi_dung'),
            $request->has('phien_ban_bo_loc') ? $request->integer('phien_ban_bo_loc') : null,
            $request->user(), $request->validated('xac_nhan_cong_khai', false),
            $request->has('phien_ban_ngu_canh') ? $request->integer('phien_ban_ngu_canh') : null,
        );

        $created = $message->nguoi_gui === 'nguoi_dung' && $message->wasRecentlyCreated;

        return (new ChatMessageResource($message))->response()->header('Cache-Control', 'no-store')->setStatusCode($created ? 201 : 200);
    }
}
