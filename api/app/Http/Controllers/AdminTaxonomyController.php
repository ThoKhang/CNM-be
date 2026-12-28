<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Services\AdminTaxonomy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AdminTaxonomyController extends Controller
{
    public function index(Request $request, string $kind, AdminTaxonomy $taxonomy): JsonResponse
    {
        $input = $request->validate([
            'q' => ['sometimes', 'string', 'max:150'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:2147483647'],
            'per_page' => ['sometimes', 'integer', 'between:1,50'],
        ]);
        $query = $this->withCounts($taxonomy->query($kind), $kind);
        $name = $kind === 'categories' ? 'ten_danh_muc' : 'ten_thuong_hieu';
        if (($search = trim($input['q'] ?? '')) !== '') {
            $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->whereRaw("$name LIKE ? ESCAPE '!'", [$pattern]);
        }
        $page = $query->orderBy($name)->orderBy($query->getModel()->getKeyName())
            ->paginate((int) ($input['per_page'] ?? 12), page: (int) ($input['page'] ?? 1));
        $meta = [
            'page' => $page->currentPage(), 'per_page' => $page->perPage(),
            'total' => $page->total(), 'last_page' => $page->lastPage(),
        ];
        if ($kind === 'categories') {
            $meta['danh_muc_cha'] = Category::query()->orderBy('ten_danh_muc')->orderBy('ma_danh_muc')
                ->get(['ma_danh_muc', 'ma_danh_muc_cha', 'ten_danh_muc'])->map(fn (Category $category) => [
                    'ma_danh_muc' => $category->getKey(),
                    'ma_danh_muc_cha' => $category->ma_danh_muc_cha === null ? null : (string) $category->ma_danh_muc_cha,
                    'ten_danh_muc' => $category->ten_danh_muc,
                ]);
        }

        return response()->json(['data' => $page->getCollection()->map($taxonomy->fields(...)), 'meta' => $meta]);
    }

    public function show(string $kind, string $id, AdminTaxonomy $taxonomy): JsonResponse
    {
        $record = $this->withCounts($taxonomy->query($kind), $kind)->findOrFail($id);

        return response()->json(['data' => $taxonomy->fields($record)]);
    }

    public function store(Request $request, string $kind, AdminTaxonomy $taxonomy): JsonResponse
    {
        $record = $taxonomy->save($kind, $this->validateWrite($request, $kind), null);

        return response()->json(['data' => $taxonomy->fields($record)], 201);
    }

    public function update(Request $request, string $kind, string $id, AdminTaxonomy $taxonomy): JsonResponse
    {
        $record = $taxonomy->save($kind, $this->validateWrite($request, $kind), $id);

        return response()->json(['data' => $taxonomy->fields($record)]);
    }

    public function destroy(string $kind, string $id, AdminTaxonomy $taxonomy): Response
    {
        $record = $taxonomy->delete($kind, $id);
        if ($record instanceof Brand) {
            $this->deleteStoredLogo($record->logo_url);
        }

        return response()->noContent();
    }

    public function uploadLogo(Request $request, string $id, AdminTaxonomy $taxonomy): JsonResponse
    {
        $file = $request->validate(['logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']])['logo'];
        $path = $file->store('brand-logos', 'public');
        abort_unless(is_string($path), 500, 'Không lưu được logo.');

        try {
            [$brand, $previous] = DB::transaction(function () use ($id, $path) {
                $brand = Brand::query()->lockForUpdate()->findOrFail($id);
                $previous = $brand->logo_url;
                $brand->update(['logo_url' => route('catalog-logos.show', ['name' => basename($path)], absolute: false)]);

                return [$brand, $previous];
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        $this->deleteStoredLogo($previous);

        return response()->json(['data' => $taxonomy->fields($brand)]);
    }

    public function logo(string $name): StreamedResponse
    {
        $disk = Storage::disk('public');
        $path = 'brand-logos/'.$name;
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, ['X-Content-Type-Options' => 'nosniff']);
    }

    private function withCounts(Builder $query, string $kind): Builder
    {
        return $query->withCount($kind === 'categories' ? ['products', 'children'] : 'products');
    }

    private function validateWrite(Request $request, string $kind): array
    {
        $required = $request->isMethod('POST') ? ['required'] : ['sometimes', 'required'];
        $rules = [
            'duong_dan_tinh' => [...$required, 'string', $kind === 'categories' ? 'max:180' : 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'],
            'trang_thai_hien_thi' => ['sometimes', 'boolean'],
        ];

        return $request->validate($rules + ($kind === 'categories' ? [
            'ten_danh_muc' => [...$required, 'string', 'max:150'],
            'ma_danh_muc_cha' => ['sometimes', 'nullable', 'regex:/^[1-9][0-9]{0,19}$/D'],
            'mo_ta' => ['sometimes', 'nullable', 'string', 'max:4000'],
        ] : [
            'ten_thuong_hieu' => [...$required, 'string', 'max:100'],
            'quoc_gia' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]));
    }

    private function deleteStoredLogo(?string $url): void
    {
        if ($url !== null && preg_match('~^/api/v1/catalog-logos/([A-Za-z0-9]{40}\.(?:jpg|jpeg|png|webp))$~D', $url, $matches)) {
            Storage::disk('public')->delete('brand-logos/'.$matches[1]);
        }
    }
}
