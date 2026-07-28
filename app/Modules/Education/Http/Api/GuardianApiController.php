<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Modules\Education\Http\Api\Requests\StoreGuardianRequest;
use App\Modules\Education\Http\Api\Resources\GuardianResource;
use App\Modules\Education\Http\Api\Resources\StudentResource;
use App\Modules\Education\Models\Guardian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GuardianApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $guardians = Guardian::query()
            ->when($request->input('q'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"))
            ->withCount('students')
            ->latest()
            ->paginate((int) $request->integer('per_page', 15));

        return $this->respondPaginated($guardians, GuardianResource::collection($guardians), 'Guardians retrieved.');
    }

    public function store(StoreGuardianRequest $request): JsonResponse
    {
        $guardian = Guardian::create($request->validated());

        return $this->respondCreated(new GuardianResource($guardian), 'Guardian created successfully.');
    }

    public function show(Guardian $guardian): JsonResponse
    {
        $guardian->load('students');

        return $this->respondOk([
            'guardian' => new GuardianResource($guardian),
            'children' => StudentResource::collection($guardian->students),
        ], 'Guardian retrieved.');
    }

    public function update(StoreGuardianRequest $request, Guardian $guardian): JsonResponse
    {
        $guardian->update($request->validated());

        return $this->respondOk(new GuardianResource($guardian), 'Guardian updated successfully.');
    }

    public function destroy(Guardian $guardian): JsonResponse
    {
        $guardian->delete();

        return $this->respondNoContent('Guardian deleted.');
    }
}
