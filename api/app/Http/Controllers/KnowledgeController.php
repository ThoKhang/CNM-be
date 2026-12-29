<?php

namespace App\Http\Controllers;

use App\Models\NguonTriThuc;
use App\Services\ProductCatalog;
use App\Services\Rag\KnowledgeChecklist;
use App\Services\Rag\KnowledgeReader;
use App\Services\Rag\KnowledgeReview;
use App\Services\Rag\SourceLibrary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

final class KnowledgeController extends Controller
{
    public function show(string $code, string $version, KnowledgeReader $reader): JsonResponse
    {
        $source = $reader->published($code, (int) $version);
        abort_unless($source, 404);

        return response()->json(['data' => $this->content($source)])->header('Cache-Control', 'no-store');
    }

    public function index(): JsonResponse
    {
        $page = NguonTriThuc::query()->orderByDesc('id')->paginate(25);

        return response()->json([
            'data' => $page->getCollection()->map(fn ($row) => $this->summary($row)),
            'meta' => ['page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ])->header('Cache-Control', 'no-store');
    }

    public function preview(string $id, SourceLibrary $library, ProductCatalog $catalog): JsonResponse
    {
        $source = NguonTriThuc::with('chunks')->findOrFail($id);
        try {
            $note = (new KnowledgeChecklist)->preview($source, $library, $catalog);
        } catch (InvalidArgumentException $exception) {
            // Vẫn cho phép kiểm tra và thu hồi khi tệp biên tập hỏng.
            $note = ['ket_luan' => 'khong_kha_dung', 'ghi_chu' => $exception->getMessage()];
        }

        return response()->json(['data' => $this->summary($source) + $this->content($source) + [
            'ra_soat' => $note,
            'dau_noi_dung' => $source->dau_noi_dung,
            'van_ban_tim' => $source->chunks->pluck('van_ban_tim'),
        ]])->header('Cache-Control', 'no-store');
    }

    public function decide(Request $request, string $id, string $action, KnowledgeReview $review): JsonResponse
    {
        $validated = $request->validate(['dau_noi_dung' => ['required', 'string', 'size:64', 'alpha_num:ascii']]);
        $source = $review->decide($request->user(), $id, $validated['dau_noi_dung'], $action === 'publish');

        return response()->json(['data' => $this->summary($source)]);
    }

    private function summary(NguonTriThuc $source): array
    {
        return [
            'id' => (string) $source->id, 'ma_nguon' => $source->ma_nguon, 'phien_ban' => $source->phien_ban,
            'loai' => $source->loai, 'tieu_de' => $source->tieu_de, 'dang_dung' => $source->dang_dung,
            'ngay_duyet' => $source->ngay_duyet, 'het_hieu_luc' => $source->het_hieu_luc,
            'metadata' => $source->metadata,
            'thieu_nguon_bang_co' => $source->needsChartReference(),
        ];
    }

    private function content(NguonTriThuc $source): array
    {
        return [
            'ma_nguon' => $source->ma_nguon, 'phien_ban' => $source->phien_ban,
            'tieu_de' => $source->tieu_de, 'loai' => $source->loai,
            'ma_san_pham' => $source->ma_san_pham === null ? null : (string) $source->ma_san_pham,
            'duong_dan' => $source->duong_dan, 'du_lieu_co' => $source->du_lieu_co,
            'metadata' => $source->publicMetadata(),
            'doan' => $source->chunks->map(fn ($chunk) => [
                'ma_doan' => (string) $chunk->id, 'noi_dung' => $chunk->noi_dung,
            ]),
        ];
    }
}
