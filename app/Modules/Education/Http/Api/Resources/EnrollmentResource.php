<?php

namespace App\Modules\Education\Http\Api\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Modules\Education\Models\Enrollment
 */
class EnrollmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'student_id'         => $this->student_id,
            'education_class_id' => $this->education_class_id,
            'section_id'         => $this->section_id,
            'roll_no'            => $this->roll_no,
            'session'            => $this->session,
            'status'             => $this->status,
            'enrolled_at'        => optional($this->enrolled_at)->toDateString(),
            'student'            => new StudentResource($this->whenLoaded('student')),
            'section'            => new SectionResource($this->whenLoaded('section')),
        ];
    }
}
