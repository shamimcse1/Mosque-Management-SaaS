<?php

namespace App\Modules\Education\Http\Api;

use App\Http\Controllers\Api\ApiController;
use App\Modules\Education\Http\Api\Requests\SectionApiRequest;
use App\Modules\Education\Http\Api\Resources\SectionResource;
use App\Modules\Education\Models\EducationClass;
use App\Modules\Education\Models\Section;
use Illuminate\Http\JsonResponse;

class SectionApiController extends ApiController
{
    /** GET /classes/{class}/sections */
    public function index(EducationClass $class): JsonResponse
    {
        $sections = $class->sections()->with('teacher')->withCount('enrollments')->get();

        return $this->respondOk(SectionResource::collection($sections), 'Sections retrieved.');
    }

    /** POST /classes/{class}/sections */
    public function store(SectionApiRequest $request, EducationClass $class): JsonResponse
    {
        $section = $class->sections()->create($request->validated());

        return $this->respondCreated(new SectionResource($section), 'Section created successfully.');
    }

    /** PUT /sections/{section} */
    public function update(SectionApiRequest $request, Section $section): JsonResponse
    {
        $section->update($request->validated());

        return $this->respondOk(new SectionResource($section), 'Section updated successfully.');
    }

    /** DELETE /sections/{section} */
    public function destroy(Section $section): JsonResponse
    {
        $section->delete();

        return $this->respondNoContent('Section deleted.');
    }
}
