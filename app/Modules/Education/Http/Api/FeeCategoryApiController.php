<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Modules\Education\Http\Api\Requests\FeeCategoryRequest;
use App\Modules\Education\Http\Api\Resources\FeeCategoryResource;
use App\Modules\Education\Models\FeeCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeeCategoryApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $categories = FeeCategory::query()
            ->when($request->has('active'), fn ($q) => $q->where('is_active', $request->boolean('active')))
            ->orderBy('name')
            ->paginate((int) $request->integer('per_page', 30));

        return $this->respondPaginated($categories, FeeCategoryResource::collection($categories), 'Fee categories retrieved.');
    }

    public function store(FeeCategoryRequest $request): JsonResponse
    {
        $category = FeeCategory::create($request->validated());

        return $this->respondCreated(new FeeCategoryResource($category), 'Fee category created successfully.');
    }

    public function show(FeeCategory $feeCategory): JsonResponse
    {
        return $this->respondOk(new FeeCategoryResource($feeCategory), 'Fee category retrieved.');
    }

    public function update(FeeCategoryRequest $request, FeeCategory $feeCategory): JsonResponse
    {
        $feeCategory->update($request->validated());

        return $this->respondOk(new FeeCategoryResource($feeCategory), 'Fee category updated successfully.');
    }

    public function destroy(FeeCategory $feeCategory): JsonResponse
    {
        $feeCategory->delete();

        return $this->respondNoContent('Fee category deleted.');
    }
}
