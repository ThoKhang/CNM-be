<?php

namespace App\Http\Controllers;

use App\Models\NguonTriThuc;
use App\Services\ProductCatalog;
use App\Services\Rag\GroundedAnswer;
use App\Services\Rag\KnowledgeChecklist;
use App\Services\Rag\KnowledgeReader;
use App\Services\Rag\KnowledgeReview;
use App\Services\Rag\SemanticSearch;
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

    /** Chỉ thử câu công khai. Không nhận lịch sử, định danh khách hoặc câu hỏi trong URL. */
    public function semanticSearch(Request $request, SemanticSearch $search): JsonResponse
    {
        return $this->lookup($request, $search, false);
    }

    public function hybridSearch(Request $request, SemanticSearch $search): JsonResponse
    {
        return $this->lookup($request, $search, true);
    }

    private function lookup(Request $request, SemanticSearch $search, bool $hybrid): JsonResponse
    {
        $question = $this->publicQuestion($request);
        $result = $hybrid ? $search->hybrid($question) : $search->search($question);

        return response()->json(['data' => $result])->header('Cache-Control', 'no-store');
    }

    public function answer(Request $request, GroundedAnswer $service): JsonResponse
    {
        $result = $service->answer($this->publicQuestion($request), live: true);

        return response()->json(['data' => $result['reply'], 'meta' => $result['trace']])->header('Cache-Control', 'no-store');
    }

    private function publicQuestion(Request $request): string
    {
        abort_unless($request->isJson() && $request->query->count() === 0, 422);
        $validated = validator(['body' => $request->json()->all()], [
            'body' => ['required', 'array:cau_hoi,xac_nhan_cong_khai'],
            'body.cau_hoi' => ['required', 'string', 'max:1000'],
            'body.xac_nhan_cong_khai' => ['required', 'boolean:strict', 'accepted'],
        ])->validate()['body'];

        return $validated['cau_hoi'];
    }

    public function preview(string $id, SourceLibrary $library, ProductCatalog $catalog): JsonResponse
    {
        $source = NguonTriThuc::with('chunks')->findOrFail($id);
        try {
            $note = app(KnowledgeChecklist::class)->preview($source, $library, $catalog);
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

    public function release(Request $request, KnowledgeReview $review): JsonResponse
    {
        $validated = $request->validate([
            'nguon' => ['required', 'array', 'list', 'min:1', 'max:150'],
            'nguon.*' => ['required', 'array:id,ma_nguon,phien_ban,dau_noi_dung,dau_ra_soat'],
            'nguon.*.id' => ['required', 'string', 'distinct:strict', 'regex:/\A[1-9][0-9]{0,19}\z/'],
            'nguon.*.ma_nguon' => ['required', 'string', 'distinct:strict', 'max:100', 'regex:/\A[a-z0-9-]+\z/'],
            'nguon.*.phien_ban' => ['required', 'integer:strict', 'min:1'],
            'nguon.*.dau_noi_dung' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
            'nguon.*.dau_ra_soat' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
        ]);
        $rows = $review->release($request->user(), $validated['nguon']);

        return response()->json(['data' => array_map(fn ($source) => [
            'id' => (string) $source->id, 'ma_nguon' => $source->ma_nguon,
            'phien_ban' => $source->phien_ban, 'duong_dan' => $source->duong_dan,
        ], $rows)])->header('Cache-Control', 'no-store');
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
