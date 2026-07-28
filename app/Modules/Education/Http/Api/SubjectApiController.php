<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Modules\Education\Http\Api\Requests\SubjectApiRequest;
use App\Modules\Education\Http\Api\Resources\SubjectResource;
use App\Modules\Education\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubjectApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $subjects = Subject::query()
            ->when($request->input('q'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%"))
            ->orderBy('name')
            ->paginate((int) $request->integer('per_page', 30));

        return $this->respondPaginated($subjects, SubjectResource::collection($subjects), 'Subjects retrieved.');
    }

    public function store(SubjectApiRequest $request): JsonResponse
    {
        $subject = Subject::create($request->validated());

        return $this->respondCreated(new SubjectResource($subject), 'Subject created successfully.');
    }

    public function show(Subject $subject): JsonResponse
    {
        return $this->respondOk(new SubjectResource($subject), 'Subject retrieved.');
    }

    public function update(SubjectApiRequest $request, Subject $subject): JsonResponse
    {
        $subject->update($request->validated());

        return $this->respondOk(new SubjectResource($subject), 'Subject updated successfully.');
    }

    public function destroy(Subject $subject): JsonResponse
    {
        $subject->delete();

        return $this->respondNoContent('Subject deleted.');
    }
}
