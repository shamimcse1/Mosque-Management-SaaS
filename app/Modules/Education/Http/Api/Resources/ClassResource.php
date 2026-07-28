<?php

namespace App\Modules\Education\Http\Api\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Modules\Education\Models\EducationClass
 */
class ClassResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'academic_year'  => $this->academic_year,
            'capacity'       => $this->capacity,
            'schedule'       => $this->schedule,
            'monthly_fee'    => $this->monthly_fee,
            'status'         => $this->status,
            'teacher'        => new TeacherResource($this->whenLoaded('teacher')),
            'students_count' => $this->whenCounted('students'),
            'sections'       => SectionResource::collection($this->whenLoaded('sections')),
            'subjects'       => SubjectResource::collection($this->whenLoaded('subjects')),
        ];
    }
}
