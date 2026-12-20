<?php

namespace App\Http\Controllers;

use App\Http\Requests\DiaChi\StoreDiaChiRequest;
use App\Http\Requests\DiaChi\UpdateDiaChiRequest;
use App\Http\Resources\DiaChiNguoiDungResource;
use App\Models\DiaChiNguoiDung;
use App\Services\DiaChiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class DiaChiController extends Controller
{
    public function __construct(
        private readonly DiaChiService $diaChiService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', DiaChiNguoiDung::class);

        $addresses = $this->diaChiService->listForUser($request->user());

        return DiaChiNguoiDungResource::collection($addresses);
    }

    public function show(Request $request, string $id): DiaChiNguoiDungResource
    {
        $address = $this->diaChiService->findOwnedOrFail($request->user(), $id);
        Gate::authorize('view', $address);

        return new DiaChiNguoiDungResource($address);
    }

    public function store(StoreDiaChiRequest $request): JsonResponse
    {
        Gate::authorize('create', DiaChiNguoiDung::class);

        $address = $this->diaChiService->create($request->user(), $request->validated());

        return (new DiaChiNguoiDungResource($address))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateDiaChiRequest $request, string $id): DiaChiNguoiDungResource
    {
        $address = $this->diaChiService->findOwnedOrFail($request->user(), $id);
        Gate::authorize('update', $address);

        $updated = $this->diaChiService->update($request->user(), $address, $request->validated());

        return new DiaChiNguoiDungResource($updated);
    }

    public function destroy(Request $request, string $id): Response
    {
        $address = $this->diaChiService->findOwnedOrFail($request->user(), $id);
        Gate::authorize('delete', $address);

        $this->diaChiService->delete($request->user(), $address);

        return response()->noContent();
    }

    public function setDefault(Request $request, string $id): DiaChiNguoiDungResource
    {
        $address = $this->diaChiService->findOwnedOrFail($request->user(), $id);
        Gate::authorize('setDefault', $address);

        $updated = $this->diaChiService->setDefault($request->user(), $address);

        return new DiaChiNguoiDungResource($updated);
    }
}
