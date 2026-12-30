<?php

namespace App\Http\Controllers;

use App\Http\Requests\Chat\ChatRequest;
use App\Http\Resources\Chat\ChatSessionResource;
use App\Services\Chat\ChatSessionService;
use Illuminate\Http\JsonResponse;

final class ChatSessionController extends Controller
{
    public function __construct(private readonly ChatSessionService $sessions) {}

    public function index(ChatRequest $request): JsonResponse
    {
        $page = $this->sessions->list($request->user(), $request->integer('page', 1), $request->integer('per_page', 12));

        return response()->json([
            'data' => ChatSessionResource::collection($page->items()),
            'meta' => [
                'page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ]);
    }

    public function store(ChatRequest $request): JsonResponse
    {
        $chat = $this->sessions->create($request->user(), $request->validated('tieu_de_phien'));

        return (new ChatSessionResource($chat))->response()->setStatusCode(201);
    }

    public function destroyMemory(ChatRequest $request, string $id): ChatSessionResource
    {
        return new ChatSessionResource($this->sessions->forget(
            $id, $request->integer('phien_ban_bo_loc'), $request->integer('phien_ban_ngu_canh'),
        ));
    }

    public function show(ChatRequest $request, string $id): ChatSessionResource
    {
        return new ChatSessionResource($this->sessions->find($id));
    }
}
