<?php

namespace App\Modules\Education\Http\Api\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Modules\Education\Models\Section
 */
class SectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'name'               => $this->name,
            'capacity'           => $this->capacity,
            'education_class_id' => $this->education_class_id,
            'teacher'            => new TeacherResource($this->whenLoaded('teacher')),
            'enrollments_count'  => $this->whenCounted('enrollments'),
        ];
    }
}
